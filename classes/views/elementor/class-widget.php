<?php
/**
 * The base for the Elementor widgets of our components.
 *
 * The settings of a widget are converted into the attributes of the component (see Component::get_atts()) by
 * get_component_settings(), so they are sanitized in the same way as block attributes. Elementor settings are untrusted
 * input, as any user that can edit a post with Elementor can save them.
 */
namespace Waterfall_Reviews\Views\Elementor;
use Elementor as Elementor;
use Elementor\Controls_Manager as Controls_Manager;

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
            'type'          => Controls_Manager::SWITCHER,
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
            'type'          => Controls_Manager::TEXT,
            'default'       => $this->default_value($key),
            'condition'     => $condition
        ] );

    }

    /**
     * Adds a number control
     *
     * @param string $key           The setting key, equal to the component attribute
     * @param string $label         The label
     * @param string $description   The optional description
     * @param array  $condition     The optional condition
     */
    protected function add_number( $key, $label, $description = '', $condition = [] ) {

        $class  = static::$component;
        $atts   = $class::get_atts();

        $this->add_control( $key, [
            'label'         => $label,
            'description'   => $description,
            'type'          => Controls_Manager::NUMBER,
            'default'       => $this->default_value($key),
            'min'           => isset($atts[$key]['min']) ? $atts[$key]['min'] : null,
            'max'           => isset($atts[$key]['max']) ? $atts[$key]['max'] : null,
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
            'type'          => Controls_Manager::SELECT,
            'default'       => (string) $this->default_value($key),
            'options'       => $options,
            'condition'     => $condition
        ] );

    }

    /**
     * Adds a multiple select control. Not added if there are no options.
     *
     * @param string $key           The setting key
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
            'type'          => Controls_Manager::SELECT2,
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
            'type'          => Controls_Manager::SELECT2,
            'default'       => '0',
            'label_block'   => true,
            'options'       => ['0' => __('Current review', 'wfr')] + self::get_review_options()
        ] );

    }

    /**
     * Adds controls for the colors and typography of a selector, in the style tab
     *
     * @param string $key       The prefix for the setting keys
     * @param string $label     The label
     * @param string $selector  The CSS selector, relative to the widget
     * @param bool   $separator Whether to add a separator before the controls
     */
    protected function add_text_style( $key, $label, $selector, $separator = true ) {

        $this->add_control( $key . '_color', [
            'label'     => sprintf( __('%s Color', 'wfr'), $label ),
            'type'      => Controls_Manager::COLOR,
            'selectors' => ['{{WRAPPER}} ' . $selector => 'color: {{VALUE}};'],
            'separator' => $separator ? 'before' : 'none'
        ] );

        $this->add_group_control( Elementor\Group_Control_Typography::get_type(), [
            'name'      => $key . '_typography',
            'label'     => sprintf( __('%s Typography', 'wfr'), $label ),
            'selector'  => '{{WRAPPER}} ' . $selector
        ] );

    }

    /**
     * Adds controls for the box of a component, such as the background, border and padding, in the style tab
     *
     * @param string $selector The CSS selector, relative to the widget
     */
    protected function add_box_style( $selector ) {

        $this->add_group_control( Elementor\Group_Control_Background::get_type(), [
            'name'      => 'box_background',
            'label'     => __('Background', 'wfr'),
            'types'     => ['classic', 'gradient'],
            'selector'  => '{{WRAPPER}} ' . $selector
        ] );

        $this->add_responsive_control( 'box_padding', [
            'label'         => __('Padding', 'wfr'),
            'type'          => Controls_Manager::DIMENSIONS,
            'size_units'    => ['px', 'em', '%'],
            'selectors'     => ['{{WRAPPER}} ' . $selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'],
            'separator'     => 'before'
        ] );

        $this->add_group_control( Elementor\Group_Control_Border::get_type(), [
            'name'      => 'box_border',
            'label'     => __('Border', 'wfr'),
            'selector'  => '{{WRAPPER}} ' . $selector
        ] );

        $this->add_control( 'box_border_radius', [
            'label'         => __('Border Radius', 'wfr'),
            'type'          => Controls_Manager::DIMENSIONS,
            'size_units'    => ['px', '%'],
            'selectors'     => ['{{WRAPPER}} ' . $selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']
        ] );

        $this->add_group_control( Elementor\Group_Control_Box_Shadow::get_type(), [
            'name'      => 'box_shadow',
            'label'     => __('Box Shadow', 'wfr'),
            'selector'  => '{{WRAPPER}} ' . $selector
        ] );

    }

    /**
     * Adds a control for the color of icons, in the style tab
     *
     * @param string $selector The CSS selector, relative to the widget
     */
    protected function add_icon_style( $selector ) {

        $this->add_control( 'icon_color', [
            'label'     => __('Icon Color', 'wfr'),
            'type'      => Controls_Manager::COLOR,
            'selectors' => ['{{WRAPPER}} ' . $selector => 'color: {{VALUE}};'],
            'separator' => 'before'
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

        $terms = get_terms( ['fields' => 'id=>name', 'hide_empty' => false, 'taxonomy' => $taxonomy, 'number' => 500] );

        return is_array($terms) ? array_map( function( $name ) { return html_entity_decode( $name, ENT_QUOTES, get_bloginfo('charset') ); }, $terms ) : [];

    }

    /**
     * Returns the settings that are passed to the component, using the keys of the component attributes
     *
     * @return array The settings
     */
    protected function get_component_settings() {
        return $this->get_settings_for_display();
    }

    /**
     * Whether we are editing within Elementor, either when the preview loads or when the editor renders a widget
     *
     * @return bool
     */
    protected function is_edit_mode() {

        $elementor = Elementor\Plugin::$instance;

        if( isset($elementor->preview) && $elementor->preview->is_preview_mode() ) {
            return true;
        }

        return isset($elementor->editor) && $elementor->editor->is_edit_mode();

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
        if( ! trim($output) && $this->is_edit_mode() ) {
            $output = '<p class="wfr-elementor-placeholder">' . esc_html__('There is nothing to display with the current settings. Review components show the data of the current review, unless a review is selected.', 'wfr') . '</p>';
        }

        echo $output;

    }

    /**
     * Render as plain content. Our components are dynamic, so nothing is rendered.
     */
    public function render_plain_content() {}

}
