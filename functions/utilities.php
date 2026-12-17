<?php
/**
 * Utility functions used by Waterfall Reviews
 */
defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

/**
 * Returns the query arguments for each of the supported sorting options
 *
 * @return array The arguments, keyed by sorting option
 */
function wfr_get_sorting_arguments() {

    return [
        'date_asc'      => ['order' => 'ASC', 'orderby' => 'date'],
        'date_desc'     => ['order' => 'DESC', 'orderby' => 'date'],
        'price_asc'     => ['order' => 'ASC', 'orderby' => 'meta_value_num', 'meta_key' => 'price'],
        'price_desc'    => ['order' => 'DESC', 'orderby' => 'meta_value_num', 'meta_key' => 'price'],
        'rating_asc'    => ['order' => 'ASC', 'orderby' => 'meta_value_num', 'meta_key' => 'rating'],
        'rating_desc'   => ['order' => 'DESC', 'orderby' => 'meta_value_num', 'meta_key' => 'rating'],
        'title_asc'     => ['order' => 'ASC', 'orderby' => 'title'],
        'title_desc'    => ['order' => 'DESC', 'orderby' => 'title'],
        'value_asc'     => [
            'meta_query'    => [
                'relation'  => 'AND',
                'price'     => ['compare' => 'EXISTS', 'key' => 'price', 'type' => 'NUMERIC'],
                'rating'    => ['compare' => 'EXISTS', 'key' => 'rating', 'type' => 'NUMERIC']
            ],
            'orderby'       => ['price' => 'DESC', 'rating' => 'ASC']
        ],
        'value_desc'    => [
            'meta_query'    => [
                'relation'  => 'AND',
                'price'     => ['compare' => 'EXISTS', 'key' => 'price', 'type' => 'NUMERIC'],
                'rating'    => ['compare' => 'EXISTS', 'key' => 'rating', 'type' => 'NUMERIC']
            ],
            'orderby'       => ['price' => 'ASC', 'rating' => 'DESC']
        ],
        'visitor_rating_asc'    => ['order' => 'ASC', 'orderby' => 'meta_value_num', 'meta_key' => 'visitors_rating'],
        'visitor_rating_desc'   => ['order' => 'DESC', 'orderby' => 'meta_value_num', 'meta_key' => 'visitors_rating']
    ];

}

/**
 * Retrieves the correct sorting arguments
 *
 * @param   Array   $args The current query arguments
 * @param   String  $sort The current sorter preference
 * @return  Array   $args The sorting arguments
 */
function wfr_sorting_arguments( $args = ['post_type' => 'reviews'], $sort = 'date_asc' ) {

    $sorts = wfr_get_sorting_arguments();

    if( is_string($sort) && isset($sorts[$sort]) ) {

        // Merge meta queries, so sorting does not remove existing meta queries (such as price filters)
        if( isset($sorts[$sort]['meta_query']) && isset($args['meta_query']) && is_array($args['meta_query']) ) {
            $sorts[$sort]['meta_query'] = array_merge( $args['meta_query'], $sorts[$sort]['meta_query'] );
        }

        $args = wp_parse_args( $sorts[$sort], $args );
    }

    return $args;

}

/**
 * Retrieves the correct sorting arguments. Kept for backwards compatibility.
 *
 * @deprecated Use wfr_sorting_arguments
 */
if( ! function_exists('sorting_arguments') ) {
    function sorting_arguments( $args = ['post_type' => 'reviews'], $sort = 'date_asc' ) {
        return wfr_sorting_arguments( $args, $sort );
    }
}

/**
 * Returns the labels for the sorting options, used in filters, widgets and blocks
 *
 * @param boolean $date     Whether to include sorting by date
 * @param boolean $visitors Whether to include sorting by visitor ratings. Null determines this from the options.
 *
 * @return array The sorting options as key => label
 */
