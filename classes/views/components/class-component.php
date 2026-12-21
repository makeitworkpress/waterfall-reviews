<?php
/**
 * Contains the class abstraction for our components
 *
 * Components can be used in PHP (trusted input), and through shortcodes, Elementor widgets and blocks (untrusted input).
 * For the latter, each component defines a schema of attributes in get_atts(), in the same fashion as WP Components.
 * This schema is used to register the block attributes, to sanitize input from blocks and widgets and to map the input to parameters.
 */
namespace Waterfall_Reviews\Views\Components;
use ReflectionClass as ReflectionClass;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

abstract class Component {

    /**
     * Contains the block settings, such as the title, description, icon and keywords. If empty, no block is registered.
     * @access public
     */
    public static $block = [];

    /**
     * Contains the called class
     * @access private
     */
    private $class;

    /**
     * Contains general customizer options
     * @access private
     */
    protected $customizer;

    /**
     * Contains our customizer layout options
     * @access protected
     */
    protected $layout;

    /**
     * Contains our general options
     * @access protected
     */
    protected $options = [];

    /**
     * Contains the parameters for a component
     * @access protected
     */
    public $params = [];

    /**
     * Contains the public properties, used in the template
     * @access public
     */
    public $props = [];

    /**
     * Contains the template
     * @access protected
     */
    protected $template = '';

    /**
     * Set up our parameters and component
     *
     * @param array     $params     The parameters for our material grid
     * @param boolean   $format     If we want to query and format by default
     * @param boolean   $render     If we want to render by default
     */
    final public function __construct( $params = [], $format = true, $render = false ) {

        $this->customizer   = (array) wf_get_data('customizer');
        $this->layout       = wfr_get_layout(); // Includes defaults for settings that are not saved yet
        $this->options      = (array) wf_get_data();
        $this->params       = is_array($params) ? $params : [];

        $this->initialize();

        // If format is true, we query and format
        if( $format ) {
            $this->query();
        }

        $this->class    = strtolower( (new ReflectionClass($this))->getShortName() );
        $this->template = apply_filters( 'wfr_components_template_' . $this->class, WFR_PATH . 'templates/components/' . $this->class  . '.php');
        $this->props    = apply_filters( 'wfr_components_props_' . $this->class, $this->props);

        // If render is true, we render by default
        if( $render && $this->props ) {
            $this->render();
        }

    }

    /**
     * This function initializes our components, sets it paramenters
     */
    abstract protected function initialize();

    /**
     * This function should be present at children - it queries components data from the database and formates its for use
     */
    abstract protected function query();

    /**
     * Returns the id of the current post, or 0 if there is no current post
     *
     * @return int
     */
    protected function current_post_id() {
        $id = get_the_ID();
        return $id ? (int) $id : 0;
    }

    /**
     * Returns the schema of the attributes that can be set through blocks, widgets and shortcodes.
     * Each attribute has a type (string, boolean, integer, number or array) and a default, and optionally:
     * - enum: the allowed values (string)
     * - items: the type of array items, either integer (such as post or term ids) or key (such as meta keys)
     * - format: key (sanitize_key) or text (sanitize_text_field, the default) for strings
     * - min, max: limits for integers and numbers
     *
     * @return array The attribute schema
     */
    public static function get_atts() {
        return [];
    }

    /**
     * Returns the attributes in the format used by register_block_type
     *
     * @return array The block attributes
     */
    public static function get_block_attributes() {

        $attributes = [];

        foreach( static::get_atts() as $key => $att ) {

            $attribute = ['type' => $att['type'], 'default' => $att['default']];

            if( $att['type'] === 'array' ) {
                $attribute['items'] = ['type' => isset($att['items']) && $att['items'] === 'integer' ? 'integer' : 'string'];
            }

            if( isset($att['enum']) ) {
                $attribute['enum'] = $att['enum'];
            }

            $attributes[$key] = $attribute;

        }

        return $attributes;

    }

    /**
     * Sanitizes untrusted input, such as block attributes and Elementor settings, against the attribute schema.
     * Unknown keys are dropped and missing keys get their default value.
     *
     * @param array $input The input
     *
     * @return array The sanitized attributes
     */
    public static function sanitize_attributes( $input ) {

        $input      = is_array($input) ? $input : [];
        $attributes = [];

        foreach( static::get_atts() as $key => $att ) {
            $attributes[$key] = array_key_exists($key, $input) ? self::sanitize_value( $input[$key], $att ) : $att['default'];
        }

        return $attributes;

    }

