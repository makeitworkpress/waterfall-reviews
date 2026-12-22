<?php
/**
 * Displays a filter form for filtering reviews. It filters the reviews component with the data-id equal to the target.
 */
namespace Waterfall_Reviews\Views\Components;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Filter extends Component {

    /**
     * The block settings
     * @access public
     */
    public static $block = [
        'title'         => 'Reviews Filter',
        'description'   => 'Displays a filter for a list of reviews on the same page.',
        'icon'          => 'filter',
        'keywords'      => ['filter', 'search', 'sort', 'reviews']
    ];

    /**
     * The parts of the block that can be styled, see Component::get_parts()
     *
     * @return array The parts
     */
    public static function get_parts() {
        return [
            'fields'        => self::part( __('Fields', 'wfr'), '.wfr-filter-field', self::PART_BOX ),
            'labels'        => self::part( __('Labels', 'wfr'), '.wfr-filter-field label', self::PART_TEXT ),
            'inputs'        => self::part( __('Inputs', 'wfr'), '.wfr-filter-field select, .wfr-filter-field input:not([type=range])', self::PART_BUTTON ),
            'range'         => self::part( __('Rating Slider', 'wfr'), '.wfr-filter-field input[type=range]', ['color'] ) + ['properties' => ['color' => 'accent-color']],
            'range-value'   => self::part( __('Rating Value', 'wfr'), '.wfr-range-value, .wfr-filter-rating .fa', self::PART_TEXT )
        ] + self::button_parts( 'button', __('Button', 'wfr'), '.wfr-filter input[type=submit]' );
    }

    /**
     * The attributes for blocks and widgets
     *
     * @return array
     */
    public static function get_atts() {
        return [
            'category'          => ['type' => 'integer', 'default' => 0, 'min' => 0],                                     // Only filters within this review category
            'target'            => ['type' => 'string', 'default' => 'wfr-reviews-component', 'format' => 'key'],        // The Reviews Target ID of the reviews to filter
            'instant'           => ['type' => 'boolean', 'default' => true],
            'label'             => ['type' => 'string', 'default' => ''],
            'price'             => ['type' => 'boolean', 'default' => true],
            'price_label'       => ['type' => 'string', 'default' => ''],
            'rating'            => ['type' => 'boolean', 'default' => true],
            'rating_label'      => ['type' => 'string', 'default' => ''],
            'search'            => ['type' => 'boolean', 'default' => true],
            'search_label'      => ['type' => 'string', 'default' => ''],
            'search_placeholder'=> ['type' => 'string', 'default' => ''],
            'sort'              => ['type' => 'boolean', 'default' => true],
            'sort_label'        => ['type' => 'string', 'default' => ''],
            'taxonomy'          => ['type' => 'boolean', 'default' => true],
            'taxonomy_label'    => ['type' => 'string', 'default' => '']
        ];
    }

    /**
     * Converts the attributes into parameters
     *
     * @param array $attributes The sanitized attributes
     * @return array
     */
    protected static function attributes_to_params( $attributes ) {

        // Empty labels fall back to the defaults
        foreach( ['label', 'price_label', 'rating_label', 'search_label', 'sort_label', 'taxonomy_label'] as $label ) {
            if( $attributes[$label] === '' ) {
                unset($attributes[$label]);
            }
        }

        $attributes['searchPlaceholder'] = $attributes['search_placeholder'];
        unset($attributes['search_placeholder']);

        if( ! $attributes['target'] ) {
            $attributes['target'] = 'wfr-reviews-component';
        }

        return $attributes;

    }

    protected function initialize() {
        $this->params = wp_parse_args( $this->params, [
            'category'          => 0,                       // If a certain category is preloaded within the filter - thus, only results from this category are loaded
            'label'             => __('Filter', 'wfr'),     // The label for the filter button
            'instant'           => true,                    // If the filter is instant (without a button)
            'price'             => true,                    // If a price filter field should be added
            'price_label'       => __('Price', 'wfr'),
            'rating'            => true,                    // If a rating filter field should be added
            'rating_label'      => __('Rating', 'wfr'),
            'rating_min'        => 1,
            'search'            => true,                    // If a sort field should be added
            'search_label'      => __('Search for', 'wfr'),
            'searchPlaceholder' => '',                      // The placeholder for the search field
            'sort'              => true,                    // If a sort field should be added
            'sort_label'        => __('Sort by', 'wfr'),
            'target'            => 'wfr-reviews-component', // Default target data-id
            'taxonomy'          => true,                    // If a taxonomy (reviews_category) filter field should be added
            'taxonomy_label'    => __('Category', 'wfr')
        ] );

        $this->template = 'filter';
    }

    /**
     * Define the properties
     */
    protected function format() {

        $this->props                = $this->params;
        $this->props['id']          = wp_unique_id('wfr-filter-');
        $this->props['priceMax']    = '';
        $this->props['ratingMax']   = wfr_get_rating_maximum();
        $this->props['ratingStyle'] = isset($this->options['rating_style']) ? $this->options['rating_style'] : '';
        $this->props['sortOptions'] = [];
        $this->props['terms']       = [];

        // Our price
        if( $this->params['price'] ) {
            $maxima = get_option( 'wfr_review_maxima' );

            if( isset($maxima['price']) ) {
                $this->props['priceMax']    = $maxima['price'];
            }

        }

        // Sorting options, including the visitor rating sorts if visitor ratings are enabled
        if( $this->params['sort'] ) {
            $this->props['sortOptions'] = wfr_get_sort_options(false);
        }

        if( $this->params['taxonomy'] ) {
            $terms                          = get_terms( ['fields' => 'id=>name', 'parent' => intval($this->params['category']), 'taxonomy' => 'reviews_category'] );
            $this->props['terms']           = is_array($terms) ? $terms : [];
        }

        // Our scripts filter the reviews and handle the rating slider
        wp_enqueue_script( 'wfr-scripts' );

    }

}
