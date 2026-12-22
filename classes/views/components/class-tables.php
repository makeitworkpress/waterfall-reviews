<?php
/**
 * Displays the properties of a single review, including possible criteria properties
 */
namespace Waterfall_Reviews\Views\Components;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Tables extends Component {

    /**
     * The block settings
     * @access public
     */
    public static $block = [
        'title'         => 'Review Tables',
        'description'   => 'Displays the properties and attributes of one or more reviews in a (comparison) table.',
        'icon'          => 'editor-table',
        'keywords'      => ['table', 'compare', 'comparison', 'properties', 'reviews']
    ];

    /**
     * Contains our groups and fields
     * @access private
     */
    private $fields = [];

    /**
     * The parts of the block that can be styled, see Component::get_parts()
     *
     * @return array The parts
     */
    public static function get_parts() {
        return [
            'form-labels'   => self::part( __('Form Labels', 'wfr'), '.wfr-tables-form label', self::PART_TEXT ),
            'form-fields'   => self::part( __('Form Fields', 'wfr'), '.wfr-tables-form select, .wfr-tables-form input', self::PART_BUTTON ),
            'tabs'          => self::part( __('Tabs', 'wfr'), '.atom-tabs-navigation .atom-tab', self::PART_BUTTON ),
            'tabs-hover'    => self::part( __('Tabs on Hover', 'wfr'), '.atom-tabs-navigation .atom-tab:hover', ['color', 'background', 'border'] ),
            'tab-active'    => self::part( __('Active Tab', 'wfr'), '.atom-tabs-navigation .atom-tab.active', ['color', 'background', 'border'] ),
            'table'         => self::part( __('Table', 'wfr'), '.wfr-tables-table, .wfr-tables-table th, .wfr-tables-table td', ['background', 'border'] ),
            'headers'       => self::part( __('Headers', 'wfr'), '.wfr-tables-table th', ['color', 'background', 'typography', 'spacing'] ),
            'review-titles' => self::part( __('Review Titles', 'wfr'), '.wfr-tables-review h4, .wfr-tables-review h4 a', self::PART_TEXT ),
            'group-labels'  => self::part( __('Group Labels', 'wfr'), '.wfr-tables-table th.wfr-tables-group-label', ['color', 'background', 'typography', 'spacing'] ),
            'cells'         => self::part( __('Cells', 'wfr'), '.wfr-tables-table td', ['color', 'background', 'typography', 'spacing'] ),
            'rating'        => self::part( __('Rating', 'wfr'), '.wfr-rating-display .fa, .wfr-rating-display strong', self::PART_TEXT ),
            'prices'        => self::part( __('Prices', 'wfr'), '.wfr-price', self::PART_TEXT )
        ];
    }

    /**
     * The attributes for blocks and widgets
     *
     * @return array
     */
    public static function get_atts() {
        return [
            'reviews'       => ['type' => 'array', 'default' => [], 'items' => 'integer'],    // The reviews to display. If empty, loads all reviews matching the categories and tags
            'categories'    => ['type' => 'array', 'default' => [], 'items' => 'integer'],
            'tags'          => ['type' => 'array', 'default' => [], 'items' => 'integer'],
            'groups'        => ['type' => 'array', 'default' => [], 'items' => 'key'],        // Limits the display to these groups (general, properties or criteria keys)
            'properties'    => ['type' => 'array', 'default' => [], 'items' => 'key'],        // Limits the display to these property keys
            'attributes'    => ['type' => 'array', 'default' => [], 'items' => 'key'],        // Limits the display to these criteria attribute keys
            'form'          => ['type' => 'boolean', 'default' => false],                     // Lets visitors select the reviews to compare
            'label'         => ['type' => 'string', 'default' => ''],                         // Label above the selection form
            'load'          => ['type' => 'boolean', 'default' => true],                      // Loads the table directly
            'price'         => ['type' => 'boolean', 'default' => true],                      // Shows a price button
            'price_label'   => ['type' => 'string', 'default' => ''],
            'title'         => ['type' => 'boolean', 'default' => true],                      // Shows the titles of reviews
            'view'          => ['type' => 'string', 'default' => 'table', 'enum' => ['table', 'tabs']],
            'weight'        => ['type' => 'boolean', 'default' => false]                      // Shows price weighted values
        ];
    }

