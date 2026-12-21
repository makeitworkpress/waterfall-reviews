<?php
/**
 * Our basic configurations, which inject our configurations inside the parent theme
 */
defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

/**
 * Global configuration
 */
$configurations = [
    'elementor' => [
        'Waterfall_Reviews\Views\Elementor\Charts',
        'Waterfall_Reviews\Views\Elementor\Filter',
        'Waterfall_Reviews\Views\Elementor\Prices',
        'Waterfall_Reviews\Views\Elementor\Rating',
        'Waterfall_Reviews\Views\Elementor\Reviews',
        'Waterfall_Reviews\Views\Elementor\Summary',
        'Waterfall_Reviews\Views\Elementor\Tables'
    ],
    /**
     * The keys are unique to this plugin, because the theme merges the keyed enqueue entries of all extensions
     */
    'enqueue'   => [
        'wfr-style'     => ['handle' => 'wfr-style', 'src' => WFR_URI . 'assets/css/waterfall-reviews.min.css', 'ver' => WFR_VERSION],
        'wfr-chart'     => ['handle' => 'wfr-chart', 'src' => WFR_URI . 'assets/js/vendor/chart.min.js', 'action' => 'register', 'ver' => WFR_VERSION],
        'wfr-admin'     => ['handle' => 'wfr-admin', 'src' => WFR_URI . 'assets/js/wfr-admin.min.js', 'context' => 'admin', 'ver' => WFR_VERSION],
        'wfr-scripts'   => [
            'handle'    => 'wfr-scripts',
            'src'       => WFR_URI . 'assets/js/waterfall-reviews.min.js',
            'ver'       => WFR_VERSION,
            'name'      => 'wfr',
            'localize'  => [
                'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
                'debug'     => WP_DEBUG,
                'nonce'     => wp_create_nonce( 'we-love-good-reviews' )
            ]
        ]
    ],
    'register' => [
        'post_types' => [
            [
                'name'      => 'reviews',
                'plural'    => __( 'Reviews', 'wfr' ),
                'singular'  => __( 'Review', 'wfr' ),
                'args'      => [
                    'menu_icon'     => 'dashicons-star-filled',
                    'has_archive'   => true,
                    'show_in_rest'  => true,
                    'supports'      => ['author', 'comments', 'editor', 'thumbnail', 'title', 'custom-fields'],
                    'rewrite'       => ['slug' => _x('reviews', 'Reviews Slug', 'wfr'), 'with_front' => false]
                ]
            ]
        ],
        'taxonomies' => [
            [
                'name'      => 'reviews_category',
                'object'    => 'reviews',
                'plural'    => __( 'Categories', 'wfr' ),
                'singular'  => __( 'Category', 'wfr' ),
                'args'      => [
                    'has_archive'       => true,
                    'hierarchical'      => true,
                    'rewrite'           => [
                        'hierarchical'  => true,
                        'slug'          => _x('reviews/category', 'Reviews Category Slug', 'wfr'),
                        'with_front'    => false
                    ],
                    'show_admin_column' => true,
                    'show_in_rest'      => true
                ]
            ],
            [
                'name'      => 'reviews_tag',
                'object'    => 'reviews',
                'plural'    => __( 'Tags', 'wfr' ),
                'singular'  => __( 'tag', 'wfr' ),
                'args'      => [
                    'has_archive'       => false,
                    'hierarchical'      => false,
                    'rewrite'           => [
                        'hierarchical'  => false,
                        'slug'          => _x('reviews/tag', 'Reviews Tag Slug', 'wfr'),
                        'with_front'    => false
                    ],
                    'show_admin_column' => true,
                    'show_in_rest'      => true
                ]
            ]
        ],
        'widgets' => [
            'Waterfall_Reviews\Views\Widgets\Filter',
            'Waterfall_Reviews\Views\Widgets\Prices',
            'Waterfall_Reviews\Views\Widgets\Similar'
        ]
    ]
];