function wfr_get_sort_options( $date = true, $visitors = null ) {

    $sorts = [];

    if( $date ) {
        $sorts['date_desc'] = __('Date (New-Old)', 'wfr');
        $sorts['date_asc']  = __('Date (Old-New)', 'wfr');
    }

    $sorts = array_merge( $sorts, [
        'price_desc'    => __('Price (High-Low)', 'wfr'),
        'price_asc'     => __('Price (Low-High)', 'wfr'),
        'rating_desc'   => __('Rating (High-Low)', 'wfr'),
        'rating_asc'    => __('Rating (Low-High)', 'wfr'),
        'title_asc'     => __('Title (A-Z)', 'wfr'),
        'title_desc'    => __('Title (Z-A)', 'wfr'),
        'value_desc'    => __('Value (High-Low)', 'wfr'),
        'value_asc'     => __('Value (Low-High)', 'wfr')
    ] );

    if( $visitors === null ) {
        $options  = function_exists('wf_get_data') ? wf_get_data() : get_option('waterfall_options');
        $visitors = isset($options['rating_visitors']) && $options['rating_visitors'];
    }

    if( $visitors ) {
        $sorts['visitor_rating_desc']   = __('Visitors Rating (High-Low)', 'wfr');
        $sorts['visitor_rating_asc']    = __('Visitors Rating (Low-High)', 'wfr');
    }

    return $sorts;

}

/**
 * Returns the unique key for a rating criteria, property or attribute as saved in the options.
 * A custom key has preference over the key derived from the name.
 *
 * @param array  $item   The item from the options, with at least a name and optionally a key
 * @param string $suffix The suffix added to keys derived from the name, such as _property
 *
 * @return string The key, or an empty string if the item has no name or key
 */
function wfr_get_item_key( $item, $suffix = '' ) {

    if( ! is_array($item) ) {
        return '';
    }

    if( isset($item['key']) && $item['key'] ) {
        return sanitize_key($item['key']);
    }

    if( isset($item['name']) && $item['name'] ) {
        return sanitize_key($item['name']) . $suffix;
    }

    return '';

}

/**
 * Returns the configured rating criteria
 *
 * @return array The criteria as key => name
 */
function wfr_get_rating_criteria() {

    $options  = function_exists('wf_get_data') ? wf_get_data() : get_option('waterfall_options');
    $criteria = [];

    if( ! isset($options['rating_criteria']) || ! is_array($options['rating_criteria']) ) {
        return $criteria;
    }

    foreach( $options['rating_criteria'] as $item ) {

        if( ! isset($item['name']) || ! $item['name'] ) {
            continue;
        }

        $criteria[wfr_get_item_key($item)] = $item['name'];

    }

    return $criteria;

}

/**
 * Splits a comma separated value (or array) into a clean list of positive integers, such as post or term ids.
 *
 * @param mixed $value The value, either an array or a comma separated string
 * @param int   $limit The maximum number of items, 0 for no limit
 *
 * @return array The list of integers
 */
function wfr_parse_id_list( $value, $limit = 0 ) {

    if( is_string($value) || is_numeric($value) ) {
        $value = explode( ',', (string) $value );
    }

    if( ! is_array($value) ) {
        return [];
    }

    $ids = array_values( array_unique( array_filter( array_map( 'absint', array_filter( $value, 'is_scalar' ) ) ) ) );

    return $limit ? array_slice( $ids, 0, $limit ) : $ids;

}

/**
 * Splits a comma separated value (or array) into a clean list of keys, such as meta keys or group names.
 *
 * @param mixed $value The value, either an array or a comma separated string
 *
 * @return array The list of keys
 */
function wfr_parse_key_list( $value ) {

    if( is_string($value) ) {
        $value = explode( ',', $value );
    }

    if( ! is_array($value) ) {
        return [];
    }

    return array_values( array_unique( array_filter( array_map( 'sanitize_key', array_filter( $value, 'is_scalar' ) ) ) ) );

}

/**
 * Returns the default customizer (layout) values used by this plugin.
 *
 * The customizer stores the layout as a single theme mod (waterfall_layout). wp-custom-fields saves the configured defaults
 * of fields without a value when the customizer is saved, but until then, these values do not exist. On the front-end,
 * the customizer configurations are not loaded either. Hence, this is the single source for these defaults: they are used as
 * fallbacks in the views, as defaults in the customizer configurations (config/customizer.php) and are saved by Customizer_Defaults.
 *
 * The values match what reviews displayed before the defaults were saved, so saving the customizer does not change the appearance.
 * This includes settings defined by the Waterfall theme for the reviews post type ({post_type}_archive_content_* and
 * {post_type}_content_readable), for which the theme has other defaults.
 *
 * @param string $key Optional key to return a single default
 *
 * @return mixed The default values keyed by customizer setting, or the value for the given key (null if unknown)
 */