    /**
     * Sanitizes a single value according to its schema
     *
     * @param mixed $value  The value
     * @param array $att    The schema for this value
     *
     * @return mixed The sanitized value
     */
    private static function sanitize_value( $value, $att ) {

        switch( $att['type'] ) {
            case 'boolean':
                // Also supports the 'yes' and '' values of Elementor switchers and the 'true' and 'false' strings from shortcodes
                return is_bool($value) ? $value : filter_var( $value, FILTER_VALIDATE_BOOLEAN );
            case 'integer':
                $value = is_numeric($value) ? intval($value) : intval($att['default']);
                break;
            case 'number':
                $value = is_numeric($value) ? floatval($value) : floatval($att['default']);
                break;
            case 'array':
                return isset($att['items']) && $att['items'] === 'integer' ? wfr_parse_id_list($value, 500) : wfr_parse_key_list($value);
            default:

                if( ! is_scalar($value) ) {
                    return $att['default'];
                }

                $value = isset($att['format']) && $att['format'] === 'key' ? sanitize_key($value) : sanitize_text_field($value);

                if( isset($att['enum']) && ! in_array($value, $att['enum'], true) ) {
                    return $att['default'];
                }

                return $value;
        }

        // Limits for integers and numbers
        if( isset($att['min']) && $value < $att['min'] ) {
            $value = $att['min'];
        }

        if( isset($att['max']) && $value > $att['max'] ) {
            $value = $att['max'];
        }

        return $value;

    }

    /**
     * Converts sanitized attributes into the parameters for the component.
     * By default, the attributes equal the parameters. Components can override this.
     *
     * @param array $attributes The sanitized attributes
     *
     * @return array The parameters
     */
    protected static function attributes_to_params( $attributes ) {
        return $attributes;
    }

    /**
     * Renders a component from untrusted attributes, such as block attributes or Elementor widget settings
     *
     * @param array $attributes The attributes, as defined in get_atts()
     *
     * @return string The rendered component
     */
    public static function render_attributes( $attributes ) {

        $attributes = static::sanitize_attributes($attributes);

        // Components that display a single review, identified by an integer id, may only display reviews that are visible to the current user
        $atts = static::get_atts();

        if( isset($atts['id']['type']) && $atts['id']['type'] === 'integer' ) {

            if( $attributes['id'] && ! self::can_display_review($attributes['id']) ) {
                return '';
            }

            // Without an id, the current post is used, which should not be displayed if it requires a password
            if( ! $attributes['id'] && ! self::can_display_review(get_the_ID(), false) ) {
                return '';
            }

        }

        $params     = static::attributes_to_params( $attributes );
        $component  = new static( $params );

        return (string) $component->render(false);

    }

    /**
     * Checks if the data of a review can be displayed to the current user, as ids may be set by untrusted input.
     * The review should exist, be published or readable for the current user, and not require a password.
     *
     * @param int       $id             The id of the review
     * @param boolean   $require_review If the post should be a review. If false, any post can be given and an empty id passes.
     *
     * @return boolean True if the review can be displayed
     */
    public static function can_display_review( $id, $require_review = true ) {

        $id = absint($id);

        if( ! $id ) {
            return ! $require_review;
        }

        $post = get_post($id);

        if( ! $post || ($require_review && $post->post_type !== 'reviews') ) {
            return false;
        }

        if( $post->post_status !== 'publish' && ! current_user_can('read_post', $post->ID) ) {
            return false;
        }

        // Editors of the review may see its data without entering the password, such as in the block editor
        if( post_password_required($post) && ! current_user_can('edit_post', $post->ID) ) {
            return false;
        }

        return true;

    }

    /**
     * Renders a component
     *
     * @param boolean   $return     If we return the given template instead of rendering it
     */
    public function render( $render = true ) {

        if( ! $this->props ) {
            return $render ? null : '';
        }

        if( ! file_exists($this->template) ) {
            return $render ? null : '';
        }

        // Cast our object properties into the class variable, so they are accessible by the template file under the class name
        ${$this->class} = $this->props;

        if( ! $render ) {
            ob_start();
        }

        require( $this->template );

        if( ! $render ) {
            return ob_get_clean();
        }

    }

}
