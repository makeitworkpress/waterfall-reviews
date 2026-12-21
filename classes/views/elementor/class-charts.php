<?php
/**
 * Elementor widget for review charts
 */
namespace Waterfall_Reviews\Views\Elementor;
use Waterfall_Reviews\Views\Components as Components;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Charts extends Widget {

    /**
     * The component rendered by this widget
     * @access protected
     */
    protected static $component = 'Waterfall_Reviews\Views\Components\Charts';

    public function get_name() {
        return 'wfr-charts-elementor';
    }

    public function get_title() {
        return __( 'Review Charts', 'wfr' );
    }

    public function get_icon() {
        return 'eicon-skill-bar';
    }

    public function get_keywords() {
        return ['chart', 'compare', 'graph', 'reviews'];
    }

    /**
     * The scripts the widget depends on
     *
     * @return array
     */
    public function get_script_depends() {
        return ['wfr-chart', 'wfr-scripts'];
    }

    /**
     * Registers the widget controls
     */
    protected function register_controls() {

        // Builds the options for the data that can be charted
        $charts     = new Components\Charts( [], false );
        $groups     = [];
        $metas      = ['' => __('None (only show the selector)', 'wfr')];

        foreach( $charts->get_selector_groups() as $key => $group ) {
            $groups[str_replace('_attributes', '', $key)] = $group['label'];

            foreach( $group['options'] as $meta => $label ) {
                $metas[$meta] = $group['label'] . ': ' . $label;
            }
        }

        $this->start_controls_section( 'section_data', ['label' => esc_html__('Chart Data', 'wfr')] );

        $this->add_select( 'meta', __('Load Data by Default', 'wfr'), $metas );
        $this->add_switcher( 'weight', __('Allow Price Weighted Values', 'wfr'), __('Shows buttons to switch to values weighted by price, for data that supports this.', 'wfr') );
        $this->add_text( 'normal', __('Normal Values Button', 'wfr'), '', ['weight' => 'yes'] );
        $this->add_text( 'weighted', __('Weighted Values Button', 'wfr'), '', ['weight' => 'yes'] );

        $this->end_controls_section();

        $this->start_controls_section( 'section_selector', ['label' => esc_html__('Data Selector', 'wfr')] );

        $this->add_switcher( 'form', __('Show Data Selector', 'wfr') );
        $this->add_text( 'label', __('Selector Label', 'wfr'), __('Leave empty to use the default label.', 'wfr'), ['form' => 'yes'] );
        $this->add_text( 'select', __('Default Option Label', 'wfr'), '', ['form' => 'yes'] );
        $this->add_multiple( 'groups', __('Limit to Groups', 'wfr'), $groups, __('Leave empty to show all groups of data.', 'wfr'), ['form' => 'yes'] );

        $this->end_controls_section();

        $this->start_controls_section( 'section_query', ['label' => esc_html__('Reviews', 'wfr')] );

        $this->add_multiple( 'include', __('Only Include These Reviews', 'wfr'), self::get_review_options() );
        $this->add_multiple( 'categories', __('Review Categories', 'wfr'), self::get_term_options('reviews_category') );
        $this->add_multiple( 'tags', __('Review Tags', 'wfr'), self::get_term_options('reviews_tag') );

        $this->end_controls_section();

    }

    /**
     * Each widget uses its own unique chart id
     *
     * @return array The settings
     */
    protected function get_component_settings() {
        $settings       = parent::get_component_settings();
        $settings['id'] = 'wfrChart' . preg_replace( '/[^A-Za-z0-9_]/', '', $this->get_id() );
        return $settings;
    }

}
