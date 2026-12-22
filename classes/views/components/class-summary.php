<?php
/**
 * Displays the summary of a single review, including advantages and disadvantages
 */
namespace Waterfall_Reviews\Views\Components;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Summary extends Component {

    /**
     * The block settings
     * @access public
     */
    public static $block = [
        'title'         => 'Review Summary',
        'description'   => 'Displays the summary, advantages and disadvantages of a review.',
        'icon'          => 'editor-ul',
        'keywords'      => ['summary', 'advantages', 'disadvantages', 'pros', 'cons', 'review']
    ];

    /**
     * The parts of the block that can be styled, see Component::get_parts()
     *
     * @return array The parts
     */
    public static function get_parts() {
        return [
            'summary-size'              => ['label' => __('Summary Size', 'wfr'), 'type' => 'font-size'],
            'summary-background'        => ['label' => __('Advantages and Disadvantages Background', 'wfr'), 'type' => 'background'],
            'summary-titles-size'       => ['label' => __('Advantages and Disadvantages Titles Size', 'wfr'), 'type' => 'font-size'],
            'advantages-color'          => ['label' => __('Advantages Icon Color', 'wfr'), 'type' => 'color'],
            'disadvantages-color'       => ['label' => __('Disadvantages Icon Color', 'wfr'), 'type' => 'color']
        ];
    }

    /**
     * The attributes for blocks and widgets
     *
     * @return array
     */
    public static function get_atts() {
        return [
            'id'                    => ['type' => 'integer', 'default' => 0, 'min' => 0],     // The review, defaults to the current post
            'summary'               => ['type' => 'boolean', 'default' => true],
            'details'               => ['type' => 'boolean', 'default' => true],              // Advantages and disadvantages
            'advantages_title'      => ['type' => 'string', 'default' => ''],                 // Defaults to the customizer setting
            'disadvantages_title'   => ['type' => 'string', 'default' => ''],                 // Defaults to the customizer setting
            'schema'                => ['type' => 'boolean', 'default' => false]              // Deprecated: structured data is added as JSON-LD by Views\Schema
        ];
    }

    /**
     * Converts the attributes into parameters
     *
     * @param array $attributes The sanitized attributes
     * @return array
     */
    protected static function attributes_to_params( $attributes ) {

        // Empty titles use the defaults from the customizer
        foreach( ['advantages_title', 'disadvantages_title'] as $title ) {
            if( $attributes[$title] === '' ) {
                unset($attributes[$title]);
            }
        }

        return $attributes;

    }

    protected function initialize() {

        // Parameters
        $this->params = wp_parse_args( $this->params, [
            'advantages_title'      => isset($this->layout['reviews_ad_title']) ? $this->layout['reviews_ad_title'] : '',
            'author'                => '',
            'details'               => true,
            'disadvantages_title'   => isset($this->layout['reviews_dis_title']) ? $this->layout['reviews_dis_title'] : '',
            'id'                    => 0,
            'schema'                => false,   // Deprecated: structured data is added as JSON-LD by Views\Schema
            'summary'               => true
        ] );

        if( ! $this->params['id'] ) {
            $this->params['id'] = $this->current_post_id();
        }

        // Displayed properties
        $this->props    = [
            'advantages_title'      => '',
            'advantages'            => [],
            'author'                => $this->params['author'],
            'description'           => '',
            'disadvantages'         => [],
            'disadvantages_title'   => '',
            'schema'                => false,   // Deprecated, kept for custom templates
            'summary'               => ''
        ];

        // Without a review, there is nothing to show
        if( ! $this->params['id'] ) {
            $this->props = [];
        }

        $this->template = 'summary';

    }

    /**
     * Queries the details
     */
    protected function format() {

        if( ! $this->props ) {
            return;
        }

        $id = $this->params['id'];

        if( $this->params['advantages_title'] ) {
            $this->props['advantages_title'] = $this->params['advantages_title'];
        }

        if( $this->params['disadvantages_title'] ) {
            $this->props['disadvantages_title'] = $this->params['disadvantages_title'];
        }

        if( $this->params['summary'] ) {
            $this->props['description'] = get_post_meta( $id, 'summary', true );
        }

        if( $this->params['details'] ) {

            foreach( ['advantages', 'disadvantages'] as $aspect ) {
                $meta = get_post_meta( $id, $aspect, true );

                if( ! $meta || ! is_array($meta) ) {
                    continue;
                }

                foreach( $meta as $listed ) {

                    if( ! isset($listed['name']) || ! $listed['name'] ) {
                        continue;
                    }

                    $this->props[$aspect][] = $listed['name'];

                }

            }

        }

    }

}
