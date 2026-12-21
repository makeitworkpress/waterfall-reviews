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
            'schema'                => ['type' => 'boolean', 'default' => false]              // Off by default, as the review template already adds schema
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
            'schema'                => true,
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
            'schema'                => $this->params['schema'],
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

        // The author is required for the review schema
        if( $this->params['schema'] && ! $this->props['author'] ) {
            $this->props['author'] = get_the_author_meta( 'display_name', (int) get_post_field('post_author', $id) );
        }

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
