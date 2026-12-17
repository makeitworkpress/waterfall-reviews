<?php
/**
 * Elementor widget for the ratings of a review
 */
namespace Waterfall_Reviews\Views\Elementor;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Rating extends Widget {

    /**
     * The component rendered by this widget
     * @access protected
     */
    protected static $component = 'Waterfall_Reviews\Views\Components\Rating';

    public function get_name() {
        return 'wfr-rating-elementor';
    }

    public function get_title() {
        return __( 'Review Rating', 'wfr' );
    }

    public function get_icon() {
        return 'eicon-rating';
    }

    public function get_keywords() {
        return ['rating', 'score', 'stars', 'criteria', 'review'];
    }

    /**
     * Registers the widget controls
     */
    protected function register_controls() {

        $this->start_controls_section( 'section_general', ['label' => esc_html__('Rating', 'wfr')] );

        $this->add_review_control();

        $this->add_multiple( 'source', __('Ratings to Show', 'wfr'), [
            'overall'   => __('Overall Rating', 'wfr'),
            'users'     => __('Visitors Rating', 'wfr'),
            'criteria'  => __('Criteria Ratings', 'wfr')
        ] );

        $this->add_multiple( 'criteria', __('Limit to Criteria', 'wfr'), wfr_get_rating_criteria(), __('Leave empty to show all criteria.', 'wfr') );

        $this->add_select( 'style', __('Rating Style', 'wfr'), [
            ''              => __('Default (Theme Settings)', 'wfr'),
            'stars'         => __('Stars', 'wfr'),
            'bars'          => __('Bars', 'wfr'),
            'circles'       => __('Circles', 'wfr'),
            'numbers'       => __('Numbers', 'wfr'),
            'smileys'       => __('Smileys', 'wfr'),
            'percentages'   => __('Percentages', 'wfr')
        ] );

        $this->add_switcher( 'names', __('Show Rating Names', 'wfr') );
        $this->add_text( 'nothing', __('Text if no Ratings are Found', 'wfr'), __('Leave empty to use the default text.', 'wfr') );

        $this->add_select( 'schema', __('Schema.org Markup', 'wfr'), [
            ''          => __('None', 'wfr'),
            'aggregate' => __('Aggregate Rating', 'wfr'),
            'review'    => __('Review Rating', 'wfr')
        ], __('Only add markup if the review template does not add rating markup already.', 'wfr') );

        $this->end_controls_section();

    }

}
