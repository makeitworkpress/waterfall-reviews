<?php
/*
Plugin Name:  Waterfall Reviews
Plugin URI:   https://www.makeitwork.press/wordpress-plugins/waterfall-reviews/
Description:  Adds reviews with ratings, prices, filters, charts and comparison tables to the Waterfall theme. Supports Elementor and ElasticPress.
Version:      0.3.1
Author:       Make it WorkPress
Author URI:   https://makeitwork.press/
License:      GPL3
License URI:  https://www.gnu.org/licenses/gpl-3.0.html
Text Domain:  wfr
Domain Path:  /languages
Requires PHP: 8.1
*/

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

/**
 * Registers the autoloading for plugin classes
 */
spl_autoload_register( function($class_name) {

    // Only handle our own classes and the bundled composer packages, so we never shadow classes of other plugins or the theme
    if( strpos($class_name, 'Waterfall_Reviews\\') !== 0 && strpos($class_name, 'MakeitWorkPress\\') !== 0 ) {
        return;
    }

    $called_class       = str_replace( '\\', '/', str_replace( '_', '-', $class_name ) );

    $class_names        = explode( '/', preg_replace( '/^Waterfall-Reviews\//', '', $called_class ) );
    $final_class        = array_pop($class_names);
    $class_rel_path     = $class_names ? implode('/', $class_names) . '/class-' . $final_class : 'class-' . $final_class;
    $class_file         = __DIR__ .  '/classes/' . strtolower( $class_rel_path ) . '.php';

    if( strpos($class_name, 'Waterfall_Reviews\\') === 0 ) {

        if( file_exists($class_file) ) {
            require_once( $class_file );
        }

        return;

    }

    // Require Vendor (composer) classes
    if( ! isset($class_names[0]) || $class_names[0] !== 'MakeitWorkPress' || ! isset($class_names[1]) ) {
        return;
    }

    array_splice($class_names, 2, 0, 'src');
    $class_names[0] = strtolower($class_names[0]);
    $class_names[1] = strtolower($class_names[1]);

    $vendor_class_file = __DIR__ . '/vendor/' . implode('/', $class_names) . '/' . $final_class . '.php';

    if( file_exists($vendor_class_file) ) {
        require_once( $vendor_class_file );
    }

} );

/**
 * Defines our constants.
 *
 * The version is read straight from the plugin header above, so it only has to be maintained
 * in one place. get_file_data() lives in wp-includes/functions.php, which is loaded long before
 * plugins are, so it is safe to call this early.
 */
defined( 'WFR_PATH' ) or define( 'WFR_PATH', plugin_dir_path( __FILE__ ) );
defined( 'WFR_URI' ) or define( 'WFR_URI', plugin_dir_url( __FILE__ ) );

if( ! defined('WFR_VERSION') ) {
    define( 'WFR_VERSION', ( function() {
        $header = get_file_data( __FILE__, ['version' => 'Version'] );
        return $header['version'] ? $header['version'] : '0.0.0';
    } )() );
}

/**
 * Loads the deprecated classes and functions, kept for backwards compatibility
 */
require_once( WFR_PATH . 'functions/deprecated.php' );

/**
 * Boots our plugin
 *
 * Whether the Waterfall theme is available can only be determined reliably once the theme has been loaded,
 * so this is checked within the plugin on after_setup_theme. Checking it when this file is included goes wrong when:
 * - the plugin is network activated and WordPress is installing or upgrading a site (wp-admin/upgrade.php, also requested
 *   for each site by Network Admin > Upgrade Network). Network activated plugins are loaded then, but themes are not.
 * - another theme is previewed in the customizer, or the Waterfall theme is paused in recovery mode.
 */
add_action( 'plugins_loaded', function() {
    Waterfall_Reviews\Plugin::instance();
} );
