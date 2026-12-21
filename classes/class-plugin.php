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
     * Modifies to rewrite rules
     */
    private function modify_rewrites() {

        // Remove the attachment review rules, killing our category archives
        add_filter( 'rewrite_rules_array', function($rules) {
            unset($rules['reviews/[^/]+/([^/]+)/?$']);
            return $rules;
        } );

    }

    /**
     * Registers the rating meta field, so it is accessible over the REST API
     */
    private function register_rest_meta() {

        add_action( 'init', function() {

            $auth = function( $allowed, $meta_key, $post_id ) {
                return current_user_can( 'edit_post', $post_id );
            };

            // Ratings are stored with one decimal, as in Score
            $rating = function( $value ) {
                return is_numeric($value) ? round( max(0, floatval($value)), 1 ) : 0;
            };

            $numbers = [
                'rating'            => [__('The overall rating of the review.', 'wfr'), $rating],
                'visitors_rating'   => [__('The average rating given by visitors.', 'wfr'), $rating],
                'price'             => [
                    __('The best or lowest price of the review, calculated from the prices.', 'wfr'),
                    function( $value ) {
                        return is_numeric($value) ? round( max(0, floatval($value)), 2 ) : '';
                    }
                ]
            ];

            // The ratings for each criteria, both from the editor and from visitors
            foreach( wfr_get_rating_criteria() as $key => $name ) {
                /* translators: %s: name of the rating criteria */
                $numbers[$key . '_rating']              = [sprintf( __('The rating for %s.', 'wfr'), $name ), $rating];
                /* translators: %s: name of the rating criteria */
                $numbers['visitors_rating_' . $key]     = [sprintf( __('The average visitor rating for %s.', 'wfr'), $name ), $rating];
            }

            foreach( $numbers as $meta_key => $settings ) {
                register_post_meta( 'reviews', $meta_key, [
                    'auth_callback'     => $auth,
                    'description'       => $settings[0],
                    'sanitize_callback' => $settings[1],
                    'show_in_rest'      => true,
                    'single'            => true,
                    'type'              => 'number'
                ] );
            }

            // Strings that explain the price
            $strings = [
                'price_prefix'      => __('The text shown before the price, such as "From".', 'wfr'),
                'price_currency'    => __('The currency of the price.', 'wfr'),
                'price_unit'        => __('The unit of the price, such as "per month".', 'wfr')
            ];

            foreach( $strings as $meta_key => $description ) {
                register_post_meta( 'reviews', $meta_key, [
                    'auth_callback'     => $auth,
                    'description'       => $description,
                    'sanitize_callback' => 'sanitize_text_field',
                    'show_in_rest'      => true,
                    'single'            => true,
                    'type'              => 'string'
                ] );
            }

        } );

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

        // Some additional hooks
        $this->modify_rewrites();
        $this->register_rest_meta();

        // Launch the various modules of our plugin
        $modules = [
            'Waterfall_Reviews\Ajax',
            'Waterfall_Reviews\Customizer_Defaults',
            'Waterfall_Reviews\Score',
            'Waterfall_Reviews\Views\Blocks',
            'Waterfall_Reviews\Views\Shortcodes',
            'Waterfall_Reviews\Views\Archive_Reviews',
            'Waterfall_Reviews\Views\Single_Reviews'
        ];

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

        // Add customizer settings
        if( is_customize_preview() ) {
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

}
