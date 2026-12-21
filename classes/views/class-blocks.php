<?php
/**
 * Registers Gutenberg blocks for the Waterfall Reviews components.
 *
 * This follows the approach of WP Components: every component with a non-empty static $block property is registered as a dynamic
 * (server side rendered) block, named wfr/{component}. The attributes are derived from the get_atts() schema of the component.
 * The editor interface is the compiled assets/scripts/blocks/{component}/edit.tsx (assets/js/blocks/wfr-{component}-edit.min.js),
 * which registers the block on the client and renders a preview using ServerSideRender.
 */
namespace Waterfall_Reviews\Views;
use Waterfall_Reviews\Views\Components as Components;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Blocks {

    /**
     * The block category
     */
    const CATEGORY = 'waterfall-reviews';

    /**
     * The components that are registered as a block
     */
    const COMPONENTS = [
        'charts'    => 'Waterfall_Reviews\Views\Components\Charts',
        'filter'    => 'Waterfall_Reviews\Views\Components\Filter',
        'prices'    => 'Waterfall_Reviews\Views\Components\Prices',
        'rating'    => 'Waterfall_Reviews\Views\Components\Rating',
        'reviews'   => 'Waterfall_Reviews\Views\Components\Reviews',
        'summary'   => 'Waterfall_Reviews\Views\Components\Summary',
        'tables'    => 'Waterfall_Reviews\Views\Components\Tables'
    ];

    /**
     * Initialize the Blocks registration.
     */
    public function __construct() {

        if( ! function_exists('register_block_type') ) {
            return;
        }

        add_action( 'init', [$this, 'register_blocks'] );
        add_filter( 'block_categories_all', [$this, 'register_category'] );
        add_action( 'enqueue_block_assets', [$this, 'enqueue_preview_assets'] );

    }

    /**
     * Adds the category for our blocks
     *
     * @param array $categories The existing block categories
     * @return array The block categories
     */
    public function register_category( $categories ) {

        $categories = is_array($categories) ? $categories : [];

        if( ! in_array(self::CATEGORY, array_column($categories, 'slug'), true) ) {
            $categories[] = [
                'slug'  => self::CATEGORY,
                'title' => __('Waterfall Reviews', 'wfr'),
                'icon'  => null
            ];
        }

        return $categories;

    }

    /**
     * Registers the editor data, styles and all blocks
     */
    public function register_blocks() {

        // Shared data for the editor scripts, such as the available criteria and sorting options
        wp_register_script( 'wfr-blocks-data', false, [], WFR_VERSION, true );

        // The front-end styles of the components, so the previews in the editor resemble the front-end
        $style = 'assets/css/waterfall-reviews.min.css';

        if( file_exists(WFR_PATH . $style) ) {
            wp_register_style( 'wfr-block-editor', WFR_URI . $style, [], (string) filemtime(WFR_PATH . $style) );
        }

        add_action( 'enqueue_block_editor_assets', [$this, 'localize_editor_data'] );

        foreach( self::COMPONENTS as $name => $class ) {
            $this->register_block( $name, $class );
        }

    }

    /**
     * Registers a block for a component
     *
     * @param string $name  The name of the component
     * @param string $class The class of the component
     */
    private function register_block( $name, $class ) {

        if( ! class_exists($class) || empty($class::$block) ) {
            return;
        }

        $settings = $class::$block;
        $script   = 'assets/js/blocks/wfr-' . $name . '-edit.min.js';

        if( file_exists(WFR_PATH . $script) ) {
            wp_register_script(
                'wfr-' . $name . '-edit',
                WFR_URI . $script,
                ['wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-core-data', 'wp-data', 'wp-html-entities', 'wp-i18n', 'wp-server-side-render', 'wfr-blocks-data'],
                (string) filemtime(WFR_PATH . $script),
                true
            );
            wp_set_script_translations( 'wfr-' . $name . '-edit', 'wfr', WFR_PATH . 'languages' );
            $settings['editor_script'] = 'wfr-' . $name . '-edit';
        }

        if( wp_style_is('wfr-block-editor', 'registered') ) {
            $settings['editor_style'] = 'wfr-block-editor';
        }

        $settings['api_version']        = 3;
        $settings['category']           = self::CATEGORY;
        $settings['title']              = __( $settings['title'], 'wfr' );
        $settings['description']        = __( $settings['description'], 'wfr' );
        $settings['attributes']         = $class::get_block_attributes();
        $settings['supports']           = ['html' => false, 'align' => ['wide', 'full'], 'spacing' => ['margin' => true, 'padding' => true]];
        $settings['render_callback']    = function( $attributes ) use ( $name, $class ) {
            return $this->render_block( $name, $class, is_array($attributes) ? $attributes : [] );
        };

        register_block_type( 'wfr/' . $name, apply_filters('wfr_block_settings', $settings, $name) );

    }

    /**
     * Renders a block. Block attributes are untrusted input, as contributors can edit them, and are sanitized by the component.
     *
     * @param string $name          The name of the component
     * @param string $class         The class of the component
     * @param array  $attributes    The block attributes
     *
     * @return string The rendered block
     */
    private function render_block( $name, $class, $attributes ) {

        $output = $class::render_attributes( $attributes );

        if( ! trim($output) ) {
            return '';
        }

        return '<div ' . get_block_wrapper_attributes( ['class' => 'wfr-block wfr-block-' . $name] ) . '>' . $output . '</div>';

    }

    /**
     * Loads the scripts for the chart, table and filter previews within the (iframed) block editor.
     *
     * The enqueue_block_assets hook also fires on the front-end, where the components enqueue their scripts themselves.
     */
    public function enqueue_preview_assets() {

        if( ! is_admin() ) {
            return;
        }

        $screen = function_exists('get_current_screen') ? get_current_screen() : null;

        if( $screen && method_exists($screen, 'is_block_editor') && ! $screen->is_block_editor() ) {
            return;
        }

        foreach( ['wfr-chart', 'wfr-scripts'] as $handle ) {
            if( wp_script_is($handle, 'registered') ) {
                wp_enqueue_script( $handle );
            }
        }

    }

    /**
     * Adds the data used by the block editor interfaces, such as the options for select controls
     */
    public function localize_editor_data() {

        $charts     = new Components\Charts( [], false );
        $criteria   = wfr_get_rating_criteria();
        $options    = wf_get_data();
        $groups     = [];

        foreach( $charts->get_selector_groups() as $key => $group ) {
            $groups[] = ['value' => $key, 'label' => $group['label'], 'options' => self::to_options($group['options'])];
        }

        // The properties and criteria attributes that can be displayed in tables
        $properties = [];
        $attributes = [];

        if( isset($options['properties']) && is_array($options['properties']) ) {
            foreach( $options['properties'] as $property ) {
                if( isset($property['name']) && $property['name'] ) {
                    $properties[wfr_get_item_key($property, '_property')] = $property['name'];
                }
            }
        }

        foreach( $criteria as $key => $name ) {
            if( isset($options[$key . '_attributes']) && is_array($options[$key . '_attributes']) ) {
                foreach( $options[$key . '_attributes'] as $attribute ) {
                    if( isset($attribute['name']) && $attribute['name'] ) {
                        $attributes[wfr_get_item_key($attribute, '_' . $key . '_attribute')] = $name . ': ' . $attribute['name'];
                    }
                }
            }
        }

        $data = [
            'chartGroups'   => $groups,
            'columns'       => self::to_options( function_exists('wf_get_column_options') ? wf_get_column_options() : [] ),
            'criteria'      => self::to_options( $criteria ),
            'floats'        => self::to_options( function_exists('wf_get_float_options') ? wf_get_float_options() : [] ),
            'imageSizes'    => self::to_options( function_exists('wf_get_image_sizes') ? wf_get_image_sizes() : [] ),
            'properties'    => self::to_options( $properties ),
            'sorts'         => self::to_options( wfr_get_sort_options() ),
            'tableGroups'   => self::to_options( array_merge(['general' => __('General', 'wfr'), 'properties' => __('Properties', 'wfr')], $criteria) ),
            'attributes'    => self::to_options( $attributes ),
            'views'         => self::to_options( function_exists('wf_get_grid_options') ? wf_get_grid_options() : [] )
        ];

        wp_add_inline_script( 'wfr-blocks-data', 'window.wfrBlocks = ' . wfr_json( $data ) . ';', 'before' );

    }

    /**
     * Converts key => label arrays to the format used by select controls
     *
     * @param array $options The options as key => label
     * @return array The options as [['value' => key, 'label' => label]]
     */
    private static function to_options( $options ) {

        $formatted = [];

        foreach( (array) $options as $value => $label ) {
            $formatted[] = ['value' => (string) $value, 'label' => wp_strip_all_tags( (string) $label )];
        }

        return $formatted;

    }

}
