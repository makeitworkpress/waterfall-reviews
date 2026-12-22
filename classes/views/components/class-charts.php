<?php
/**
 * Displays numerical data from reviews within a chart
 */
namespace Waterfall_Reviews\Views\Components;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Charts extends Component {

    /**
     * The block settings
     * @access public
     */
    public static $block = [
        'title'         => 'Review Charts',
        'description'   => 'Displays numerical data of reviews in a chart, optionally with a selector to choose the data.',
        'icon'          => 'chart-bar',
        'keywords'      => ['chart', 'compare', 'graph', 'reviews']
    ];

    /**
     * Holds a list of meta keys that can be charted and their names
     *
     * @access private
     */
    private $meta = [];

    /**
     * Holds a list of attribute ids that are weighted
     *
     * @access private
     */
    private $weighted = [];

    /**
     * The parts of the block that can be styled, see Component::get_parts()
     *
     * @return array The parts
     */
    public static function get_parts() {
        return [
            'labels'        => self::part( __('Labels', 'wfr'), '.wfr-chart-selector label', self::PART_TEXT ),
            'select'        => self::part( __('Data Selector', 'wfr'), '.wfr-chart-selector select', self::PART_BUTTON )
        ] + self::button_parts( 'buttons', __('Buttons', 'wfr'), '.wfr-charts-weight .atom-button' ) + [
            'button-active' => self::part( __('Active Button', 'wfr'), '.wfr-charts-weight .atom-button.active', ['color', 'background', 'border'] ),
            'chart'         => self::part( __('Chart Background', 'wfr'), '.wfr-charts-wrapper', self::PART_BOX ),
            // The chart is drawn in a canvas, so the colors and font are read from css custom properties by the chart script
            'chart-bars'    => self::part( __('Chart Bars', 'wfr'), '', ['color'], ['color' => '--wfr-chart-bar-color'] ),
            'chart-text'    => self::part( __('Chart Text', 'wfr'), '', ['color', 'typography'], ['color' => '--wfr-chart-text-color', 'fontSize' => '--wfr-chart-font-size', 'fontFamily' => '--wfr-chart-font-family'] )
        ];
    }

    /**
     * The attributes for blocks and widgets
     *
     * @return array
     */
    public static function get_atts() {
        return [
            'categories'    => ['type' => 'array', 'default' => [], 'items' => 'integer'],    // Only displays data from these review category ids
            'tags'          => ['type' => 'array', 'default' => [], 'items' => 'integer'],    // Only displays data from these review tag ids
            'include'       => ['type' => 'array', 'default' => [], 'items' => 'integer'],    // Only displays data from these reviews
            'groups'        => ['type' => 'array', 'default' => [], 'items' => 'key'],        // Limits the selector to these groups
            'meta'          => ['type' => 'string', 'default' => '', 'format' => 'key'],      // The data that is loaded by default
            'form'          => ['type' => 'boolean', 'default' => true],                      // Shows the data selector
            'label'         => ['type' => 'string', 'default' => ''],
            'select'        => ['type' => 'string', 'default' => ''],
            'weight'        => ['type' => 'boolean', 'default' => false],                     // Allows to show price weighted data
            'normal'        => ['type' => 'string', 'default' => ''],
            'weighted'      => ['type' => 'string', 'default' => ''],
            'id'            => ['type' => 'string', 'default' => '']                          // Unique id for the chart. Generated if empty.
        ];
    }

    /**
     * Converts the attributes into parameters
     *
     * @param array $attributes The sanitized attributes
     * @return array
     */
    protected static function attributes_to_params( $attributes ) {

        foreach( ['label', 'select', 'normal', 'weighted'] as $label ) {
            if( $attributes[$label] === '' ) {
                unset($attributes[$label]);
            }
        }

        $attributes['id']   = self::sanitize_id($attributes['id']);
        $attributes['id']   = $attributes['id'] ? $attributes['id'] : 'wfrChart' . wp_unique_id();
        $attributes['load'] = $attributes['meta'] ? true : false;

        return $attributes;

    }

    /**
     * Sanitizes the chart id. As it is also used as the name of a javascript variable, only letters, numbers and underscores are allowed.
     *
     * @param string $id The id
     * @return string The sanitized id
     */
    public static function sanitize_id( $id ) {
        return is_scalar($id) ? preg_replace( '/[^A-Za-z0-9_]/', '', (string) $id ) : '';
    }