    /**
     * Converts the attributes into parameters
     *
     * @param array $attributes The sanitized attributes
     * @return array
     */
    protected static function attributes_to_params( $attributes ) {

        $attributes['price'] = $attributes['price'] ? ($attributes['price_label'] !== '' ? $attributes['price_label'] : __('Get', 'wfr')) : false;
        unset($attributes['price_label']);

        if( $attributes['label'] === '' ) {
            unset($attributes['label']);
        }

        return $attributes;

    }

    /**
     * Initializes our component
     */
    protected function initialize() {

        $this->params   = wp_parse_args( $this->params, [
            'attributes'    => [],      // Limits the display only to the given criteria attributes (use attribute meta keys)
            'categories'    => [],      // Only displays data from these review category ids
            'form'          => false,   // Displays a review selection form (or not)
            'groups'        => [],      // Only show the content from the given groups
            'label'         => __('Select at least 2 items to compare', 'wfr'), // Label that is used for selecting reviews
            'load'          => true,    // Loads the table directly if set to true. Warning! Loads all reviews if a query is not defined.
            'price'         => __('Get', 'wfr'), // Button to the affiliate, set false to hide
            'properties'    => [],      // Limits the display only to the given properties (use property meta keys)
            'query'         => [],      // Arguments to query posts by
            'reviews'       => [],      // Default reviews to load
            'tags'          => [],      // Only displays data from these review tag ids
            'title'         => true,    // Displaces the title of a review within the table
            'view'          => 'tabs',  // We either show 'tabs' or a complete 'table'
            'weight'        => false,   // If values need to be weighted
        ] );

        // Clean up our lists, which may contain whitespace from shortcodes or ajax requests
        foreach( ['categories', 'reviews', 'tags'] as $key ) {
            $this->params[$key] = wfr_parse_id_list($this->params[$key]);
        }

        foreach( ['attributes', 'groups', 'properties'] as $key ) {
            $this->params[$key] = wfr_parse_key_list($this->params[$key]);
        }

        if( ! in_array($this->params['view'], ['tabs', 'table'], true) ) {
            $this->params['view'] = 'tabs';
        }

        $this->template = 'tables';

    }

