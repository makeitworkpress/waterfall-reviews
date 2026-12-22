<?php
/**
 * Displays our rating in a distinct style,
 * such as stars, bars, circles, numbers, smileys, percentages
 */
namespace Waterfall_Reviews\Views\Components;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Rating extends Component {

    /**
     * The block settings
     * @access public
     */
    public static $block = [
        'title'         => 'Review Rating',
        'description'   => 'Displays the overall, visitor or criteria ratings of a review.',
        'icon'          => 'star-half',
        'keywords'      => ['rating', 'score', 'stars', 'criteria', 'review']
    ];

    /**
     * The supported rating styles
     */
    const STYLES = ['stars', 'bars', 'circles', 'numbers', 'smileys', 'percentages'];

    /**
     * The supported rating sources
     */
    const SOURCES = ['overall', 'users', 'criteria'];

    /**
     * The parts of the block that can be styled, see Component::get_parts()
     *
     * @return array The parts
     */
    public static function get_parts() {
        return [
            'names'             => self::part( __('Rating Names', 'wfr'), '.wfr-rating-name', self::PART_TEXT ),
            'overall-name'      => self::part( __('Overall Rating Name', 'wfr'), '.wfr-source-overall .wfr-rating-name', self::PART_TEXT ),
            'criteria-names'    => self::part( __('Criteria and Visitor Rating Names', 'wfr'), '.wfr-source-criteria .wfr-rating-name, .wfr-source-users .wfr-rating-name', self::PART_TEXT ),
            'stars'             => self::part( __('Stars and Smileys', 'wfr'), '.wfr-style-stars .wfr-rating-display .fa, .wfr-style-smileys .wfr-rating-display .fa', self::PART_TEXT ),
            'numbers'           => self::part( __('Numbers and Percentages', 'wfr'), '.wfr-rating-display strong, .wfr-style-numbers .wfr-rating-display, .wfr-style-percentages .wfr-rating-display', self::PART_TEXT ),
            'bars'              => self::part( __('Bars', 'wfr'), '.wfr-rating-bars span', ['background', 'border'] ),
            'bar-backgrounds'   => self::part( __('Bar Backgrounds', 'wfr'), '.wfr-rating-bars', ['background', 'border'] ),
            'circles'           => self::part( __('Circles', 'wfr'), '.wfr-rating-circle', ['color', 'background', 'typography', 'border'] ),
            'nothing'           => self::part( __('Text Without Ratings', 'wfr'), '.wfr-rating > p', self::PART_TEXT )
        ];
    }

    /**
     * The attributes for blocks and widgets
     *
     * @return array
     */
    public static function get_atts() {
        return [
            'id'        => ['type' => 'integer', 'default' => 0, 'min' => 0],                                     // The review, defaults to the current post
            'source'    => ['type' => 'array', 'default' => ['overall'], 'items' => 'key'],                       // Any of overall, users and criteria
            'criteria'  => ['type' => 'array', 'default' => [], 'items' => 'key'],                                // Limits the criteria to these criteria keys
            'names'     => ['type' => 'boolean', 'default' => true],                                              // Displays the names of ratings
            'style'     => ['type' => 'string', 'default' => '', 'enum' => array_merge([''], self::STYLES)],      // Defaults to the style in the options
            'schema'    => ['type' => 'string', 'default' => '', 'enum' => ['', 'aggregate', 'review']],         // Deprecated: structured data is added as JSON-LD by Views\Schema
            'nothing'   => ['type' => 'string', 'default' => '']                                                  // Text if no ratings are found
        ];
    }

    /**
     * Converts the attributes into parameters
     *
     * @param array $attributes The sanitized attributes
     * @return array
     */
    protected static function attributes_to_params( $attributes ) {

        $attributes['source'] = array_values( array_intersect($attributes['source'], self::SOURCES) );
        $attributes['schema'] = $attributes['schema'] ? $attributes['schema'] : false;

        if( ! $attributes['source'] ) {
            $attributes['source'] = ['overall'];
        }

        foreach( ['style', 'nothing'] as $key ) {
            if( $attributes[$key] === '' ) {
                unset($attributes[$key]);
            }
        }

        return $attributes;

    }

