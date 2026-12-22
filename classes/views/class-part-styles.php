<?php
/**
 * Styles for the parts of blocks, such as the title, text, price or button of the items in a list.
 *
 * The parts of a block are defined by Component::get_parts(). Each part has a css selector within the block and the styles it supports:
 * - color: the text color
 * - background: a background color or gradient
 * - typography: font family, size, weight and style, line height, letter spacing, letter case, decoration and alignment
 * - border: border color and radius
 * - spacing: padding and margin
 *
 * A part can map a style to a css custom property with 'variables', such as for the calendar, which uses the custom properties of
 * FullCalendar, or the chart, which reads them in javascript. These properties are set on the block itself. With 'properties',
 * a style is set as another css property, such as the color of a range slider as accent-color.
 *
 * The styles are stored in the styles attribute of a block as part => [style => value]. They are output as css rules for a class
 * that is unique for these styles, which are printed in the head (block themes) or footer. Previews in the block editor get the css inline.
 */
namespace Waterfall_Reviews\Views;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Part_Styles {

    /**
     * The prefix of classes and custom properties
     */
    const PREFIX = 'wfr';

    /**
     * The styles, as style => css property
     */
    const PROPERTIES = [
        'color'             => 'color',
        'background'        => 'background',
        'fontFamily'        => 'font-family',
        'fontSize'          => 'font-size',
        'fontStyle'         => 'font-style',
        'fontWeight'        => 'font-weight',
        'lineHeight'        => 'line-height',
        'letterSpacing'     => 'letter-spacing',
        'textTransform'     => 'text-transform',
        'textDecoration'    => 'text-decoration',
        'textAlign'         => 'text-align',
        'borderColor'       => 'border-color',
        'borderRadius'      => 'border-radius',
        'padding'           => 'padding',
        'margin'            => 'margin'
    ];

    /**
     * The styles of each group of supports
     */
    const SUPPORTS = [
        'color'         => ['color'],
        'background'    => ['background'],
        'typography'    => ['fontFamily', 'fontSize', 'fontStyle', 'fontWeight', 'lineHeight', 'letterSpacing', 'textTransform', 'textDecoration', 'textAlign'],
        'border'        => ['borderColor', 'borderRadius'],
        'spacing'       => ['padding', 'margin']
    ];

    /**
     * Returns the class and css for the styles of the parts of a block
     *
     * @param array $parts  The parts of the block, see Component::get_parts()
     * @param mixed $styles The styles of the block, as part => [style => value]
     *
     * @return array The class (with a leading space, or empty) and the css
     */
    public static function get( array $parts, $styles ) {
        $result = ['class' => '', 'css' => ''];

        if( ! $parts || ! is_array($styles) || ! $styles ) {
            return $result;
        }

        $rules = [];

        foreach( $parts as $key => $part ) {
            if( empty($styles[$key]) || ! is_array($styles[$key]) ) {
                continue;
            }

            $declarations   = [];
            $variables      = [];
            $allowed        = [];

            foreach( isset($part['supports']) ? (array) $part['supports'] : [] as $support ) {
                $allowed = array_merge( $allowed, isset(self::SUPPORTS[$support]) ? self::SUPPORTS[$support] : [] );
            }

            foreach( $styles[$key] as $style => $value ) {
                if( ! in_array($style, $allowed, true) || ! isset(self::PROPERTIES[$style]) ) {
                    continue;
                }

                $value = self::sanitize( self::PROPERTIES[$style], $value );

                if( $value === '' ) {
                    continue;
                }

                // Styles that are mapped to a custom property, which is set on the block itself, or to another css property
                if( isset($part['variables'][$style]) ) {
                    // Custom properties of other scripts, such as FullCalendar, are colors and can't be gradients
                    if( stripos($value, 'gradient(') !== false ) {
                        continue;
                    }

                    $variables[$part['variables'][$style]] = $value;
                } else {
                    $declarations[isset($part['properties'][$style]) ? $part['properties'][$style] : self::PROPERTIES[$style]] = $value;
                }
            }

            if( $declarations && isset($part['selector']) ) {
                $rules[] = ['selector' => (string) $part['selector'], 'declarations' => $declarations];
            }

            if( $variables ) {
                $rules[] = ['selector' => '', 'declarations' => $variables];
            }
        }

        if( ! $rules ) {
            return $result;
        }

        // The class is unique for the styles, and is doubled in selectors so the styles of parts take precedence over the default styles
        $class  = self::PREFIX . '-parts-' . substr( md5( (string) wp_json_encode($styles) ), 0, 10 );
        $scope  = '.' . $class . '.' . $class;

        foreach( $rules as $index => $rule ) {
            $selectors = array_filter( array_map( 'trim', explode( ',', $rule['selector'] ) ) );
            $rules[$index]['selector'] = $selectors ? implode( ',', array_map( function( $selector ) use ( $scope ) { return $scope . ' ' . $selector; }, $selectors ) ) : $scope;
        }

        $result['class']    = ' ' . $class;
        $result['css']      = self::to_css( $rules );

        return $result;
    }

