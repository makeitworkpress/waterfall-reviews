<?php
/**
 * Keeps the customizer defaults for reviews consistent with the front-end.
 *
 * Since wp-custom-fields saves the configured defaults of unsaved fields when the customizer is saved, the defaults of fields that
 * are defined by the Waterfall theme for the reviews post type (such as reviews_archive_content_image) would be stored with the
 * defaults of the theme. These differ from the defaults this plugin uses (see wfr_get_layout_defaults()), so saving the customizer
 * would change the appearance of reviews. This class shows the defaults of this plugin in the customizer and saves them before
 * wp-custom-fields saves its defaults. Saved values are never overwritten.
 */
namespace Waterfall_Reviews\Controllers;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Customizer {

    /**
     * The id of the theme mod holding the layout settings
     */
    const LAYOUT = 'waterfall_layout';

    public function __construct() {
        add_action( 'customize_register', [$this, 'setting_defaults'], 999 ); // After wp-custom-fields has added the settings
        add_action( 'customize_save_after', [$this, 'save_defaults'], 9 );    // Before wp-custom-fields saves its defaults (priority 10)
    }

    /**
     * Displays our defaults for unsaved settings in the customizer
     *
     * @param \WP_Customize_Manager $wp_customize The customizer manager
     */
    public function setting_defaults( $wp_customize ) {

        foreach( wfr_get_layout_defaults() as $key => $value ) {

            $setting = $wp_customize->get_setting( self::LAYOUT . '[' . $key . ']' );

            if( $setting ) {
                $setting->default = $value;
            }

        }

    }

    /**
     * Saves our defaults for the settings that have not been saved yet
     */
    public function save_defaults() {

        if( ! current_user_can('customize') || ! apply_filters( 'wp_custom_fields_save_defaults', true, ['id' => self::LAYOUT], 'customizer' ) ) {
            return;
        }

        $current = get_theme_mod( self::LAYOUT, null );

        if( $current !== null && ! is_array($current) ) {
            return;
        }

        $values = wfr_parse_layout( $current );

        if( $values !== $current ) {
            set_theme_mod( self::LAYOUT, $values );
        }

    }

}