    /**
     * Set up our component
     */
    protected function initialize() {

        // Our default parameters
        $this->params   = wp_parse_args( $this->params, [
            'author'        => '',
            'class'         => '',
            'criteria'      => [],                                  // Only loads the rating from the given criteria. Use sanitized criteria key for this
            'id'            => 0,
            'max'           => wfr_get_rating_maximum(),
            'min'           => 1,
            'names'         => true,
            'nothing'       => __('No ratings have been found', 'wfr'),
            'schema'        => false,                               // Deprecated: structured data is added as JSON-LD by Views\Schema
            'source'        => ['overall'],                         // Determines our source and the use microschemes. Accepts [overall, criteria, users] to load our rating for these aspects
            'style'         => isset($this->options['rating_style']) ? $this->options['rating_style'] : '',      // If defined, overwrites our style from the options. Accepts stars, bars, circles, numbers, smileys, percentages
            'values'        => []                                   // Accepts custom rating values, matching their keys (overall, users, sanitized criteria name)
        ] );

        // Define our post id
        if( ! $this->params['id'] ) {
            $this->params['id'] = $this->current_post_id();
        }

        // Prevents divisions by zero
        $this->params['max'] = floatval($this->params['max']) > 0 ? floatval($this->params['max']) : 5;

        $this->template = 'rating';

    }

