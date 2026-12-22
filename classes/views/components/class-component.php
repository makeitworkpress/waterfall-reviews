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
     * The names of block attributes for attributes of components that are reserved by WordPress for blocks.
     * The style of a component, such as the display style of the rating, is display_style in blocks, as style holds the block supports.
     */
    const BLOCK_ALIASES = ['style' => 'display_style'];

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
     * @access protected
     */
    protected $customizer = [];

    /**
     * Contains our customizer layout options, including the defaults of this plugin
     * @access protected
     */
    protected $layout = [];

    /**
     * Contains our general options
     * @access protected
     */
    protected $options = [];

    /**
     * Contains the parameters for a component
     * @access public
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
     * @param array     $params     The parameters for our component
     * @param boolean   $format     If we want to query and format by default
     * @param boolean   $render     If we want to render by default
     */
    public function __construct( $params = [], $format = true, $render = false ) {

        $this->customizer   = (array) wf_get_data('customizer');
        $this->layout       = wfr_get_layout(); // Includes defaults for settings that are not saved yet
        $this->options      = (array) wf_get_data();
        $this->params       = is_array($params) ? $params : [];

        $this->initialize();

        // If format is true, we query and format
        if( $format ) {
            $this->format();
        }

        // Default template
        $this->class    = strtolower( (new ReflectionClass($this))->getShortName() );
        $this->template = apply_filters( 'wfr_components_template_' . $this->class, WFR_PATH . 'templates/components/' . $this->class  . '.php' );
        $this->props    = apply_filters( 'wfr_components_props_' . $this->class, $this->props, $this->params );

        // If render is true, we render by default
        if( $render ) {
            $this->render();
        }

    }

    /**
     * This function initializes our components, and set its default parameters
     */
    abstract protected function initialize();

    /**
     * Queries the data of the component from the database and formats it for use, setting the properties.
     * Child classes override this method. Components that still define the deprecated query() method keep working.
     */
    protected function format() {
        $this->query();
    }

    /**
     * Queries and formats the data of the component.
     *
     * @deprecated 0.3.1 Override format() instead.
     */
    protected function query() {}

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
     * - enum: the allowed values (string, or the items of an array)
     * - items: the type of array items: integer (such as post or term ids), key (such as meta keys) or string
     * - format: text (sanitize_text_field, the default), key (sanitize_key), textarea, url, json or locale for strings
     * - min, max: limits for integers and numbers
     *
     * @return array The attribute schema
     */
    public static function get_atts() {
        return [];
    }

    /**
     * The parts of the block of this component that can be styled in the block editor, such as the title or button of the items
     * in a list. Each part has a label, a css selector within the block and the styles it supports: color, background, typography
     * (including alignment), border and spacing (padding and margin). See MakeitWorkPress\WP_Components\Parts of the Waterfall theme.
     *
     * @return array The parts, as key => ['label' => '', 'selector' => '', 'supports' => [], 'variables' => [], 'properties' => []]
     */
    public static function get_parts() {
        return [];
    }

    /**
     * The supports of parts with text, boxes (such as cards) and buttons
     */
    const PART_TEXT     = ['color', 'typography', 'spacing'];
    const PART_BOX      = ['background', 'border', 'spacing'];
    const PART_BUTTON   = ['color', 'background', 'typography', 'border', 'spacing'];

    /**
     * Returns the definition of a part
     *
     * @param string $label     The label
     * @param string $selector  The css selector within the block
     * @param array  $supports  The supported styles
     * @param array  $variables Styles that are set as css custom property on the block, as style => property
     *
     * @return array The part
     */
    protected static function part( $label, $selector, array $supports, array $variables = [] ) {
        return ['label' => $label, 'selector' => $selector, 'supports' => $supports, 'variables' => $variables];
    }

    /**
     * Returns the parts of a button: the button itself and its hover state
     *
     * @param string $key       The key of the part
     * @param string $label     The label
     * @param string $selector  The css selector of the button
     *
     * @return array The parts
     */
    protected static function button_parts( $key, $label, $selector ) {
        $hover = implode( ', ', array_map( function( $item ) { return trim($item) . ':hover'; }, explode( ',', $selector ) ) );

        return [
            $key            => self::part( $label, $selector, self::PART_BUTTON ),
            $key . '-hover' => self::part( sprintf( __('%s on Hover', 'wfr'), $label ), $hover, ['color', 'background', 'border'] )
        ];
    }

    /**
     * Returns the parts of the items in a list of posts, which uses the posts molecule of WP Components
     *
     * @return array The parts
     */
    protected static function list_parts() {
        return [
            'item'          => self::part( __('Items', 'wfr'), '.molecule-post', self::PART_BOX ),
            'image'         => self::part( __('Images', 'wfr'), '.entry-image img', ['border'] ),
            'title'         => self::part( __('Titles', 'wfr'), '.entry-title, .entry-title a', self::PART_TEXT ),
            'title-hover'   => self::part( __('Titles on Hover', 'wfr'), '.entry-title a:hover', ['color'] ),
            'text'          => self::part( __('Text', 'wfr'), '.entry-content, .entry-content .atom-content', self::PART_TEXT )
        ] + self::button_parts( 'button', __('Buttons', 'wfr'), '.entry-footer > .atom-button' ) + [
            'pagination'    => self::part( __('Pagination', 'wfr'), '.atom-pagination .page-numbers', self::PART_BUTTON ),
            'pagination-current' => self::part( __('Current Page', 'wfr'), '.atom-pagination .page-numbers.current', ['color', 'background', 'border'] )
        ];
    }

    /**
     * Converts the attributes of a block into the attributes of the component, see BLOCK_ALIASES.
     * Blocks saved before the alias was introduced may still have the attribute of the component, such as a style of text.
     *
     * @param array $attributes The block attributes
     * @param array $saved      The attributes as saved in the content
     *
     * @return array The attributes of the component
     */
    public static function from_block_attributes( array $attributes, array $saved = [] ) {

        foreach( self::BLOCK_ALIASES as $key => $alias ) {

            // The attribute of WordPress, such as the style object of the block supports, is not an attribute of the component
            unset( $attributes[$key] );

            if( ! array_key_exists($key, static::get_atts()) ) {
                continue;
            }

            if( isset($attributes[$alias]) ) {
                $attributes[$key] = $attributes[$alias];
            }

            if( isset($saved[$key]) && is_string($saved[$key]) && ( ! isset($saved[$alias]) || $saved[$alias] === '' ) ) {
                $attributes[$key] = $saved[$key];
            }

            unset( $attributes[$alias] );
        }

        return $attributes;

    }

    /**
     * Returns the attributes in the format used by register_block_type
     *
     * @return array The block attributes
     */
    public static function get_block_attributes() {

        $attributes = [];

        foreach( static::get_atts() as $key => $att ) {

            // Attributes that are used by WordPress for blocks, such as style for the block supports, have another name
            $key = isset(self::BLOCK_ALIASES[$key]) ? self::BLOCK_ALIASES[$key] : $key;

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
                if( isset($att['items']) && $att['items'] === 'integer' ) {
                    return wfr_parse_id_list( $value, 500 );
                }

                if( isset($att['items']) && $att['items'] === 'key' ) {
                    $value = wfr_parse_key_list( $value );
                } else {
                    $value = is_array($value) ? array_values( array_filter($value, 'is_scalar') ) : [];
                    $value = array_values( array_unique( array_filter( array_map( 'sanitize_text_field', $value ) ) ) );
                }

                return isset($att['enum']) ? array_values( array_intersect($value, $att['enum']) ) : $value;
            default:

                if( ! is_scalar($value) ) {
                    return $att['default'];
                }

                $value = self::sanitize_string( (string) $value, isset($att['format']) ? $att['format'] : 'text' );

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
     * Sanitizes a string according to its format
     *
     * @param string $value  The value
     * @param string $format The format
     *
     * @return string The sanitized string
     */
    private static function sanitize_string( $value, $format ) {

        switch( $format ) {
            case 'key':
                return sanitize_key( $value );
            case 'textarea':
                return sanitize_textarea_field( $value );
            case 'url':
                return esc_url_raw( $value );
            case 'json':
                // Only a valid JSON array is accepted, which is encoded again so nothing but JSON can be printed
                $decoded = json_decode( $value, true );
                return is_array($decoded) ? (string) wp_json_encode( $decoded ) : '';
            case 'locale':
                return preg_match( '/^[a-z]{2,3}(-[a-z]{2,4})?$/i', $value ) ? $value : '';
            default:
                return sanitize_text_field( $value );
        }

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
     * @param boolean   $render  If set to false, returns the given template
     * @return string|null The rendered template if $render is false
     */
    public function render( $render = true ) {

        if( ! $this->props || ! file_exists($this->template) ) {
            return $render ? null : '';
        }

        // The properties are available in the template as $props, and under the name of the component, such as $prices
        $props          = $this->props;
        ${$this->class} = $this->props;

        if( ! $render ) {
            ob_start();
        }

        require( $this->template );

        if( ! $render ) {
            return ob_get_clean();
        }

        return null;

    }

}
