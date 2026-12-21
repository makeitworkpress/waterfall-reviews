<?php
/**
 * This class controls how the data of reviews is stored and exposed
 * While technically not really a controller, it is named as such
 *
 * - Registers the ratings, the best price and the price details of reviews, so these are available in the REST API.
 *   The ratings and the best price are calculated by Controllers\Score.
 */
namespace Waterfall_Reviews\Controllers;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Reviews extends \Waterfall_Reviews\Base {

    /**
     * Registers our hooks. Is automatically performed upon initialization, as we extend the Base class
     */
    protected function register() {
        $this->actions = [
            ['init', 'register_meta'],
        ];
    }

    /**
     * Registers the ratings and prices as post meta, so these are accessible over the REST API
     */
    public function register_meta() {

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

    }

}
