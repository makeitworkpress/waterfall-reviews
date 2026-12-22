<?php
/**
 * Adds the reviewed item, with the review, its ratings and prices, as schema.org JSON-LD to single reviews, so search
 * engines can show review snippets, pros and cons and prices in their results.
 *
 * The reviewed item has the type that is chosen under Rating Scheme in the theme options. The Article and BlogPosting
 * schemes describe the page itself, which is done by the structured data of the theme, so the item is a CreativeWork for these.
 * Within the JSON-LD graph of the theme (see WP Components Schema), the item is added as the main entity of the webpage.
 * The review of the editor contains the rating and the advantages and disadvantages (positiveNotes and negativeNotes),
 * the visitor ratings are added as an AggregateRating and the prices as offers.
 *
 * Disabled when structured data is disabled for reviews in the theme options (scheme_post_types_disable), and can be
 * changed or disabled with the wfr_review_schema filter, for example if an SEO plugin already adds review markup.
 */
namespace Waterfall_Reviews\Views;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Schema extends \Waterfall_Reviews\Base {

    /**
     * The schemes that are the type of the reviewed item
     */
    const ITEM_TYPES = ['Book', 'CreativeWork', 'Game', 'Movie', 'Product'];

    /**
     * Registers our hooks
     */
    protected function register() {
        $this->actions = [
            ['wp_footer', 'output', 6] // After the theme adds the webpage (priority 5), before the graph is printed (priority 20)
        ];
    }

    /**
     * Outputs the markup on single reviews
     */
    public function output() {

        if( ! is_singular('reviews') || post_password_required() ) {
            return;
        }

        $disabled = isset($this->options['scheme_post_types_disable']) && is_array($this->options['scheme_post_types_disable']) ? $this->options['scheme_post_types_disable'] : [];

        if( in_array('reviews', $disabled, true) ) {
            return;
        }

        $schema = apply_filters( 'wfr_review_schema', self::get_schema( get_queried_object_id() ), get_queried_object_id() );

        if( ! $schema ) {
            return;
        }

        // The item is the main entity of the webpage in the JSON-LD graph of the theme
        if( class_exists('MakeitWorkPress\WP_Components\Schema') && \MakeitWorkPress\WP_Components\Schema::is_enabled() ) {
            unset( $schema['@context'] );
            $item = \MakeitWorkPress\WP_Components\Schema::add( $schema );

            if( $item ) {
                \MakeitWorkPress\WP_Components\Schema::add( [
                    '@id'           => \MakeitWorkPress\WP_Components\Schema::current_url() . '#webpage',
                    '@type'         => 'WebPage',
                    'mainEntity'    => \MakeitWorkPress\WP_Components\Schema::reference( $item )
                ] );
            }

            return;
        }

        // Encodes floats with their shortest representation, such as 4.2 instead of 4.2000000000000002
        $precision = ini_get( 'serialize_precision' );
        @ini_set( 'serialize_precision', '-1' );

        echo '<script type="application/ld+json">' . wfr_json( $schema ) . '</script>' . "\n";

        @ini_set( 'serialize_precision', $precision );

    }

    /**
     * Returns the schema of the item reviewed in a review
     *
     * @param int $id The ID of the review
     * @return array The schema, or an empty array if the post is not a review
     */
    public static function get_schema( $id ) {

        $post = get_post( $id );

        if( ! $post || $post->post_type !== 'reviews' ) {
            return [];
        }

        $id         = $post->ID;
        $scheme     = (string) wf_get_data( 'options', 'review_scheme' );
        $url        = get_permalink( $id );
        $item       = trim( (string) get_post_meta($id, 'reviewed_item', true) );
        $title      = self::text( get_the_title($id) );

        $schema = [
            '@context'      => 'https://schema.org',
            '@type'         => in_array($scheme, self::ITEM_TYPES, true) ? $scheme : 'CreativeWork',
            '@id'           => $url . '#item',
            'name'          => $item ? self::text($item) : $title,
            'image'         => self::get_images( $id ),
            'description'   => self::get_description( $id ),
            'review'        => self::get_review( $post, $title, $url ),
            'offers'        => self::get_offers( $id, $url )
        ];

        // The ratings of visitors
        $visitors   = get_post_meta( $id, 'visitors_rating', true );
        $count      = wf_get_data( 'options', 'rating_visitors' ) && is_numeric($visitors) && floatval($visitors) > 0 ? self::get_rating_count( $id ) : 0;

        if( $count ) {
            $schema['aggregateRating'] = [
                '@type'         => 'AggregateRating',
                'ratingValue'   => round( floatval($visitors), 1 ),
                'ratingCount'   => $count,
                'bestRating'    => wfr_get_rating_maximum(),
                'worstRating'   => 1
            ];
        }

        return array_filter( $schema );

    }