    /**
     * Initialize our component parameters
     */
    protected function initialize() {

        $this->params = wp_parse_args( $this->params, [
            'categories' => [],                                              // Only displays data from these review category ids
            'form'       => true,                                            // Whether to display a selection form or not
            'groups'     => [],                                              // Limits the display only to certain groups of criteria (for criteria, use sanitized criteria keys)
            'id'         => 'wfrChartData',                                  // The default id for the chart
            'include'    => [],                                              // If valid, only includes these posts ids in the query
            'label'      => __('Select data to compare in a chart', 'wfr'),  // Label that is used for selecting charts
            'load'       => false,                                           // Loads the selected chart by default if set to true
            'meta'       => '',                                              // Indicates the metafield that is used as a source of loading and ordering the chart data
            'normal'     => __('Normal Values', 'wfr'),                      // The button for normal chart loading
            'select'     => __('Select data', 'wfr'),                        // Label that is used for the default option
            'tags'       => [],                                              // Only displays data from these review tag ids
            'weighted'   => __('Price Weighted Values', 'wfr'),              // The button for weighted chart loading
            'weight'     => false                                            // Allows to load weighted charts for the given attribute by showing the weighted button
        ] );

        $this->params['id'] = self::sanitize_id($this->params['id']);

        foreach( ['categories', 'include', 'tags'] as $ids ) {
            $this->params[$ids] = wfr_parse_id_list($this->params[$ids]);
        }

    }

    /**
     * Setups our initial data - displaying the dropdown selector. This formats the data
     */
    protected function format() {

        foreach( ['categories', 'form', 'id', 'include', 'meta', 'normal', 'label', 'select', 'tags', 'weight', 'weighted'] as $param ) {
            if( in_array($param, ['categories', 'include', 'tags']) ) {
                $this->props[$param] = implode(',', $this->params[$param]);
            } else {
                $this->props[$param] = $this->params[$param];
            }
        }

        $this->props['class']           = $this->params['load'] ? ' wfr-charts-loaded' : '';
        $this->props['data']            = false;
        $this->props['selector_groups'] = $this->get_selector_groups();

        /**
         * Directly loads all chart data, which is printed within the template
         */
        if( $this->params['load'] == true ) {
            $this->props['data'] = $this->get_chart_data();
        }

        // Chart.js and our scripts render the chart and load the selected data
        wp_enqueue_script( 'wfr-chart' );
        wp_enqueue_script( 'wfr-scripts' );

    }

    /**
     * Returns the groups of data that can be selected for display in the chart.
     * Also determines which meta keys can be charted and which of these are weighted.
     *
     * @return array The groups, with a label and options (meta key => label)
     */
    public function get_selector_groups() {

        $groups                 = [];
        $this->meta             = [];
        $this->weighted         = [];

        // General information
        $groups['general'] = [
            'label'     => __('General', 'wfr'),
            'options'   => [
                'price'         => __('Price', 'wfr'),
            ]
        ];

        $this->meta['price']    = __('Price', 'wfr');

        // Rating
        $groups['rating'] = [
            'label'     => __('Rating', 'wfr'),
            'options'   => [
                'rating' => __('Overall Rating', 'wfr')
            ]
        ];

        $this->meta['rating']   = __('Overall Rating', 'wfr');

        // Properties
        if( isset($this->options['properties']) && is_array($this->options['properties']) ) {

            $groups['properties'] = [
                'label'     => __('Properties', 'wfr'),
                'options'   => []
            ];

            foreach( $this->options['properties'] as $property ) {

                // Only numerical properties with a name are supported
                if( ! isset($property['name'], $property['type']) || ! $property['name'] || $property['type'] !== 'number' ) {
                    continue;
                }

                $key = wfr_get_item_key($property, '_property');
                $groups['properties']['options'][$key]  = $property['name'];
                $this->meta[$key]                       = $property['name'];

                if( isset($property['weighted']) && $property['weighted'] ) {
                    $this->weighted[] = $key;
                }

            }

            // Remove if we don't have any numerical properties
            if( ! $groups['properties']['options'] ) {
                unset($groups['properties']);
            }

        }

        // Additional rating criteria
        if( isset($this->options['rating_criteria']) && is_array($this->options['rating_criteria']) ) {

            foreach( $this->options['rating_criteria'] as $criteria ) {

                if( ! isset($criteria['name']) || ! $criteria['name'] ) {
                    continue;
                }

                $key = wfr_get_item_key($criteria);

                // Criteria Rating
                $groups['rating']['options'][$key . '_rating']  = $criteria['name'];
                $this->meta[$key . '_rating']                   = $criteria['name'];

                // Rating attributes
                if( ! isset($this->options[$key . '_attributes']) || ! is_array($this->options[$key . '_attributes']) ) {
                    continue;
                }

                $groups[$key . '_attributes'] = [
                    'label'     => $criteria['name'],
                    'options'   => []
                ];

                foreach( $this->options[$key . '_attributes'] as $attribute ) {

                    // Only numerical attributes with a name are supported
                    if( ! isset($attribute['name'], $attribute['type']) || ! $attribute['name'] || $attribute['type'] !== 'number' ) {
                        continue;
                    }

                    $unique = wfr_get_item_key($attribute, '_' . $key . '_attribute');
                    $groups[$key . '_attributes']['options'][$unique]   = $attribute['name'];
                    $this->meta[$unique]                                = $attribute['name'];

                    if( isset($attribute['weighted']) && $attribute['weighted'] ) {
                        $this->weighted[] = $unique;
                    }

                }

                // Remove if we don't have any numerical attributes
                if( ! $groups[$key . '_attributes']['options'] ) {
                    unset($groups[$key . '_attributes']);
                }

            }

        }

        /**
         * Only allow certain groups from the selector
         */
        if( $this->params['groups'] ) {
            foreach( $groups as $key => $group ) {
                if( ! in_array(str_replace('_attributes', '', $key), (array) $this->params['groups']) ) {
                    unset($groups[$key]);
                }
            }
        }

        return $groups;

    }

