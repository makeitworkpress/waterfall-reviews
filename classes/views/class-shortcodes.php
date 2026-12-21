<?php
/**
 * Registers the shortcodes for our components.
 * Shortcode attributes are untrusted input (contributors can use shortcodes), so these are sanitized by the components.
 */
namespace Waterfall_Reviews\Views;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Shortcodes {

    /**
     * The shortcodes, as shortcode => method
     */
    const SHORTCODES = [
        'wfr_charts'    => 'charts',
        'wfr_reviews'   => 'reviews',
        'wfr_tables'    => 'tables'
    ];

    /**
     * Set up the shortcodes
     */
    public function __construct() {

        foreach( self::SHORTCODES as $shortcode => $method ) {
            add_shortcode( $shortcode, [$this, $method] );
        }

    }

    /**
     * Charts shortcode
     *
     * @param array $atts The shortcode attributes
     * @return string The chart
     */
    public function charts( $atts = [] ) {

        // Default attributes
        $atts = shortcode_atts( [
            'categories' => '',                                 // Only displays data from these review category ids, separate by comma
            'groups'     => '',                                 // Limits the display only to certain groups of criteria (for criteria, use sanitized criteria keys)
            'id'         => 'wfr_chart_data',                   // The default id for the chart
            'include'    => '',                                 // If valid, only includes these posts ids in the query
            'label'      => '',                                 // Label that is used for selecting charts - if empty, hides the form
            'meta'       => '',                                 // Indicates the metafield that is used as a source of loading and ordering the default chart data
            'normal'     => __('Normal Values', 'wfr'),         // The button for normal chart loading
            'tags'       => '',                                 // Only displays data from these review tag ids, separate by tag
            'select'     => __('Select data', 'wfr'),           // Label that is used for the default option
            'weighted'   => __('Price Weighted Values', 'wfr'), // The button for weighted chart loading
            'weight'     => false                               // Allows the display of price weighted data if supported
        ], $atts, 'charts' );

        $atts['form'] = $atts['label'] !== ''; // Shows the form if we have a label

        return Components\Charts::render_attributes( $atts );

    }

    /**
     * Reviews shortcode
     *
     * @param array $atts The shortcode attributes
     * @return string The reviews
     */
    public function reviews( $atts = [] ) {

        // Default attributes
        $atts = shortcode_atts( [
            'button'            => '',
            'categories'        => '',
            'grid'              => 'full',
            'height'            => 0,
            'rating'            => true,
            'excerpt'           => false,
            'exclude'           => '',
            'featured'          => 'logo',
            'include'           => '',
            'image'             => true,
            'image_enlarge'     => true,
            'image_float'       => 'left',
            'image_size'        => 'thumbnail',
            'offset'            => 0,
            'number'            => 10,
            'pagination'        => false,
            'price'             => true,
            'price_button'      => '',
            'sort'              => 'rating_desc',
            'summary'           => false,
            'tags'              => '',
            'target'            => 'wfr-reviews-component',
            'title'             => 'h3',
            'view'              => 'list'
        ], $atts, 'reviews' );

        $args = Components\Reviews::settings_to_params( $atts );
        $args['attributes']['class'] .= ' wfr-shortcode';

        $reviews = new Components\Reviews( $args );
        return $reviews->render(false);

    }

    /**
     * Tables shortcode
     *
     * @param array $atts The shortcode attributes
     * @return string The tables
     */
    public function tables( $atts = [] ) {

        // Default attributes
        $atts = shortcode_atts( [
            'attributes'    => '',      // Limits the display only to the given criteria attributes (use attribute meta keys)
            'categories'    => '',      // Only displays data from these review category ids
            'groups'        => '',      // Only show the content from the given groups
            'label'         => '',      // Label that is used for selecting reviews. If set, a selection form is shown.
            'load'          => true,    // Loads the table directly if set to true. Warning! Loads all reviews if no reviews are defined.
            'price'         => __('Get', 'wfr'), // Button to the offer, empty or false to hide
            'properties'    => '',      // Limits the display only to the given properties (use property meta keys)
            'reviews'       => '',      // Default reviews to load
            'tags'          => '',      // Only displays data from these review tag ids
            'title'         => true,    // Displaces the title of a review within the table
            'view'          => 'table', // We either show 'tabs' or a complete 'table'
            'weight'        => false,   // If values need to be weighted
        ], $atts, 'tables' );

        // A form is set to true if we specify a label
        $atts['form']           = $atts['label'] !== '';
        $atts['price_label']    = is_string($atts['price']) && ! in_array( strtolower($atts['price']), ['', 'false', '0', 'no'], true ) ? $atts['price'] : '';
        $atts['price']          = $atts['price_label'] !== '';

        return Components\Tables::render_attributes( $atts );

    }

}
