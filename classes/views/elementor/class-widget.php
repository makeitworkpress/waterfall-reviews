<?php
/**
 * The base for the Elementor widgets of our components.
 *
 * The settings of a widget use the same keys as the attributes of the component (see Component::get_atts()),
 * so they are sanitized and converted in the same way as block attributes. Elementor settings are untrusted input,
 * as any user that can edit a post with Elementor can save them.
 */
namespace Waterfall_Reviews\Views\Elementor;
use Elementor as Elementor;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

abstract class Widget extends Elementor\Widget_Base {

    /**
     * The class of the component that is rendered by the widget
     * @access protected
     */
    protected static $component = '';

    /**
     * Name for the category used
     *
     * @return array The categories
     */
    public function get_categories() {
        return ['waterfall-widgets'];
    }

    /**
     * Returns the default value of a component attribute, converted to the format of Elementor controls
     *
     * @param string $key The attribute key
     * @return mixed The default
     */
    protected function default_value( $key ) {

        $class  = static::$component;
        $atts   = $class::get_atts();

        if( ! isset($atts[$key]) ) {
            return '';
        }

        if( $atts[$key]['type'] === 'boolean' ) {
            return $atts[$key]['default'] ? 'yes' : '';
        }

        return $atts[$key]['default'];

    }

    /**
     * Adds a switcher control
     *
     * @param string $key           The setting key, equal to the component attribute
     * @param string $label         The label
     * @param string $description   The optional description
     * @param array  $condition     The optional condition
     */
    protected function add_switcher( $key, $label, $description = '', $condition = [] ) {

        $this->add_control( $key, [
            'label'         => $label,
            'description'   => $description,
            'type'          => Elementor\Controls_Manager::SWITCHER,
            'default'       => $this->default_value($key),
            'label_on'      => __('Yes', 'wfr'),
            'label_off'     => __('No', 'wfr'),
            'condition'     => $condition
        ] );

    }

    /**
     * Adds a text control
     *
     * @param string $key           The setting key, equal to the component attribute
     * @param string $label         The label
     * @param string $description   The optional description
     * @param array  $condition     The optional condition
     */
    protected function add_text( $key, $label, $description = '', $condition = [] ) {

        $this->add_control( $key, [
            'label'         => $label,
            'description'   => $description,
            'type'          => Elementor\Controls_Manager::TEXT,
            'default'       => $this->default_value($key),
            'condition'     => $condition
        ] );

    }

    /**
     * Adds a select control
     *
     * @param string $key           The setting key, equal to the component attribute
     * @param string $label         The label
     * @param array  $options       The options as value => label
     * @param string $description   The optional description
     * @param array  $condition     The optional condition
     */
    protected function add_select( $key, $label, $options, $description = '', $condition = [] ) {

        $this->add_control( $key, [
            'label'         => $label,
            'description'   => $description,
            'type'          => Elementor\Controls_Manager::SELECT,
            'default'       => (string) $this->default_value($key),
            'options'       => $options,
            'condition'     => $condition
        ] );

    }

    /**
     * Adds a multiple select control. Not added if there are no options.
     *
     * @param string $key           The setting key, equal to the component attribute
     * @param string $label         The label
     * @param array  $options       The options as value => label
     * @param string $description   The optional description
     * @param array  $condition     The optional condition
     */
    protected function add_multiple( $key, $label, $options, $description = '', $condition = [] ) {

        if( ! $options ) {
            return;
        }

        $this->add_control( $key, [
            'label'         => $label,
            'description'   => $description,
            'type'          => Elementor\Controls_Manager::SELECT2,
            'default'       => $this->default_value($key),
            'multiple'      => true,
            'label_block'   => true,
            'options'       => $options,
            'condition'     => $condition
        ] );

    }

    /**
     * Adds a control to select the review for which the component is displayed
     *
     * @param string $key The setting key
     */
    protected function add_review_control( $key = 'id' ) {

        $this->add_control( $key, [
            'label'         => __('Review', 'wfr'),
            'description'   => __('The review to display. Uses the current review by default.', 'wfr'),
            'type'          => Elementor\Controls_Manager::SELECT2,
            'default'       => '0',
            'label_block'   => true,
            'options'       => ['0' => __('Current review', 'wfr')] + self::get_review_options()
        ] );

    }

    /**
     * Returns all published reviews as options
     *
     * @return array The reviews as id => title
     */
    public static function get_review_options() {

        $cache_key  = 'review_options_' . md5( wp_cache_get_last_changed('posts') );
        $reviews    = wp_cache_get( $cache_key, 'wfr' );

        if( is_array($reviews) ) {
            return $reviews;
        }

        $reviews    = [];
        $posts      = get_posts( ['fields' => 'ids', 'post_type' => 'reviews', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC', 'no_found_rows' => true] );

        foreach( $posts as $id ) {
            $reviews[$id] = html_entity_decode( get_the_title($id), ENT_QUOTES, get_bloginfo('charset') );
        }

        wp_cache_set( $cache_key, $reviews, 'wfr', DAY_IN_SECONDS );

        return $reviews;

    }

    /**
     * Returns the terms of a taxonomy as options
     *
     * @param string $taxonomy The taxonomy
     * @return array The terms as id => name
     */
    public static function get_term_options( $taxonomy ) {

        $terms = get_terms( ['fields' => 'id=>name', 'hide_empty' => false, 'taxonomy' => $taxonomy] );

        return is_array($terms) ? $terms : [];

    }

    /**
     * Returns the settings that are passed to the component
     *
     * @return array The settings
     */
    protected function get_component_settings() {
        return $this->get_settings_for_display();
    }

    /**
     * Renders the output of the widget
     */
    protected function render() {

        $class = static::$component;

        if( ! $class || ! class_exists($class) ) {
            return;
        }

        $output = $class::render_attributes( (array) $this->get_component_settings() );

        // Show a hint in the editor, as review components are empty if they are not used within a review
        if( ! trim($output) && Elementor\Plugin::$instance->editor->is_edit_mode() ) {
            $output = '<p class="wfr-elementor-placeholder">' . esc_html__('There is nothing to display with the current settings. Review components show the data of the current review, unless a review is selected.', 'wfr') . '</p>';
        }

        echo $output;

    }

    /**
     * Render as plain content. Our components are dynamic, so nothing is rendered.
     */
    public function render_plain_content() {}

}