    /**
     * Loads chartdata given the set of parameters
     *
     * @return array $data The data for displaying charts
     */
    public function get_chart_data() {

        $metakey = sanitize_key($this->params['meta']);

        // Makes sure our list of supported meta keys is available
        if( ! $this->meta ) {
            $this->get_selector_groups();
        }

        // Default data structure
        $data = [
            'normal'    => [
                'dataSet'   => [
                    'data'          => [],
                    'label'         => isset($this->meta[$metakey]) ? $this->meta[$metakey] : ''
                ],
                'labels'   => [],
            ],
            'weighted'  => [
                'dataSet'   => [
                    'data'          => [],
                    'label'         => isset($this->meta[$metakey]) ? $this->meta[$metakey] : ''
                ],
                'labels'   => [],
            ]
        ];

        /**
         * Only the meta keys that are selectable can be loaded. This prevents that other meta data of reviews can be retrieved.
         */
        if( ! $metakey || ! isset($this->meta[$metakey]) ) {
            return $data;
        }

        /**
         * Let's draft up a unique cache key based on some variables
         */
        $unique = $metakey;

        foreach( ['categories', 'include', 'tags'] as $metric ) {
            if( $this->params[$metric] ) {
                $unique .= '_' . substr($metric, 0, 1) . implode('_', $this->params[$metric]);
            }
        }

        if( $this->params['weight'] ) {
            $unique .= '_weighted';
        }

        /**
         * Look if we have a value stored to the object cache. The cache is invalidated when posts or their meta change.
         */
        $cache_key  = 'chart_data_' . md5( $unique . wp_cache_get_last_changed('posts') . get_locale() );
        $cache      = wp_cache_get( $cache_key, 'wfr' );

        if( $cache ) {
            return $cache;
        }

        /**
         * Retrieve our reviews
         */
        $args = [
            'fields'            => 'ids',
            'meta_key'          => $metakey,
            'orderby'           => 'meta_value_num',
            'posts_per_page'    => 500,
            'post_type'         => 'reviews',
            'post_status'       => 'publish',
            'has_password'      => false, // The data is cached for all users, so password protected reviews are never included
            'no_found_rows'     => true
        ];

        if( $this->params['categories'] ) {
            $args['tax_query'][] = ['taxonomy' => 'reviews_category', 'terms' => $this->params['categories']];
        }

        if( $this->params['include'] ) {
            $args['post__in'] = $this->params['include'];
        }

        if( $this->params['tags'] ) {
            $args['tax_query'][] = ['taxonomy' => 'reviews_tag', 'terms' => $this->params['tags']];
        }

        $reviews = get_posts($args);

        $metrics = [
            'normal'    => [],
            'weighted'  => []
        ];

        // Return an empty dataset
        if( ! $reviews ) {
            return $data;
        }

        // Loads the reviews and their meta in a few queries, instead of several queries for each review
        _prime_post_caches( array_map('intval', $reviews), false, true );

        $weighted = $this->params['weight'] && in_array($metakey, $this->weighted);

        // Retrieve the specific data per review
        foreach( $reviews as $review ) {

            $meta           = get_post_meta( $review, $metakey, true );
            $priceCurrency  = get_post_meta( $review, 'price_currency', true );
            $priceUnit      = get_post_meta( $review, 'price_unit', true );
            $plans          = get_post_meta( $review, 'plans', true );

            // If a number field is repeatable, thus has multiple values. Often used for various plans in one item
            if( is_array($meta) && isset($meta[0]['value']) ) {

                foreach( $meta as $planValueSet ) {

                    $planPrice  = isset($planValueSet['price']) ? $planValueSet['price'] : '';
                    $planName   = isset($planValueSet['name']) ? $planValueSet['name'] : '';

                    // Retrieve the correct plan name and price from our selection of plans
                    if( is_array($plans) && isset($planValueSet['plan']) ) {
                        foreach( $plans as $plan ) {
                            if( isset($plan['name']) && sanitize_key($plan['name']) == $planValueSet['plan'] ) {
                                $planPrice  = $planPrice ? $planPrice : (isset($plan['price']) ? $plan['price'] : '');
                                $planName   = $planName ? $planName : $plan['name'];
                                break;
                            }
                        }
                    }

                    $planName   = $planName ? get_the_title($review) . ' - ' . $planName : get_the_title($review);
                    $values     = $this->format_data( $planValueSet['value'], $planName, $planPrice, $priceCurrency, $priceUnit );

                    if( $values['normal'] ) {
                        $metrics['normal'][] = $values['normal'];
                    }

                    if( $weighted && $values['weighted'] ) {
                        $metrics['weighted'][] = $values['weighted'];
                    }

                }

            } else {

                $price          = $metakey === 'price' ? $meta : get_post_meta($review, 'price', true);
                $values         = $this->format_data( $meta, get_the_title($review), $price, $priceCurrency, $priceUnit );

                if( $values['normal'] ) {
                    $metrics['normal'][] = $values['normal'];
                }

                if( $weighted && $values['weighted'] ) {
                    $metrics['weighted'][] = $values['weighted'];
                }

            }
        }

        // Sort our metrics on value
        foreach( $metrics as $context => $values ) {
            usort( $metrics[$context], function($a, $b) {
                return $b['value'] <=> $a['value'];
            });
        }

        // Set our chart data
        foreach( $metrics as $context => $values ) {
            foreach( $values as $value ) {
                $data[$context]['labels'][]               = html_entity_decode( wp_strip_all_tags($value['label']), ENT_QUOTES, get_bloginfo('charset') );
                $data[$context]['dataSet']['data'][]      = $value['value'];
            }
        }

        wp_cache_set( $cache_key, $data, 'wfr', DAY_IN_SECONDS );

        return $data;

    }

