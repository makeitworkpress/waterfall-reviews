<?php
/**
 * Boots our plugin and makes it's internal data accessible
 */
namespace Waterfall_Reviews;
use Waterfall as Waterfall;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Plugin {

    /**
     * Determines whether a class has already been instanciated.
     * @access private
     */
    private static $instance = null;

    /**
     * The parent theme instance
     * @access private
     */
    private $parent = null;

    /**
     * The updater instance
     * @access public
     */
    public $updater = null;

    /**
     * Initial constructor
     */
    private function __construct() {}

    /**
     * Retrieve and return the single instance
     */
    public static function instance() {

        if ( ! isset( self::$instance ) ) {
            self::$instance = new self();
            self::$instance->launch();
        }

        return self::$instance;

    }

    /**
     * Returns the instance of the parent theme, if the Waterfall theme is loaded
     *
     * @return Waterfall|null
     */
    public function get_parent() {
        return $this->parent;
    }

    /**
     * Launches our plugin by loading and applying the configurations
     */
    private function launch() {

        // Load the translations, before anything else
        load_plugin_textdomain( 'wfr', false, apply_filters('wfr_language_path', dirname( plugin_basename(WFR_PATH . 'waterfall-reviews.php') ) . '/languages') );

        // Load utility functions
        require_once( WFR_PATH . 'functions/utilities.php' );

        // Hook configurations, just before the main theme does
        add_action( 'after_setup_theme', [$this, 'setup'], 5 );

        /**
         * Adds our updater, which should also work if the theme is not active (yet)
         */
        if( class_exists('MakeitWorkPress\WP_Updater\Boot') ) {
            $this->updater = \MakeitWorkPress\WP_Updater\Boot::instance();
            $this->updater->add( ['type' => 'plugin', 'source' => 'https://github.com/makeitworkpress/waterfall-reviews'] );
        }

    }

    /**
     * Checks if the Waterfall theme (or a child theme of it) is loaded. This is only reliable from after_setup_theme,
     * because themes are loaded after plugins. The class is not available when:
     * - another theme is active or previewed in the customizer
     * - WordPress is installing or upgrading (wp_installing()), in which case WordPress loads network activated plugins, but no themes
     * - the theme is paused by recovery mode
     *
     * @return bool
     */
    public static function theme_is_loaded() {
        return class_exists( 'Waterfall', false ) && method_exists( 'Waterfall', 'instance' ) && function_exists( 'wf_get_data' );
    }

    /**
     * Adds an admin notice if the Waterfall theme is not available
     */
    private function theme_notice() {

        // No notices while WordPress is installing or upgrading, because themes are never loaded then
        if( wp_installing() || ! is_admin() ) {
            return;
        }

        add_action( 'admin_notices', function() {

            if( ! current_user_can('activate_plugins') ) {
                return;
            }

            echo '<div class="notice notice-error"><p>' . esc_html__('The Waterfall theme is not present or activated. The Waterfall Reviews plugin requires the Waterfall theme to function.', 'wfr') . '</p></div>';

        } );

    }

    /**
     * Loads our configurations
     */
    public function setup() {

        // The parent theme should be loaded. If not, our plugin stays dormant instead of causing a fatal error.
        if( ! self::theme_is_loaded() ) {
            $this->theme_notice();
            return;
        }

        // Loads our parent instance
        $this->parent = Waterfall::instance();

        // The configurations of the parent should be available
        if( ! isset($this->parent->config) || ! is_object($this->parent->config) || ! method_exists($this->parent->config, 'add') ) {
            $this->theme_notice();
            return;
        }

        // Remove the attachment rules, killing our review category archives
        add_filter( 'rewrite_rules_array', function( $rules ) {
            unset($rules['reviews/[^/]+/([^/]+)/?$']);
            return $rules;
        } );

        // Registers the scripts that are only loaded when they are needed, and localizes them when they are printed
        add_action( 'init', [$this, 'register_assets'] );
        add_action( 'admin_enqueue_scripts', [$this, 'enqueue_admin_assets'] );
        add_filter( 'print_scripts_array', [$this, 'localize_scripts'] );

        /**
         * Launch the various modules of our plugin
         */
        $modules = [
            'Waterfall_Reviews\Controllers\Ajax',
            'Waterfall_Reviews\Controllers\Customizer',
            'Waterfall_Reviews\Controllers\Reviews',
            'Waterfall_Reviews\Controllers\Score',
            'Waterfall_Reviews\Views\Blocks',
            'Waterfall_Reviews\Views\Schema',
            'Waterfall_Reviews\Views\Shortcodes',
            'Waterfall_Reviews\Views\Templates',
            'Waterfall_Reviews\Views\Archive_Reviews',
            'Waterfall_Reviews\Views\Single_Reviews'
        ];

        // Block themes, such as Waterfall with its block theme enabled, use the site editor instead of the customizer
        if( wp_is_block_theme() ) {
            $modules = array_diff( $modules, ['Waterfall_Reviews\Controllers\Customizer'] );
        }

        foreach( $modules as $module ) {

            if( class_exists($module) ) {
                new $module();
            }

        }

        /**
         * Configurations (hook onto the parent theme)
         */

        // Load our general configurations, which populate $configurations
        $configurations = [];

        require( WFR_PATH . 'config/general.php' );

        // Some configurations only load in certain contexts
        if( is_admin() ) {
            require( WFR_PATH . 'config/meta.php' );
            require( WFR_PATH . 'config/options.php' );

            $configurations['options']['review_meta']   = $review_meta;
            $configurations['options']['options']       = $options;
        }

        // Add customizer settings, which are not used by block themes
        if( is_customize_preview() && ! wp_is_block_theme() ) {
            require( WFR_PATH . 'config/customizer.php' );

            foreach( ['colors_panel' => $colors_panel, 'layout_panel' => $layout_panel, 'typography_panel' => $typography_panel] as $panel => $settings ) {
                if( $settings ) {
                    $configurations['options'][$panel] = $settings;
                }
            }
        }

        $configurations = apply_filters( 'waterfall_reviews_configurations', $configurations );

        // Only a set of predefined configurations can be added
        foreach( (array) $configurations as $name => $values ) {

            if( ! in_array($name, ['register', 'options', 'enqueue', 'elementor'], true) || ! is_array($values) ) {
                continue;
            }

            $this->parent->config->add( $name, $values );

        }

    }

    /**
     * Registers our scripts. They are enqueued by the components, Elementor widgets and views that use them, such as charts,
     * tables, filters and the rating fields of the comment form, instead of on every page. Registered on init, so they are
     * available on the front-end, in the admin and within the block editor. The styles of all components are loaded on the
     * front-end, see config/general.php.
     */
    public function register_assets() {

        $assets = [
            'wfr-chart'     => ['script', 'assets/js/vendor/chart.min.js', []],
            'wfr-scripts'   => ['script', 'assets/js/waterfall-reviews.min.js', []],
            'wfr-admin'     => ['script', 'assets/js/wfr-admin.min.js', []]
        ];

        foreach( $assets as $handle => $asset ) {

            list( $type, $src, $deps ) = $asset;

            // The version changes when the file changes, so browsers do not use outdated cached versions
            $version = file_exists(WFR_PATH . $src) ? (string) filemtime(WFR_PATH . $src) : WFR_VERSION;

            if( $type === 'script' ) {
                wp_register_script( $handle, WFR_URI . $src, $deps, $version, true );
            } else {
                wp_register_style( $handle, WFR_URI . $src, $deps, $version );
            }

        }

    }

    /**
     * Adds the wfr object to our front-end script, just before it is printed. Hence, the nonce of our AJAX actions is only
     * created on pages that load the script, instead of on every request.
     *
     * @param array $handles The handles of the scripts that are about to be printed
     * @return array The handles
     */
    public function localize_scripts( $handles ) {

        if( ! is_array($handles) || ! in_array('wfr-scripts', $handles, true) || wp_scripts()->get_data('wfr-scripts', 'data') ) {
            return $handles;
        }

        wp_localize_script( 'wfr-scripts', 'wfr', [
            'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
            'debug'     => defined('WP_DEBUG') && WP_DEBUG,
            'nonce'     => wp_create_nonce( 'we-love-good-reviews' )
        ] );

        return $handles;

    }

    /**
     * Loads the admin script on the screens that use it: the theme options, where it fills in the keys of criteria, properties
     * and attributes, and the edit screen of reviews, where it keeps the plans in sync and shows the calculated rating.
     *
     * @param string $hook The hook of the current admin screen
     */
    public function enqueue_admin_assets( $hook ) {

        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        $review = $screen && $screen->base === 'post' && $screen->post_type === 'reviews';

        // The page of the theme options, such as settings_page_waterfall_options, depends on where the theme adds it
        $options = is_string($hook) && substr($hook, -strlen('_page_waterfall_options')) === '_page_waterfall_options';

        if( $review || $options ) {
            wp_enqueue_script( 'wfr-admin' );
        }

    }

}
