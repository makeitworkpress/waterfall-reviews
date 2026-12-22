<?php
/**
 * Elementor widget for the reviews filter
 */
namespace Waterfall_Reviews\Views\Elementor;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Filter extends Widget {

    /**
     * The component rendered by this widget
     * @access protected
     */
    protected static $component = 'Waterfall_Reviews\Views\Components\Filter';

    public function get_name() {
        return 'wfr-filter-elementor';
    }

    public function get_title() {
        return __( 'Reviews Filter', 'wfr' );
    }

    public function get_icon() {
        return 'eicon-filter';
    }

    public function get_keywords() {
        return ['filter', 'search', 'sort', 'reviews'];
    }

    /**
     * The scripts the widget depends on
     *
     * @return array
     */
    public function get_script_depends() {
        return ['wfr-scripts'];
    }

    /**
     * Registers the widget controls
     */
    protected function register_controls() {

        $this->start_controls_section( 'section_general', ['label' => esc_html__('Filter', 'wfr')] );

        $this->add_text( 'target', __('Reviews Target ID', 'wfr'), __('The filter updates the Reviews widget with the same Target ID on this page.', 'wfr') );
        $this->add_select( 'category', __('Only Filter Within Category', 'wfr'), ['0' => __('All categories', 'wfr')] + self::get_term_options('reviews_category'), __('On review category archives, the current category is used.', 'wfr') );
        $this->add_switcher( 'instant', __('Instant Filtering', 'wfr'), __('Filters as soon as a field changes, without a filter button.', 'wfr') );
        $this->add_text( 'label', __('Filter Button Label', 'wfr'), '', ['instant' => ''] );

        $this->end_controls_section();

        $this->start_controls_section( 'section_fields', ['label' => esc_html__('Filter Fields', 'wfr')] );

        $fields = [
            'search'    => __('Search Field', 'wfr'),
            'sort'      => __('Sorting Field', 'wfr'),
            'price'     => __('Price Field', 'wfr'),
            'rating'    => __('Rating Field', 'wfr'),
            'taxonomy'  => __('Category Field', 'wfr')
        ];

        foreach( $fields as $field => $label ) {
            $this->add_switcher( $field, $label );
            $this->add_text( $field . '_label', sprintf( __('Label for %s', 'wfr'), $label ), __('Leave empty to use the default label.', 'wfr'), [$field => 'yes'] );

            if( $field === 'search' ) {
                $this->add_text( 'search_placeholder', __('Placeholder for Search Field', 'wfr'), '', ['search' => 'yes'] );
            }
        }

        $this->end_controls_section();

    }

    /**
     * Uses the current category on review category archives, just as the filter widget
     *
     * @return array The settings
     */
    protected function get_component_settings() {

        $settings   = parent::get_component_settings();
        $object     = get_queried_object();

        if( empty($settings['category']) && isset($object->term_id, $object->taxonomy) && $object->taxonomy === 'reviews_category' ) {
            $settings['category'] = $object->term_id;
        }

        return $settings;

    }

}