    /**
     * Queries and formats our data
     */
    protected function format() {

        // Without a review or custom values, there is nothing to rate
        if( ! $this->params['id'] && ! $this->params['values'] ) {
            return;
        }

        // Our parameters equal our props in this case
        $this->props            = $this->params;
        $this->props['ratings'] = [];
        $this->props['schema']  = ''; // Deprecated, kept for custom templates

        // Set-up our overall rating values
        if( in_array('overall', (array) $this->params['source']) ) {

            // Determine our rating count
            if( $this->params['id'] && isset($this->options['rating_visitors']) && $this->options['rating_visitors'] ) {
                // The rating of the review and the approved comments with a rating
                $count = 1 + (int) get_comments( ['count' => true, 'post_id' => $this->params['id'], 'status' => 'approve', 'meta_key' => 'rating', 'meta_compare' => 'EXISTS'] );
            } else {
                $count = 1;
            }

            $this->props['ratings'][] = [
                'count'     => $count,
                'name'      => __('Overall', 'wfr'),
                'source'    => 'overall',
                'value'     => isset($this->params['values']['overall']) ? $this->params['values']['overall'] : get_post_meta( $this->params['id'], 'rating', true)
            ];

        }

        // Set-up our users rating criteria
        if( in_array('users', (array) $this->params['source']) ) {
            $this->props['ratings'][] = [
                'name'      => __('User Rating', 'wfr'),
                'source'    => 'users',
                'value'     => isset($this->params['values']['users']) ? $this->params['values']['users'] : get_post_meta( $this->params['id'], 'visitors_rating', true)
            ];
        }

        // Set-up our criteria ratings
        if( in_array('criteria', (array) $this->params['source']) && isset($this->options['rating_criteria']) && is_array($this->options['rating_criteria']) ) {

            foreach( $this->options['rating_criteria'] as $criteria ) {

                // Bail out if there is no name
                if( ! isset($criteria['name']) || ! $criteria['name'] ) {
                    continue;
                }

                // Our criteria key
                $key = wfr_get_item_key($criteria);

                // Only show the rating for a certain criteria
                if( $this->params['criteria'] && ! in_array($key, (array) $this->params['criteria']) ) {
                    continue;
                }

                $this->props['ratings'][] = [
                    'name'      => $criteria['name'],
                    'source'    => 'criteria',
                    'value'     => isset($this->params['values'][$key]) ? $this->params['values'][$key] : get_post_meta( $this->params['id'], $key . '_rating', true)
                ];

            }

        }

        $item   = $this->params['id'] ? get_post_meta( $this->params['id'], 'reviewed_item', true ) : '';
        $color  = $this->get_color();

        /**
         * Define the display of our styles
         * Defines stars, bars, circles, numbers, smileys, percentages
         */
        foreach( $this->props['ratings'] as $key => $rating ) {

            // Only display rating if we have values
            if( ! is_numeric($rating['value']) || ! floatval($rating['value']) ) {
                unset($this->props['ratings'][$key]);
                continue;
            }

            $rating['author']   = $this->params['author'];
            $rating['display']  = '';
            $rating['item']     = $item;
            $rating['value']    = floatval($rating['value']);
            $value              = round( $rating['value'], 1 );
            $max                = $this->params['max'];

            switch( $this->params['style'] ) {

                // Star rating
                case 'stars':

                    $floor      = floor( $rating['value'] );
                    $fraction   = $rating['value'] - $floor;

                    $fullStars  = $fraction >= 0.75 ? round( $rating['value'] ) : $floor;
                    $halfStars  = $fraction < 0.75 && $fraction > 0.25 ? 1 : 0;
                    $emptyStars = $max - $fullStars - $halfStars;

                    for($i = 1; $i <= $fullStars; $i++) {
                        $rating['display'] .= '<i class="fa fa-star"></i>';
                    }

                    if( $halfStars ) {
                        $rating['display'] .= '<i class="fa fa-star-half-o"></i>';
                    }

                    for( $i = 1; $i <= $emptyStars; $i++ ) {
                        $rating['display'] .= '<i class="fa fa-star-o"></i>';
                    }

                    break;

                // Colored bar rating
                case 'bars':
                    $width              = min( 100, max( 0, ($rating['value']/$max) * 100 ) );
                    $rating['display']  = '<strong>' . esc_html( $value . '/' . $max ) . '</strong><span class="wfr-rating-bars"><span style="background-color: ' . esc_attr($color) . '; width:' . esc_attr($width) . '%"></span></span>';
                    break;

                // Circles with lines rating
                case 'circles':

                    $degrees            = intval( min( 1, max( 0, $rating['value']/$max ) ) * 360 );

                    $background         = $degrees >= 180 ? 'linear-gradient(90deg, ' . $color . ' 50%, transparent 50% ),' : 'linear-gradient(90deg, transparent 50%, white 50% ),';
                    $background        .= 'linear-gradient(' . (270 - $degrees) . 'deg, ' . $color . ' 50%, transparent 50% )';
                    $rating['display']  = '<span class="wfr-rating-circle" style="background-image: ' . esc_attr($background) . '"><strong>' . esc_html($value) . '</strong></span>';
                    break;

                // Plain numbers
                case 'numbers':
                    $rating['display'] = '<strong>' . esc_html( $value . '/' . $max ) . '</strong>';
                    break;

                // Smileys
                case 'smileys':
                    $fraction = $rating['value']/$max;
                    if( $fraction <= 0.33 ) {
                        $rating['display'] = '<i class="fa fa-frown-o"></i>';
                    } elseif( $fraction <= 0.67 ) {
                        $rating['display'] = '<i class="fa fa-meh-o"></i>';
                    } else {
                        $rating['display'] = '<i class="fa fa-smile-o"></i>';
                    }
                    break;

                // Percentages
                case 'percentages':
                    $rating['display'] = '<strong>' . intval( ($rating['value']/$max) * 100 ) . '%' . '</strong>';
                    break;

                // Without a (valid) style, we show the plain number
                default:
                    $rating['display'] = '<strong>' . esc_html( $value . '/' . $max ) . '</strong>';
            }

            $this->props['ratings'][$key] = $rating;

        }

    }

    /**
     * Returns the rating color from the customizer, when it is a safe css color value
     *
     * @return string The color
     */
    private function get_color() {

        $setting = wf_get_data('colors', 'rating_color');

        if( is_string($setting) && preg_match('/^(#[0-9a-fA-F]{3,8}|[a-zA-Z]+|(rgb|rgba|hsl|hsla)\([0-9.,%\s]+\))$/', trim($setting)) ) {
            return trim($setting);
        }

        return '#FD4A5B';

    }

}
