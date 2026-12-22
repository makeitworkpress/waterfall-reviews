<?php
/**
 * The reviews components initializes our list display of reviews and
 * formats all data to be displayed in the template.
 */
namespace Waterfall_Reviews\Views\Components;
use MakeitWorkPress\WP_Components as WP_Components;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Reviews extends Component {

    /**
     * The block settings
     * @access public
     */
    public static $block = [
        'title'         => 'Reviews',
        'description'   => 'Displays a grid or list of reviews.',
        'icon'          => 'star-filled',
        'keywords'      => ['reviews', 'grid', 'list', 'posts']
    ];

    /**
     * Contains our reviews
     * @access public
     */
    public $reviews = [];

    /**
     * Contains our arguments used for rendering the posts
     * @access public
     */
    public $arguments;

    /**
     * The parts of the block that can be styled, see Component::get_parts()
     *
     * @return array The parts
     */
    public static function get_parts() {
        return self::list_parts() + [
            'rating'        => self::part( __('Rating', 'wfr'), '.wfr-rating-display .fa, .wfr-rating-display strong, .wfr-rating-display', self::PART_TEXT ),
            'rating-bars'   => self::part( __('Rating Bars', 'wfr'), '.wfr-rating-bars span', ['background', 'border'] ),
            'summary'       => self::part( __('Summary', 'wfr'), '.wfr-item-summary', self::PART_TEXT ),
            'prices'        => self::part( __('Prices', 'wfr'), '.wfr-price', self::PART_TEXT ),
            'price-numbers' => self::part( __('Price Numbers', 'wfr'), '.wfr-price-number', self::PART_TEXT )
        ] + self::button_parts( 'price-button', __('Price Buttons', 'wfr'), '.wfr-prices .atom-button' );
    }

    /**
     * The attributes for blocks, widgets and the shortcode. These are converted into the parameters of the component.
     *
     * @return array
     */
    public static function get_atts() {
        return [
            // Query
            'inherit'       => ['type' => 'boolean', 'default' => false],                         // Uses the main query on review archives, such as in the archive templates of the site editor
            'number'        => ['type' => 'integer', 'default' => 3, 'min' => 1, 'max' => 100],
            'offset'        => ['type' => 'integer', 'default' => 0, 'min' => 0],
            'sort'          => ['type' => 'string', 'default' => 'date_desc', 'enum' => array_keys( wfr_get_sorting_arguments() )],
            'categories'    => ['type' => 'array', 'default' => [], 'items' => 'integer'],
            'tags'          => ['type' => 'array', 'default' => [], 'items' => 'integer'],
            'include'       => ['type' => 'array', 'default' => [], 'items' => 'integer'],
            'exclude'       => ['type' => 'array', 'default' => [], 'items' => 'integer'],
            'pagination'    => ['type' => 'boolean', 'default' => false],
            // Display
            'view'          => ['type' => 'string', 'default' => 'grid', 'format' => 'key'],      // See wf_get_grid_options()
            'grid'          => ['type' => 'string', 'default' => 'third', 'format' => 'key'],     // See wf_get_column_options()
            'title'         => ['type' => 'string', 'default' => 'h3', 'enum' => ['h2', 'h3', 'h4', 'h5']],
            'height'        => ['type' => 'integer', 'default' => 0, 'min' => 0, 'max' => 2000], // Minimum height in pixels
            'target'        => ['type' => 'string', 'default' => 'wfr-reviews-component', 'format' => 'key'], // The id a filter can target
            // Elements
            'button'        => ['type' => 'string', 'default' => ''],                             // Button label, the button is hidden if empty
            'excerpt'       => ['type' => 'boolean', 'default' => false],
            'price'         => ['type' => 'boolean', 'default' => true],
            'price_button'  => ['type' => 'string', 'default' => ''],                             // Price button label, the button is hidden if empty
            'rating'        => ['type' => 'boolean', 'default' => true],
            'summary'       => ['type' => 'boolean', 'default' => false],
            // Image
            'image'         => ['type' => 'boolean', 'default' => true],
            'featured'      => ['type' => 'string', 'default' => 'standard', 'enum' => ['standard', 'logo']],
            'image_enlarge' => ['type' => 'boolean', 'default' => true],
            'image_float'   => ['type' => 'string', 'default' => 'none', 'format' => 'key'],      // See wf_get_float_options()
            'image_size'    => ['type' => 'string', 'default' => 'square-ld', 'format' => 'key']  // See wf_get_image_sizes()
        ];
    }

    /**
     * Converts the flat attributes from blocks, widgets and shortcodes into the parameters of the component
     *
     * @param array $attributes The sanitized attributes
     * @return array The parameters
     */
    protected static function attributes_to_params( $attributes ) {

        $a      = $attributes;
        $target = $a['target'] ? $a['target'] : 'wfr-reviews-component';

        $args   = [
            // The settings are used by filters targeting these reviews, so filtered results keep the same display. These are sanitized again by the filter.
            'attributes'        => ['class' => 'wfr-reviews-component', 'data' => ['id' => $target, 'settings' => (string) wp_json_encode($a)]],
            'button'            => $a['button'] !== '',
            'button_label'      => $a['button'],
            'post_properties'   => [
                'content_atoms' => $a['excerpt'] ? ['content' => ['atom' => 'content', 'properties' => ['type' => 'excerpt']]] : [],
                'grid'          => $a['grid'],
                'header_atoms'  => [
                    'title'     => [
                        'atom'          => 'title',
                        'properties'    => ['attributes' => ['class' => 'entry-title'], 'tag' => $a['title'], 'link' => 'post']
                    ]
                ],
                // False instead of an empty array, as empty arrays are merged with the defaults
                'image'         => $a['image'] ? [
                    'attributes'    => ['class' => 'entry-image'],
                    'enlarge'       => $a['image_enlarge'],
                    'float'         => $a['image_float'],
                    'link'          => 'post',
                    'size'          => $a['image_size'] ? $a['image_size'] : 'square-ld'
                ] : false
            ],
            'featured'          => $a['featured'],
            'pagination'        => $a['pagination'] ? ['type' => 'numbers'] : false,
            'price'             => $a['price'],
            'price_button'      => $a['price_button'],
            'rating'            => $a['rating'],
            'summary'           => $a['summary'],
            'query_args'        => [
                'posts_per_page'    => $a['number']
            ],
            'view'              => $a['view']
        ];

        /**
         * An offset overrides the paged argument in WP_Query, so it is only set when needed.
         * With pagination, the offset is applied to every page.
         */
        if( $a['offset'] > 0 ) {
            $paged = $a['pagination'] ? self::get_current_page() : 1;
            $args['query_args']['offset'] = $a['offset'] + ($paged - 1) * $a['number'];
            $args['query_args']['wfr_offset'] = $a['offset']; // Corrects the number of pages, see wfr_offset_found_posts()
        }

        if( $a['height'] ) {
            $args['post_properties']['attributes']['style'] = ['min-height' => $a['height'] . 'px'];
        }

        if( $a['categories'] ) {
            $args['query_args']['tax_query'][]  = ['taxonomy' => 'reviews_category', 'terms' => $a['categories']];
        }

        if( $a['tags'] ) {
            $args['query_args']['tax_query'][]  = ['taxonomy' => 'reviews_tag', 'terms' => $a['tags']];
        }

        if( $a['exclude'] ) {
            $args['query_args']['post__not_in'] = $a['exclude'];
        }

        if( $a['include'] ) {
            $args['query_args']['post__in']     = $a['include'];
        }

        if( $a['sort'] ) {
            $args['query_args']                 = wfr_sorting_arguments( $args['query_args'], $a['sort'] );
        }

        // On review archives, the reviews of the main query are displayed, with its pagination
        if( $a['inherit'] && self::is_reviews_archive() ) {
            $args['query']                      = $GLOBALS['wp_query'];
            $args['query_args']                 = [];
            $args['pagination']                 = ['type' => 'numbers'];
        }

        return $args;

    }

    /**
     * Whether the main query displays reviews, such as the review archive and the archives of review categories and tags.
     * Previews in the block editor and the filter of reviews don't have such a query.
     *
     * @return bool
     */
    public static function is_reviews_archive() {
        if( wp_doing_ajax() || ( defined('REST_REQUEST') && REST_REQUEST ) || ! isset($GLOBALS['wp_query']) || ! $GLOBALS['wp_query'] instanceof \WP_Query ) {
            return false;
        }

        return is_post_type_archive('reviews') || is_tax( ['reviews_category', 'reviews_tag'] );
    }

    /**
     * Returns the current page number, as used by the pagination of the posts molecule
     *
     * @return int The current page
     */
    public static function get_current_page() {
        return max( 1, absint(get_query_var('paged')) );
    }

    /**
     * Returns the parameters for the reviews component from flat settings, such as used by shortcodes and widgets
     *
     * @param array $settings The settings, as defined in get_atts()
     * @return array The parameters for the component
     */
    public static function settings_to_params( $settings ) {
        return static::attributes_to_params( static::sanitize_attributes($settings) );
    }

    /**
     * Set up our parameters
     */
    protected function initialize() {

        /**
         * Reviews are described as JSON-LD on single reviews by Views\Schema. Lists of reviews are described by the posts molecule
         * of WP Components, as a list (ItemList) of the reviews in the JSON-LD of the page, unless structured data is disabled for reviews.
         */
        $no_schema  = isset($this->options['scheme_post_types_disable']) && is_array($this->options['scheme_post_types_disable']) ? $this->options['scheme_post_types_disable'] : [];
        $schema     = ! in_array( 'reviews', $no_schema, true );

        // Our default parameters
        $this->params   = WP_Components\Build::multi_parse_args( $this->params, [
            'ajax'              => true,
            'attributes'        => [
                'class'         => 'wfr-reviews-component',
                'data'          => ['id' => 'wfr-reviews-component']
            ],
            'none'              => isset($this->layout['reviews_archive_content_none']) && $this->layout['reviews_archive_content_none'] ? $this->layout['reviews_archive_content_none'] : __('No reviews found.', 'wfr'),
            'post_properties'   => [
                'attributes'    => [
                    'style'     => ['min-height' => isset($this->layout['reviews_archive_content_height']) && $this->layout['reviews_archive_content_height'] ? $this->layout['reviews_archive_content_height'] . 'px;' : '']

                ],
                'content_atoms' => isset($this->layout['reviews_archive_content_content']) && $this->layout['reviews_archive_content_content'] == 'excerpt' ? ['content' => ['atom' => 'content', 'properties' => ['type' => 'excerpt']]] : [],
                'footer_atoms'  => [],
                'grid'          => isset($this->layout['reviews_archive_content_columns']) && $this->layout['reviews_archive_content_columns'] ? $this->layout['reviews_archive_content_columns'] : 'third',
                'header_atoms'  => [
                    'title'     => ['atom' => 'title', 'properties' => ['attributes' => ['class' => 'entry-title'], 'tag' => 'h2', 'link' => 'post']]
                ],
                'image'         => [
                    'attributes' => [
                        'class' => 'entry-image'
                    ],
                    'enlarge'   => isset($this->layout['reviews_archive_content_image_enlarge']) && $this->layout['reviews_archive_content_image_enlarge'] ? true : false,
                    'float'     => isset($this->layout['reviews_archive_content_image_float']) && $this->layout['reviews_archive_content_image_float'] ? $this->layout['reviews_archive_content_image_float'] : 'none',
                    'lazyload'  => isset($this->options['optimize']['lazyLoad']) && $this->options['optimize']['lazyLoad'] ? true : false,
                    'link'      => 'post',
                    'size'      => isset($this->layout['reviews_archive_content_image']) && $this->layout['reviews_archive_content_image'] ? $this->layout['reviews_archive_content_image'] : 'square-ld'
                ],
                'logo'      => isset($this->customizer['logo']) && is_numeric( $this->customizer['logo'] ) ? wp_get_attachment_image_url( $this->customizer['logo'], 'full' ) : ''
            ],
            'button'        => isset($this->layout['reviews_archive_content_button']) && $this->layout['reviews_archive_content_button'] ? true : false,  // Displays a button to the post
            'button_label'  => isset($this->layout['reviews_archive_content_button']) && $this->layout['reviews_archive_content_button'] ? $this->layout['reviews_archive_content_button'] : '',                 // Text for this button
            'featured'      => isset($this->layout['reviews_archive_content_featured']) && $this->layout['reviews_archive_content_featured'] ? $this->layout['reviews_archive_content_featured'] : 'standard',   // Determines were we get our featured image from, either the custom meta field for the logo or featured image. Supports 'logo' or 'standard'.
            'grid_gap'      => isset($this->layout['reviews_archive_content_gap']) && $this->layout['reviews_archive_content_gap'] ? $this->layout['reviews_archive_content_gap'] : 'default',
            'pagination'    => ['type' => 'numbers'],                                           // Displays pagination
            'price'         => isset($this->layout['reviews_archive_content_price']) && $this->layout['reviews_archive_content_price'] ? true : false,   // Displays the price
            'price_button'  => isset($this->layout['reviews_archive_content_price_button']) && $this->layout['reviews_archive_content_price_button'] ? $this->layout['reviews_archive_content_price_button'] : '',           // Displays the button to one supplier
            'rating'        => isset($this->layout['reviews_archive_content_rating']) && $this->layout['reviews_archive_content_rating'] ? true : false,                                                  // Displays the rating within a review
            'schema'        => $schema,   // Adds the reviews as a list to the structured data (JSON-LD) of the page
            'summary'       => isset($this->layout['reviews_archive_content_summary']) && $this->layout['reviews_archive_content_summary'] ? true : false,                                                 // Adds the summary of our review
            'query'         => '',
            'query_args'     => [
                'post_status'   => 'publish',
                'post_type'     => 'reviews',
                'fields'        => 'ids'
            ],
            'view'          => isset($this->layout['reviews_archive_content_style']) && $this->layout['reviews_archive_content_style'] ? $this->layout['reviews_archive_content_style'] : 'grid',        // Accepts our review style, either list, magazine or grid
        ] );

        // These settings my spill over from the general settings in Waterfall and need to be redeclared here because of the filter order
        if (isset($this->layout['reviews_archive_content_meta_author']) && $this->layout['reviews_archive_content_meta_author'] && ! isset($this->params['post_properties']['header_atoms']['author']) ) {
            $this->params['post_properties']['header_atoms']['author'] = [
                'atom'          => 'author',
                'properties'    => [
                    'attributes'    => ['class' => 'entry-author'],
                    'description'   => false,
                    'imageFloat'    => 'left',
                    'schema'        => $schema,
                ]
            ];

            if( ! isset($this->layout['reviews_archive_content_meta_avatar']) || ! $this->layout['reviews_archive_content_meta_avatar'] ) {
                $this->params['post_properties']['header_atoms']['author']['properties']['avatar'] = false;
            }
        }

        if (isset($this->layout['reviews_archive_content_meta_date']) && $this->layout['reviews_archive_content_meta_date'] && ! isset($this->params['post_properties']['header_atoms']['date'])) {
            $this->params['post_properties']['header_atoms']['date'] = [
                'atom'              => 'date',
                'properties'        => [
                    'attributes'    => ['class' => 'entry-time'],
                    'schema'        => $schema
                ]
            ];
        }

        if (isset($this->layout['reviews_archive_content_type']) && $this->layout['reviews_archive_content_type'] && ! isset($this->params['post_properties']['header_atoms']['type'])) {
            $this->params['post_properties']['header_atoms']['type'] = [
                'atom'          => 'type',
                'properties'    => ['attributes' => ['class' => 'entry-meta']]
            ];
        }

        // We are using WP_Components to display our posts
        $this->template = false;

    }

    /**
     * Queries and formats our data
     */
    protected function format() {

        // Custom image
        if( $this->params['featured'] == 'logo' && is_array($this->params['post_properties']['image']) && $this->params['post_properties']['image'] ) {
            $this->params['post_properties']['image']['image'] = 'logo'; // Looks for the image under the media meta key
        }

        // Adds the price
        if( $this->params['price'] ) {
            $this->params['post_properties']['footer_atoms']['price'] = [
                'atom'          => 'callback',
                'properties'    => ['callback' => [$this, 'price']]
            ];
        }

        // Adds our button, linking to the review
        if( $this->params['button'] ) {

            $this->params['post_properties']['footer_atoms']['button'] = [
                'atom'          => 'button',
                'properties'    => [
                    'background'    => 'light',
                    'icon_after'    => isset($this->layout['reviews_archive_content_button_icon']) && $this->layout['reviews_archive_content_button_icon'] ? 'angle-right' : '',
                    'icon_visible'  => 'hover',
                    'label'         => $this->params['button_label'],
                    'size'          => 'small'
                ]
            ];

        }

        // Adds the rating component
        if( $this->params['rating'] ) {
            $this->params['post_properties']['header_atoms']['rating'] = [
                'atom'          => 'callback',
                'properties'    => ['callback' => [$this, 'rating']]
            ];
        }

        // Adds our summary
        if( $this->params['summary'] ) {
            $this->params['post_properties']['content_atoms']['summary'] = [
                'atom'          => 'callback',
                'properties'    => ['callback' => [$this, 'summary']]
            ];
        }

    }

    /**
     * Instead of using a custom template, we use the WP_Components library for generating posts
     *
     * @param boolean $render If we echo the value instead of returning
     */
    public function render( $render = true ) {

        if( $render ) {
            WP_Components\Build::molecule('posts', $this->params, $render );
        } else {
            return (string) WP_Components\Build::molecule('posts', $this->params, $render );
        }

    }

    /**
     * Renders our prices
     */
    public function price() {

        // The data of password protected reviews is only shown after entering the password
        if( post_password_required() ) {
            return;
        }

        $prices = new Prices([
            'button'        => $this->params['price_button'] ? true : false,
            'button_label'  => $this->params['price_button'],
            'names'         => false,
            'single'        => true
        ]);
        $prices->render();
    }

    /**
     * Renders our summary
     */
    public function summary() {

        // The data of password protected reviews is only shown after entering the password
        if( post_password_required() ) {
            return;
        }

        WP_Components\Build::atom( 'meta', [
            'attributes'  => ['class' => 'wfr-item-summary'],
            'key'         => 'summary',
        ] );

    }

    /**
     * Renders our rating
     */
    public function rating() {

        if( post_password_required() ) {
            return;
        }

        $rating = new Rating(['names' => false]);
        $rating->render();
    }

}