    /**
     * Converts css rules into css. Values are validated by sanitize() and selectors are defined by the components.
     * The style engine of WordPress is not used, as it removes some valid colors, such as rgb().
     *
     * @param array $rules The rules, with a selector and declarations
     *
     * @return string The css
     */
    private static function to_css( array $rules ) {
        $css = '';

        foreach( $rules as $rule ) {
            $declarations = '';

            foreach( $rule['declarations'] as $property => $value ) {
                $declarations .= $property . ':' . $value . ';';
            }

            $css .= $rule['selector'] . '{' . $declarations . '}';
        }

        return $css;
    }

    /**
     * Adds the css of a block to the styles of the page, or returns it as style element for previews in the block editor
     *
     * @param string $css The css, as returned by get()
     *
     * @return string The style element for previews in the block editor, or an empty string
     */
    public static function output( $css ) {
        if( ! $css ) {
            return '';
        }

        // Block previews are rendered through the REST API, without the styles of the page
        if( ( defined('REST_REQUEST') && REST_REQUEST ) || wp_doing_ajax() ) {
            return '<style>' . wp_strip_all_tags( $css ) . '</style>';
        }

        // Each set of styles is added once, as blocks with the same styles share their class
        if( ! in_array( $css, self::$styles, true ) ) {
            self::$styles[] = $css;
        }

        if( ! self::$hooked ) {
            self::$hooked = true;

            // Block themes render blocks before the head, other themes in the body, after which the styles are printed in the footer
            add_action( 'wp_enqueue_scripts', [__CLASS__, 'print_styles'], 20 );
            add_action( 'wp_footer', [__CLASS__, 'print_styles'], 20 );
        }

        return '';
    }

    /**
     * The css of the blocks on the page that has not been printed yet
     *
     * @var array
     */
    private static $styles = [];

    /**
     * Whether printing the styles is hooked
     *
     * @var bool
     */
    private static $hooked = false;

    /**
     * Prints the styles of the blocks: enqueued in the head, or printed directly in the footer
     */
    public static function print_styles() {
        if( ! self::$styles ) {
            return;
        }

        $handle = self::PREFIX . '-part-styles-' . ( did_action('wp_head') ? 'footer' : 'head' );

        wp_register_style( $handle, false, [], null );
        wp_add_inline_style( $handle, wp_strip_all_tags( implode( '', self::$styles ) ) );

        if( did_action('wp_head') ) {
            wp_print_styles( $handle );
        } else {
            wp_enqueue_style( $handle );
        }

        self::$styles = [];
    }

    /**
     * Sanitizes the value of a style, which comes from the block editor, such as a color, gradient, font size or preset variable
     *
     * @param string $property  The css property
     * @param mixed  $value     The value
     *
     * @return string The value, or an empty string if it is not valid
     */
    private static function sanitize( $property, $value ) {
        if( ! is_scalar($value) ) {
            return '';
        }

        $value = trim( (string) $value );

        if( $value === '' || strlen($value) > 300 || preg_match( '/[;{}<>\\\\]|url\s*\(|expression\s*\(|@import|\/\*/i', $value ) ) {
            return '';
        }

        // Colors and gradients have a strict format, as safecss_filter_attr() does not accept all color functions, such as rgb()
        if( in_array( $property, ['color', 'background', 'border-color'], true ) ) {
            $color      = '#[0-9a-f]{3,8}|[a-z]+|var\(--[a-z0-9-]+\)|(?:rgba?|hsla?)\([0-9a-z.,%\s\/+-]+\)';
            $gradient   = '(?:repeating-)?(?:linear|radial|conic)-gradient\([0-9a-z#.,%()\s\/+-]+\)';
            $pattern    = $property === 'background' ? '/^(?:' . $color . '|' . $gradient . ')$/i' : '/^(?:' . $color . ')$/i';

            return preg_match( $pattern, $value ) ? $value : '';
        }

        return safecss_filter_attr( $property . ':' . $value ) === '' ? '' : $value;
    }

}
