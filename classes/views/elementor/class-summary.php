<?php
/**
 * Elementor widget for the review summary, advantages and disadvantages
 */
namespace Waterfall_Reviews\Views\Elementor;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Summary extends Widget {

    /**
     * The component rendered by this widget
     * @access protected
     */
    protected static $component = 'Waterfall_Reviews\Views\Components\Summary';

    public function get_name() {
        return 'wfr-summary-elementor';
    }

    public function get_title() {
        return __( 'Review Summary', 'wfr' );
    }

    public function get_icon() {
        return 'eicon-bullet-list';
    }

    public function get_keywords() {
        return ['summary', 'advantages', 'disadvantages', 'pros', 'cons', 'review'];
    }

    /**
     * Registers the widget controls
     */
    protected function register_controls() {

        $this->start_controls_section( 'section_general', ['label' => esc_html__('Summary', 'wfr')] );

        $this->add_review_control();
        $this->add_switcher( 'summary', __('Show Summary', 'wfr') );
        $this->add_switcher( 'details', __('Show Advantages and Disadvantages', 'wfr') );
        $this->add_text( 'advantages_title', __('Advantages Title', 'wfr'), __('Leave empty to use the title from the customizer.', 'wfr'), ['details' => 'yes'] );
        $this->add_text( 'disadvantages_title', __('Disadvantages Title', 'wfr'), __('Leave empty to use the title from the customizer.', 'wfr'), ['details' => 'yes'] );
        $this->add_switcher( 'schema', __('Add Schema.org Markup', 'wfr'), __('Only enable this if the review template does not add review markup already.', 'wfr') );

        $this->end_controls_section();

    }

}
