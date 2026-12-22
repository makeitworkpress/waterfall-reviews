<?php
/**
 * Deprecated classes and functions of Waterfall Reviews, kept for backwards compatibility
 */
defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

/**
 * Classes that have been moved or renamed, as old name => new name.
 * The old names remain available as aliases, so extensions that use or extend them keep working.
 */
foreach( [
    'Waterfall_Reviews\Ajax'                => 'Waterfall_Reviews\Controllers\Ajax',
    'Waterfall_Reviews\Customizer_Defaults' => 'Waterfall_Reviews\Controllers\Customizer',
    'Waterfall_Reviews\Score'               => 'Waterfall_Reviews\Controllers\Score'
] as $wfr_deprecated_class => $wfr_class ) {
    if( ! class_exists($wfr_deprecated_class, false) ) {
        class_alias( $wfr_class, $wfr_deprecated_class );
    }
}

unset( $wfr_deprecated_class, $wfr_class );

/**
 * Retrieves the correct sorting arguments
 *
 * @deprecated Use wfr_sorting_arguments()
 */
if( ! function_exists('sorting_arguments') ) {
    function sorting_arguments( $args = ['post_type' => 'reviews'], $sort = 'date_asc' ) {
        return wfr_sorting_arguments( $args, $sort );
    }
}