    /**
     * Receives our properties and data from the database
     */
    protected function format() {

        $this->props['class']           = $this->params['view'];

        foreach( ['form', 'label', 'load', 'title', 'view'] as $param ) {
            $this->props[$param]        = $this->params[$param];
        }

        $this->props['data']            = [];

        foreach( ['attributes', 'categories', 'groups', 'properties', 'tags'] as $key ) {
            $this->props['data'][$key]  = implode(',', $this->params[$key]);
        }

        $this->props['data']['view']    = $this->params['view'];
        $this->props['data']['weight']  = $this->params['weight'] ? '1' : '';

        $this->props['fields']          = $this->fields;
        $this->props['reviews']         = [];

        // Our scripts load the tables for the reviews selected in the form
        if( $this->params['form'] ) {
            wp_enqueue_script( 'wfr-scripts' );
        }

        /**
         * Get our object cache. The cache is invalidated when posts or their meta change.
         */
        if( $this->params['load'] ) {

            $unique = '';

            foreach( ['categories', 'reviews', 'tags', 'attributes', 'properties', 'groups'] as $metric ) {
                if( $this->params[$metric] ) {
                    $unique .= '_' . substr($metric, 0, 2) . implode('_', $this->params[$metric]);
                }
            }

            foreach( ['form', 'price', 'title', 'view', 'weight'] as $setting ) {
                $unique .= '_' . $setting . maybe_serialize($this->params[$setting]);
            }

            if( $this->params['query'] ) {
                $unique .= '_q' . maybe_serialize($this->params['query']);
            }

            // Draft reviews may be visible to logged in users and password protected reviews to visitors who entered the password, so these are cached separately
            $password   = defined('COOKIEHASH') && isset($_COOKIE['wp-postpass_' . COOKIEHASH]) && is_string($_COOKIE['wp-postpass_' . COOKIEHASH]) ? md5($_COOKIE['wp-postpass_' . COOKIEHASH]) : '';
            $cache_key  = 'tables_fields_' . md5( $unique . wp_cache_get_last_changed('posts') . get_locale() . get_current_user_id() . $password );
            $cache      = wp_cache_get( $cache_key, 'wfr' );

            // We have our data cached
            if( $cache ) {
                $this->props['reviews'] = (array) $cache['reviews'];
                $this->props['fields']  = (array) $cache['fields'];
                return;
            }

        }

        /**
         * Load the reviews for which we want to load the fields
         */
        $this->set_reviews();
        $this->props['reviews'] = $this->params['reviews'];

        if( ! $this->params['load'] ) {
            return;
        }

        /**
         * Set our fields
         */
        foreach( $this->params['reviews'] as $review => $properties ) {
            $this->set_custom_fields( (int) $review );
        }

        $this->props['fields'] = $this->fields;

        /**
         * Set our cache
         */
        wp_cache_set( $cache_key, ['reviews' => $this->props['reviews'], 'fields' => $this->props['fields']], 'wfr', DAY_IN_SECONDS );

    }

    /**
     * Gets our reviews based upon table parameters
     */
    private function set_reviews() {

        if( $this->params['reviews'] ) {

            // Only reviews that are visible for the current user can be displayed, such as these requested through ajax
            $reviews = array_filter( $this->params['reviews'], [__CLASS__, 'can_display_review'] );

        } else {

            if( ! $this->params['query'] ) {
                $this->params['query'] = ['fields' => 'ids', 'post_type' => 'reviews', 'posts_per_page' => -1, 'post_status' => 'publish', 'no_found_rows' => true];
            }

            if( $this->params['categories'] ) {
                $this->params['query']['tax_query'][] = ['taxonomy' => 'reviews_category', 'terms' => $this->params['categories']];
            }

            if( $this->params['tags'] ) {
                $this->params['query']['tax_query'][] = ['taxonomy' => 'reviews_tag', 'terms' => $this->params['tags']];
            }

            $reviews = get_posts($this->params['query']);

            // Loads the posts and their meta in a few queries, instead of several queries for each review
            _prime_post_caches( array_map( function($review) { return is_object($review) ? (int) $review->ID : (int) $review; }, (array) $reviews ), false, true );

            // Password protected reviews are not displayed unless the password is entered
            $reviews = array_filter( (array) $reviews, function($review) {
                return self::can_display_review( is_object($review) ? $review->ID : $review );
            } );

        }

        // Rebuilt our array
        $this->params['reviews'] = [];

        if( ! $reviews ) {
            return;
        }

        // Set our array of reviews
        foreach( $reviews as $review ) {

            $review = is_object($review) ? $review->ID : (int) $review;
            $title  = get_the_title($review);
            $image  = '';

            if( $this->params['form'] ) {
                $logo   = rtrim( (string) get_post_meta($review, 'logo', true), ',' );
                $image  = wp_get_attachment_image( $logo ? $logo : get_post_thumbnail_id($review), 'thumbnail', false, ['alt' => $title] );
            }

            $this->params['reviews'][$review] = [
                'image' => $image,
                'link'  => get_the_permalink($review),
                'price' => '',
                'title' => $title
            ];

            // Adds a price button
            if( $this->params['price'] ) {

                $prices = new Prices([
                    'button'        => true,
                    'button_label'  => $this->params['price'],
                    'id'            => $review,
                    'names'         => false,
                    'schema'        => false,
                    'single'        => true
                ]);

                $this->params['reviews'][$review]['price'] = $prices->render(false);

            }
        }

    }