    /**
     * Encodes chart data as JSON. Floats are encoded with their shortest representation (such as 4.2 instead
     * of 4.2000000000000002), regardless of the serialize_precision setting of the server.
     *
     * @param mixed $data   The data
     * @param int   $flags  The flags for wp_json_encode
     *
     * @return string|false The JSON
     */
    public static function encode_data( $data, $flags = 0 ) {

        $precision = ini_get('serialize_precision');
        @ini_set('serialize_precision', '-1');

        $json = wp_json_encode( $data, $flags );

        if( $precision !== false ) {
            @ini_set('serialize_precision', $precision);
        }

        return $json;

    }

    /**
     * Formats our values and labels for the given chart
     *
     * @param   Float       $value The numerical input value
     * @param   String      $label The label associated with the data
     * @param   Float       $price The price associated with the value
     * @param   String      $currency The price currency for the data
     * @param   String      $unit The united for the price
     *
     * @return  Array       $data The formatted values
     */
    private function format_data( $value, $label, $price, $currency, $unit = '' ) {

        $currency   = $currency ? $currency : (isset($this->options['review_currency']) ? $this->options['review_currency'] : '');
        $unit       = $unit ? ' ' . $unit : '';

        // Free reviews, with a price of 0, also show their price
        $details    = is_numeric($price) ? ' (' . $currency . $price . $unit . ')' : '';
        $data       = ['normal' => false, 'weighted' => false];

        $weighted   = is_numeric($price) && floatval($price) && is_numeric($value) ? $value/$price : '';

        if( is_numeric($value) ) {
            $data['normal']   = ['label' => $label . $details, 'value' => round(floatval($value), 2)];
        }

        if( is_numeric($weighted) ) {
            $data['weighted'] = ['label' => $label . $details, 'value' => round(floatval($weighted), 2) ];
        }

        return $data;

    }

}
