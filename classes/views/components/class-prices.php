<?php
/**
 * Displays our price(s) with possible buttons
 */
namespace Waterfall_Reviews\Views\Components;
use MakeitWorkPress\WP_Components as WP_Components;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Prices extends Component {

    /**
     * The block settings
     * @access public
     */
    public static $block = [
        'title'         => 'Review Prices',
        'description'   => 'Displays the prices of a review, with optional buttons to the suppliers.',
        'icon'          => 'money-alt',
        'keywords'      => ['price', 'prices', 'offer', 'affiliate', 'review']
    ];

    /**
     * The parts of the block that can be styled, see Component::get_parts()
     *
     * @return array The parts
     */
    public static function get_parts() {
        return [
            'prices'        => self::part( __('Prices', 'wfr'), '.wfr-price', self::PART_BOX ),
            'best'          => self::part( __('Best Price', 'wfr'), '.wfr-best-price', self::PART_BUTTON ),
            'names'         => self::part( __('Names', 'wfr'), '.wfr-price-name', self::PART_TEXT ),
            'values'        => self::part( __('Values', 'wfr'), '.wfr-price-value', self::PART_TEXT ),
            'numbers'       => self::part( __('Numbers', 'wfr'), '.wfr-price-number', self::PART_TEXT ),
            'currency'      => self::part( __('Currency', 'wfr'), '.wfr-price-currency', self::PART_TEXT ),
            'prefix-unit'   => self::part( __('Prefix and Unit', 'wfr'), '.wfr-price-prefix, .wfr-price-unit', self::PART_TEXT )
        ] + self::button_parts( 'button', __('Buttons', 'wfr'), '.wfr-price .atom-button' );
    }

    /**
     * The attributes for blocks and widgets
     *
     * @return array
     */
    public static function get_atts() {
        return [
            'id'            => ['type' => 'integer', 'default' => 0, 'min' => 0],     // The review, defaults to the current post
            'best'          => ['type' => 'boolean', 'default' => false],             // Shows the best price on top
            'button'        => ['type' => 'boolean', 'default' => true],              // Shows buttons to suppliers
            'button_label'  => ['type' => 'string', 'default' => ''],                 // Defaults to the customizer setting
            'names'         => ['type' => 'boolean', 'default' => true],              // Shows supplier names
            'single'        => ['type' => 'boolean', 'default' => false],             // Only shows the best price
            'schema'        => ['type' => 'boolean', 'default' => false]              // Deprecated: structured data is added as JSON-LD by Views\Schema
        ];
    }

    /**
     * Converts the attributes into parameters
     *
     * @param array $attributes The sanitized attributes
     * @return array
     */
    protected static function attributes_to_params( $attributes ) {

        if( $attributes['button_label'] === '' ) {
            unset($attributes['button_label']);
        }

        return $attributes;

    }

    /**
     * Set up our component for displaying prices
     */
    protected function initialize() {

        // Our default parameters
        $this->params   = wp_parse_args( $this->params, [
            'best'          => false,   // Examines the best price and set this on top
            'button'        => true,    // If we want to display a button to our suppliers
            'button_label'  => isset($this->layout['reviews_price_button']) ? $this->layout['reviews_price_button'] : '', // The default label for our button
            'currency'      => isset($this->options['review_currency']) ? $this->options['review_currency'] : '',
            'id'            => 0,       // The id of our post were we are retrieving the prices for
            'names'         => true,    // If we display supplier names
            'single'        => false,    // If we display only one price
            'schema'        => false    // Deprecated: structured data is added as JSON-LD by Views\Schema
        ] );

        // Define our post id
        if( ! $this->params['id'] ) {
            $this->params['id'] = $this->current_post_id();
        }

        $this->props        = ['prices' => [], 'schema' => false];
        $this->template     = 'prices';

    }

    /**
     * Queries and formats our data
     */
    protected function format() {

        if( ! $this->params['id'] ) {
            return;
        }

        $best           = false; // If we have a manual best price, this is set to the price.
        $currency       = get_post_meta( $this->params['id'], 'price_currency', true );
        $currency       = $currency ? $currency : $this->params['currency'];
        $prefix         = get_post_meta( $this->params['id'], 'price_prefix', true );
        $prices         = get_post_meta( $this->params['id'], 'prices', true );
        $unit           = get_post_meta( $this->params['id'], 'price_unit', true );

        // If we don't have prices, there is nothing to show
        if( ! $prices || ! is_array($prices) ) {
            return;
        }

        // Only prices with a value are displayed
        $prices = array_values( array_filter( $prices, function($price) {
            return is_array($price) && isset($price['price']) && $price['price'] !== '';
        } ) );

        if( ! $prices ) {
            return;
        }

        // Sort our prices
        if( $this->params['single'] ) {

            foreach( $prices as $price ) {

                // Puts the best price at the beginning of the array
                if( isset($price['best']) && $price['best'] ) {
                    $best = $price;
                }

            }

            // Sort our prices if we don't have a manual best price, else add it to the first place of the array
            if( ! $best ) {
                usort( $prices, function($a, $b) { return floatval($a['price']) <=> floatval($b['price']); } );
            } else {
                array_unshift( $prices, $best );
            }

            // We only display the best price
            $prices = [$prices[0]];

        }

        foreach( $prices as $key => $price ) {

            $this->props['prices'][$key] = [
                'button'    => '',
                'class'     => 'wfr-regular-price',
                'code'      => wfr_get_currency_code($currency), // The ISO 4217 code of the currency
                'currency'  => $currency,
                'name'      => $this->params['names'] && isset($price['name']) && $price['name'] ? $price['name'] : '',
                'prefix'    => $prefix,
                'schema'    => false, // Deprecated, kept for custom templates
                'unit'      => $unit,
                'value'     => $price['price']
            ];

            if( $this->params['button'] && isset($price['url']) && $price['url'] ) {
                $this->props['prices'][$key]['button'] = WP_Components\Build::atom(
                    'button',
                    [
                        'attributes'    => [
                            'class'     => 'wfr-price-button',
                            'href'      => esc_url($price['url']),
                            'rel'       => 'nofollow sponsored noopener',
                            'target'    => '_blank'
                        ],
                        'background'    => 'default',
                        'label'         => isset($price['button']) && $price['button'] ? $price['button'] : $this->params['button_label'], // Sanitized by the button atom
                        'size'          => 'small'
                    ],
                    false
                );
            }

        }

        // Shows our best price as a seperate price on top
        if( $this->params['best'] ) {

            $best_price = get_post_meta( $this->params['id'], 'price', true );

            if( $best_price !== '' && $best_price !== false ) {
                array_unshift( $this->props['prices'], [
                    'button'   => '',
                    'class'    => 'wfr-best-price',
                    'code'     => wfr_get_currency_code($currency),
                    'currency' => $currency,
                    'name'     => '',
                    'prefix'   => $prefix,
                    'schema'   => false, // Deprecated, kept for custom templates
                    'unit'     => $unit,
                    'value'    => $best_price
                ] );
            }

        }

    }

}