    /**
     * Returns the review of the editor, with its rating and the advantages and disadvantages
     *
     * @param \WP_Post $post  The review
     * @param string   $title The title of the review
     * @param string   $url   The url of the review
     *
     * @return array The review, or an empty array if it has no rating and no advantages or disadvantages
     */
    private static function get_review( $post, $title, $url ) {

        $author = (int) $post->post_author;

        $review = [
            '@type'         => 'Review',
            '@id'           => $url . '#review',
            'name'          => $title,
            'url'           => $url,
            'author'        => array_filter( [
                '@type' => 'Person',
                'name'  => self::text( get_the_author_meta('display_name', $author) ),
                'url'   => $author ? get_author_posts_url( $author ) : ''
            ] ),
            'publisher'     => ['@type' => 'Organization', 'name' => self::text( get_bloginfo('name') )],
            'datePublished' => get_the_date( 'c', $post ),
            'dateModified'  => get_the_modified_date( 'c', $post )
        ];

        // The rating of the editor. If visitors determine the rating, it is only added as the aggregate rating.
        if( wf_get_data('options', 'rating_calculation') !== 'visitors' ) {

            // The rating without the influence of visitors, if visitors influence the overall rating
            $rating = get_post_meta( $post->ID, '_wfr_rating_base', true );
            $rating = is_numeric($rating) ? $rating : get_post_meta( $post->ID, 'rating', true );

            if( is_numeric($rating) && floatval($rating) > 0 ) {
                $review['reviewRating'] = [
                    '@type'         => 'Rating',
                    'ratingValue'   => round( floatval($rating), 1 ),
                    'bestRating'    => wfr_get_rating_maximum(),
                    'worstRating'   => floatval($rating) >= 1 ? 1 : 0
                ];
            }

        }

        // The advantages and disadvantages, as pros and cons
        foreach( ['advantages' => 'positiveNotes', 'disadvantages' => 'negativeNotes'] as $key => $property ) {

            $notes = [];

            foreach( (array) get_post_meta($post->ID, $key, true) as $note ) {
                if( is_array($note) && ! empty($note['name']) && is_scalar($note['name']) ) {
                    $notes[] = ['@type' => 'ListItem', 'position' => count($notes) + 1, 'name' => self::text($note['name'])];
                }
            }

            if( $notes ) {
                $review[$property] = ['@type' => 'ItemList', 'itemListElement' => $notes];
            }

        }

        // Without a rating or notes, the review has nothing to add to the item, and is incomplete for search engines
        if( ! isset($review['reviewRating']) && ! isset($review['positiveNotes']) && ! isset($review['negativeNotes']) ) {
            return [];
        }

        return array_filter( $review );

    }

    /**
     * Returns the prices of a review as an Offer, or as an AggregateOffer if there are several prices
     *
     * @param int    $id  The ID of the review
     * @param string $url The url of the review
     *
     * @return array The offers, or an empty array if there are no prices
     */
    private static function get_offers( $id, $url ) {

        $currency   = (string) get_post_meta( $id, 'price_currency', true );
        $currency   = wfr_get_currency_code( $currency ? $currency : wf_get_data('options', 'review_currency') );
        $offers     = [];

        foreach( (array) get_post_meta($id, 'prices', true) as $price ) {

            if( ! is_array($price) || ! isset($price['price']) || ! is_numeric($price['price']) ) {
                continue;
            }

            $link = ! empty($price['url']) && is_string($price['url']) ? esc_url_raw($price['url']) : '';

            $offers[] = array_filter( [
                '@type'         => 'Offer',
                'price'         => round( floatval($price['price']), 2 ),
                'priceCurrency' => $currency,
                'url'           => $link ? $link : $url,
                'seller'        => ! empty($price['name']) && is_scalar($price['name']) ? ['@type' => 'Organization', 'name' => self::text($price['name'])] : ''
            ], function( $value ) { return $value !== '' && $value !== null; } );

        }

        if( count($offers) < 2 ) {
            return $offers ? $offers[0] : [];
        }

        $values = array_column( $offers, 'price' );

        return array_filter( [
            '@type'         => 'AggregateOffer',
            'lowPrice'      => min( $values ),
            'highPrice'     => max( $values ),
            'offerCount'    => count( $offers ),
            'priceCurrency' => $currency,
            'offers'        => $offers
        ], function( $value ) { return $value !== '' && $value !== null; } );

    }

    /**
     * Returns the number of visitor ratings, counted in the same way as the average by Controllers\Score:
     * approved comments with a rating of at least 1, that are not only a reply.
     *
     * @param int $id The ID of the review
     * @return int The number of ratings
     */
    public static function get_rating_count( $id ) {

        $count      = 0;
        $comments   = get_comments( ['fields' => 'ids', 'post_id' => $id, 'status' => 'approve', 'number' => 0, 'meta_key' => 'rating', 'meta_compare' => 'EXISTS', 'update_comment_meta_cache' => true] );

        foreach( $comments as $comment_id ) {

            $rating = get_comment_meta( $comment_id, 'rating', true );

            if( ! get_comment_meta($comment_id, 'rating_not_counted', true) && is_numeric($rating) && floatval($rating) >= 1 ) {
                $count++;
            }

        }

        return $count;

    }

    /**
     * Returns the images of the reviewed item: the featured image and the logo
     *
     * @param int $id The ID of the review
     * @return array The image urls
     */
    private static function get_images( $id ) {

        $images = [get_the_post_thumbnail_url( $id, 'full' )];

        // The logo is saved as a comma separated list of attachment ids
        $logo   = wfr_parse_id_list( get_post_meta($id, 'logo', true), 1 );

        if( $logo ) {
            $images[] = wp_get_attachment_image_url( $logo[0], 'full' );
        }

        return array_values( array_unique( array_filter($images) ) );

    }

    /**
     * Returns the description of the reviewed item: the summary of the review, or its excerpt
     *
     * @param int $id The ID of the review
     * @return string The description, without HTML
     */
    private static function get_description( $id ) {

        $description = (string) get_post_meta( $id, 'summary', true );

        if( ! $description ) {
            $description = get_the_excerpt( $id );
        }

        return self::text( $description );

    }

    /**
     * Converts a string to plain text
     *
     * @param mixed $text The text
     * @return string The plain text
     */
    private static function text( $text ) {
        return trim( html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, get_bloginfo('charset') ) );
    }

}