    /**
     * Gets the values for our custom fields and transforms them into an array with labels,
     * so they can be used by components
     *
     * @param   Int   $post The id for the given post
     *
     * @return void
     */
    protected function set_custom_fields( $post ) {

        if( ! $post ) {
            return;
        }

        $criteria = wfr_get_rating_criteria();

        // Default group labels
        $labels = array_merge( ['general' => __('General', 'wfr'), 'properties' => __('Properties', 'wfr')], $criteria );
        $groups = $this->params['groups'] ? $this->params['groups'] : array_merge( ['general', 'properties'], array_keys($criteria) );

        /**
         * Get our default price, price unit and price currency
         */
        $priceCurrency  = get_post_meta($post, 'price_currency', true);
        $priceCurrency  = $priceCurrency ? $priceCurrency : (isset($this->options['review_currency']) ? $this->options['review_currency'] : '');
        $priceUnit      = get_post_meta($post, 'price_unit', true);
        $price          = get_post_meta($post, 'price', true);
        $plans          = get_post_meta($post, 'plans', true);

        foreach( $groups as $group ) {

            if( ! isset($this->fields[$group]) ) {
                $this->fields[$group] = [
                    'label'     => isset($labels[$group]) ? $labels[$group] : '',
                    'fields'    => []
                ];
            }

            /**
             * General groups
             */
            if( $group == 'general' ) {

                $fields = array_merge( ['price' => __('Price', 'wfr'), 'rating' => __('Overall Rating', 'wfr')], $criteria );

                // Loop through our general fields
                foreach( $fields as $fkey => $flabel ) {

                    if( ! isset($this->fields[$group]['fields'][$fkey]) ) {
                        $this->fields[$group]['fields'][$fkey] = [
                            'label'     => $flabel,
                            'values'    => []
                        ];
                    }

                    if( $fkey == 'price' ) {

                        $prices = new Prices([
                            'button'        => true,
                            'button_label'  => $this->params['price'],
                            'id'            => $post,
                            'names'         => false,
                            'schema'        => false,
                            'single'        => true
                        ]);

                        $this->fields[$group]['fields'][$fkey]['values'][$post] = $prices->render(false);

                    } else {

                        $rating = new Rating([
                            'criteria'      => $fkey == 'rating' ? [] : [$fkey],
                            'id'            => $post,
                            'names'         => false,
                            'schema'        => false,
                            'source'        => $fkey == 'rating' ? ['overall'] : ['criteria']
                        ]);

                        $this->fields[$group]['fields'][$fkey]['values'][$post] = $rating->render(false);

                    }

                }

            /**
             * Dynamic groups (properties and criteria)
             */
            } else {

                $gkey = $group == 'properties' ? $group : $group . '_attributes';

                // This group doesn't have any options yet
                if( ! isset($this->options[$gkey]) || ! is_array($this->options[$gkey]) || ! array_filter($this->options[$gkey]) ) {
                    unset($this->fields[$group]);
                    continue;
                }

                foreach( $this->options[$gkey] as $field ) {

                    if( ! isset($field['name'], $field['type']) || ! $field['name'] ) {
                        continue;
                    }

                    $ftype  = $group == 'properties' ? '_property' : '_' . $group . '_attribute';
                    $fkey   = wfr_get_item_key($field, $ftype);

                    // Skip this field if we have custom properties defined
                    if( $gkey == 'properties' && $this->params['properties'] && ! in_array($fkey, $this->params['properties']) ) {
                        continue;
                    }

                    // Skip this field if we have custom criteria attributes defined
                    if( $gkey != 'properties' && $this->params['attributes'] && ! in_array($fkey, $this->params['attributes']) ) {
                        continue;
                    }

                    $meta   = get_post_meta($post, $fkey, true);

                    // This is a repeatable field with multiple items, linked to a plan
                    if( isset($field['repeat']) && $field['repeat'] && is_array($meta) ) {
                        $value      = [];
                        foreach( $meta as $planValueSet ) {

                            if( ! is_array($planValueSet) ) {
                                continue;
                            }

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

                            $planValues = $this->get_field_values( $field, isset($planValueSet['value']) ? $planValueSet['value'] : '', $planPrice );

                            // Only add plans if there is a value
                            if( $planValues ) {
                                $planPrice  = $planPrice ? ' <span class="wfr-fields-price">(' . esc_html($priceCurrency) . esc_html($planPrice) . ' ' . esc_html($priceUnit) . ')</span>' : '';
                                $planName   = $planName ? ' <span class="wfr-fields-plan"> - ' . esc_html($planName) . '</span>' : '';
                                $value[]    = '<span class="wfr-fields-repeatable">' . $planValues . $planName . $planPrice . '</span>';
                            }

                        }
                    } else {
                        $value = $this->get_field_values( $field, $meta, $price );
                    }

                    // Repreatable fields are an array, and are seperated by a line break
                    if( is_array($value) ) {
                        $value = implode( '', array_filter($value) );
                    }

                    if( $value ) {

                        if( ! isset($this->fields[$group]['fields'][$fkey]) ) {
                            $this->fields[$group]['fields'][$fkey] = [
                                'label'     => $field['name'],
                                'values'    => []
                            ];
                        }

                        $this->fields[$group]['fields'][$fkey]['values'][$post] = $value;

                    }

                }

            }

            /**
             * If we don't have any fields for all the groups, unset it
             */
            if( isset($this->fields[$group]) && ! $this->fields[$group]['fields'] ) {
                unset($this->fields[$group]);
            }

        }

    }

