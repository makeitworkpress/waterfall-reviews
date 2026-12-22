<?php
/**
 * Elementor widget for (comparison) tables of reviews
 */
namespace Waterfall_Reviews\Views\Elementor;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Tables extends Widget {

    /**
     * The component rendered by this widget
     * @access protected
     */
    protected static $component = 'Waterfall_Reviews\Views\Components\Tables';

    public function get_name() {
        return 'wfr-tables-elementor';
    }

    public function get_title() {
        return __( 'Review Tables', 'wfr' );
    }

    public function get_icon() {
        return 'eicon-table';
    }

    public function get_keywords() {
        return ['table', 'compare', 'comparison', 'properties', 'reviews'];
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

        $options    = wf_get_data();
        $criteria   = wfr_get_rating_criteria();
        $properties = [];
        $attributes = [];

        if( isset($options['properties']) && is_array($options['properties']) ) {
            foreach( $options['properties'] as $property ) {
                if( isset($property['name']) && $property['name'] ) {
                    $properties[wfr_get_item_key($property, '_property')] = $property['name'];
                }
            }
        }

        foreach( $criteria as $key => $name ) {
            if( isset($options[$key . '_attributes']) && is_array($options[$key . '_attributes']) ) {
                foreach( $options[$key . '_attributes'] as $attribute ) {
                    if( isset($attribute['name']) && $attribute['name'] ) {
                        $attributes[wfr_get_item_key($attribute, '_' . $key . '_attribute')] = $name . ': ' . $attribute['name'];
                    }
                }
            }
        }

        $this->start_controls_section( 'section_reviews', ['label' => esc_html__('Reviews', 'wfr')] );

        $this->add_multiple( 'reviews', __('Reviews to Display', 'wfr'), self::get_review_options(), __('Leave empty to display all reviews (from the categories and tags below).', 'wfr') );
        $this->add_multiple( 'categories', __('Review Categories', 'wfr'), self::get_term_options('reviews_category') );
        $this->add_multiple( 'tags', __('Review Tags', 'wfr'), self::get_term_options('reviews_tag') );
        $this->add_switcher( 'form', __('Let Visitors Select Reviews', 'wfr'), __('Shows a form to select at least two reviews to compare.', 'wfr') );
        $this->add_text( 'label', __('Selection Label', 'wfr'), __('Leave empty to use the default label.', 'wfr'), ['form' => 'yes'] );
        $this->add_switcher( 'load', __('Load the Table Directly', 'wfr'), __('If disabled, the table is only loaded after visitors select reviews.', 'wfr') );

        $this->end_controls_section();

        $this->start_controls_section( 'section_contents', ['label' => esc_html__('Table Contents', 'wfr')] );

        $this->add_select( 'view', __('Display', 'wfr'), ['table' => __('Complete Table', 'wfr'), 'tabs' => __('Tabs per Group', 'wfr')] );
        $this->add_multiple( 'groups', __('Limit to Groups', 'wfr'), array_merge(['general' => __('General', 'wfr'), 'properties' => __('Properties', 'wfr')], $criteria), __('Leave empty to show all groups.', 'wfr') );
        $this->add_multiple( 'properties', __('Limit to Properties', 'wfr'), $properties, __('Leave empty to show all properties.', 'wfr') );
        $this->add_multiple( 'attributes', __('Limit to Criteria Attributes', 'wfr'), $attributes, __('Leave empty to show all attributes.', 'wfr') );
        $this->add_switcher( 'title', __('Show Review Titles', 'wfr') );
        $this->add_switcher( 'weight', __('Show Price Weighted Values', 'wfr') );
        $this->add_switcher( 'price', __('Show Price Buttons', 'wfr') );
        $this->add_text( 'price_label', __('Price Button Label', 'wfr'), __('Leave empty to use the default label.', 'wfr'), ['price' => 'yes'] );

        $this->end_controls_section();

    }

}
