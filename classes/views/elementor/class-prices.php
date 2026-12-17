<?php
/**
 * Elementor widget for the prices of a review
 */
namespace Waterfall_Reviews\Views\Elementor;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Prices extends Widget {

    /**
     * The component rendered by this widget
     * @access protected
     */
    protected static $component = 'Waterfall_Reviews\Views\Components\Prices';

    public function get_name() {
        return 'wfr-prices-elementor';
    }

    public function get_title() {
        return __( 'Review Prices', 'wfr' );
    }

    public function get_icon() {
        return 'eicon-price-list';
    }

    public function get_keywords() {
        return ['price', 'prices', 'offer', 'affiliate', 'review'];
    }

    /**
     * Registers the widget controls
     */
    protected function register_controls() {

        $this->start_controls_section( 'section_general', ['label' => esc_html__('Prices', 'wfr')] );

        $this->add_review_control();
        $this->add_switcher( 'single', __('Only Show the Best Price', 'wfr') );
        $this->add_switcher( 'best', __('Show Best Price on Top', 'wfr') );
        $this->add_switcher( 'names', __('Show Supplier Names', 'wfr') );
        $this->add_switcher( 'button', __('Show Buttons to Suppliers', 'wfr') );
        $this->add_text( 'button_label', __('Button Label', 'wfr'), __('Leave empty to use the label from the customizer. A label set for a price itself has preference.', 'wfr'), ['button' => 'yes'] );
        $this->add_switcher( 'schema', __('Add Schema.org Markup', 'wfr'), __('Only enable this if the review template does not add offer markup already.', 'wfr') );

        $this->end_controls_section();

    }

}