function wfr_get_layout_defaults( $key = '' ) {

    static $defaults = null;

    if( $defaults === null ) {
        $defaults = apply_filters( 'wfr_layout_defaults', [
            // Archive settings defined by the Waterfall theme for each post type
            'reviews_archive_content_style'             => 'grid',
            'reviews_archive_content_columns'           => 'third',
            'reviews_archive_content_gap'               => 'default',
            'reviews_archive_content_content'           => 'none',
            'reviews_archive_content_type'              => '',
            'reviews_archive_content_meta_author'       => '',
            'reviews_archive_content_meta_avatar'       => '',
            'reviews_archive_content_meta_date'         => '',
            'reviews_archive_content_button'            => '',
            'reviews_archive_content_button_icon'       => '',
            'reviews_archive_content_none'              => __('No reviews found.', 'wfr'),
            'reviews_archive_content_height'            => '',
            'reviews_archive_content_image'             => 'square-ld',
            'reviews_archive_content_image_float'       => 'none',
            'reviews_archive_content_image_enlarge'     => '',

            // Archive settings added by this plugin
            'reviews_archive_content_charts'            => '',
            'reviews_archive_content_compare'           => '',
            'reviews_archive_content_compare_category'  => '',
            'reviews_archive_content_compare_weighted'  => '',
            'reviews_archive_content_featured'          => 'standard',
            'reviews_archive_content_price'             => '',
            'reviews_archive_content_price_button'      => '',
            'reviews_archive_content_rating'            => '',
            'reviews_archive_content_summary'           => '',

            // Single settings defined by the Waterfall theme for each post type
            'reviews_content_readable'                  => true,

            // Single settings added by this plugin
            'reviews_header_media'                      => '',
            'reviews_header_rating'                     => '',
            'reviews_header_rating_criteria'            => '',
            'reviews_header_prices_disable'             => '',
            'reviews_prices_best'                       => '',
            'reviews_price_button'                      => __('View', 'wfr'),
            'reviews_content_summary_disable'           => '',
            'reviews_ad_title'                          => __('Advantages', 'wfr'),
            'reviews_dis_title'                         => __('Disadvantages', 'wfr'),
            'reviews_content_rating_disable'            => '',
            'reviews_content_prices'                    => '',
            'reviews_content_properties_before'         => '',
            'reviews_content_criteria'                  => '',
            'reviews_content_summary_after'             => '',
            'reviews_content_rating_after'              => '',
            'reviews_content_prices_after'              => '',
            'reviews_content_properties_after'          => '',
            'reviews_related_featured'                  => 'standard',
            'reviews_related_price'                     => true,
            'reviews_related_price_button'              => '',
            'reviews_related_rating'                    => true,
            'reviews_related_summary'                   => true,
            'reviews_similar'                           => true,
            'reviews_similar_title'                     => __('Similar', 'wfr'),
            'reviews_similar_number'                    => 3,
            'reviews_similar_style'                     => 'grid',
            'reviews_similar_grid'                      => 'third',
            'reviews_similar_height'                    => '',
            'reviews_similar_image'                     => 'square-ld',
            'reviews_similar_image_float'               => 'none',
            'reviews_similar_image_enlarge'             => true,
            'reviews_similar_button'                    => __('View', 'wfr'),
            'reviews_similar_featured'                  => 'standard',
            'reviews_similar_price'                     => true,
            'reviews_similar_price_button'              => '',
            'reviews_similar_rating'                    => true,
            'reviews_similar_summary'                   => true,
            'reviews_visitors_rating_add'               => '',
            'reviews_visitors_rating_component'         => '',
            'reviews_visitors_rating_title'             => __('Average Visitor Rating', 'wfr'),
            'reviews_visitors_rating_reply'             => ''
        ] );
    }

    if( $key ) {
        return array_key_exists($key, $defaults) ? $defaults[$key] : null;
    }

    return $defaults;

}

/**
 * Applies the layout defaults to the given layout values, for settings that have not been saved yet.
 * Saved values, including empty ones, are never overwritten.
 *
 * @param mixed $layout The saved layout values
 *
 * @return array The layout values including the defaults
 */
function wfr_parse_layout( $layout ) {
    return ( is_array($layout) ? $layout : [] ) + wfr_get_layout_defaults();
}