    /**
     * Retrieves the values of a given field
     *
     * @param array     $field      The field attributes of a saved field
     * @param mixed     $meta       The saved metavalues for a given field
     * @param mixed     $price      The price for the given field
     *
     * @return string   $value      The formatted (and escaped) value
     */
    private function get_field_values( $field, $meta, $price = false ) {

        switch( $field['type'] ) {
            case 'input':
            case 'number':
            case 'textarea':

                if( ! is_scalar($meta) ) {
                    return '';
                }

                $value = esc_html($meta);

                if( $this->params['weight'] && is_numeric($meta) && is_numeric($price) && floatval($price) && isset($field['weighted']) && $field['weighted'] ) {
                    $value .= '<span class="wfr-fields-weighted"> / ' . esc_html( round(floatval($meta/$price), 2) ) . ' ' . esc_html__('(weighted)', 'wfr') . '</span>';
                }

                break;
            case 'checkbox':
            case 'select':
                $value  = [];
                $values = isset($field['values']) ? array_filter( explode(',', $field['values']) ) : [];

                foreach( $values as $choice ) {

                    $identifier     = sanitize_key($choice);

                    // If a key value is seperated through a colon, we have to find the label and the value
                    if( strpos($choice, ':') ) {
                        $divide     = explode(':', $choice, 2);
                        $identifier = sanitize_text_field($divide[0]);
                        $choice     = $divide[1];
                    }

                    // If multiple options are checked, or if just a single option is selected
                    if( (is_array($meta) && isset($meta[$identifier]) && $meta[$identifier] == true) || (is_scalar($meta) && $meta !== '' && $identifier == $meta) ) {
                        $value[] = esc_html( trim($choice) );
                    }
                }

                // Array values are comma seperated
                $value = implode( ', ', $value );

                break;
            default:
                $value = '';
        }

        return $value;

    }

}
