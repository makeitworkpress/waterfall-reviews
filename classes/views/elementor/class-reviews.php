<?php
/**
 * Elementor widget for displaying a grid or list of reviews
 */
namespace Waterfall_Reviews\Views\Elementor;
use Elementor as Elementor;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Reviews extends Widget {

    /**
     * The component rendered by this widget
     * @access protected
     */
    protected static $component = 'Waterfall_Reviews\Views\Components\Reviews';

	/**
	 * Retrieves the name for the widget
	 *
	 * @return string Widget name
	 */
	public function get_name() {
		return 'wfr-reviews-elementor';
	}

	/**
	 * Set the custom title for the widget
	 *
	 * @return string Widget title
	 */
	public function get_title() {
		return __( 'Reviews', 'wfr' );
    }
    
    /**
	 * Name for the icon used
	 *
	 * @return string Widget icon
     */
	public function get_icon() {
		return 'eicon-gallery-grid';
	}

    
    
	/**
	 * Registers the custom widget controls. 
	 */
	protected function register_controls() {

        /**
         * Our general settings
         */
        $this->start_controls_section( 
            'section_general',
            [
                'label' => esc_html__( 'Display', 'wfr' ),
            ]
		);
		
		$this->add_control(
			'title_tag',
			[
				'label'     => __( 'Headings Tag', 'wfr' ),
				'type'      => Elementor\Controls_Manager::SELECT,
				'default'   => 'h4',
				'options'   => [
					'h2' => __('H2', 'wfr'),
					'h3' => __('H3', 'wfr'),
					'h4' => __('H4', 'wfr'),
					'h5' => __('H5', 'wfr')
				]
			]
		); 		

		$this->add_control(
			'view',
			[
				'label'     => __( 'Display Type', 'wfr' ),
				'type'      => Elementor\Controls_Manager::SELECT,
				'default'   => 'list',
				'options'   => wf_get_grid_options()
			]
		); 
		
		$this->add_control(
			'grid',
			[
				'label'     => __( 'Grid Columns', 'wfr' ),
				'type'      => Elementor\Controls_Manager::SELECT,
				'default'   => 'third',
				'options'   => wf_get_column_options()
			]
		);

		$this->add_control(
			'target',
			[
				'label'     	=> __( 'Target ID', 'wfr' ),
				'description'   => __( 'A Reviews Filter widget with the same Target ID filters these reviews.', 'wfr' ),
				'type'      	=> Elementor\Controls_Manager::TEXT,
				'default'   	=> 'wfr-reviews-component',
			]
		);

        $this->end_controls_section();		

        /**
         * Elements
         */
        $this->start_controls_section( 
            'section_elements',
            [
                'label' => esc_html__( 'Elements', 'wfr' ),
            ]
		);
		
		$this->add_control(
			'button',
			[
				'label'     	=> __( 'Button Text', 'wfr' ),
				'description'   => __( 'Button text for the button linking to the review. Leave empty to disable the button.', 'wfr' ),
				'type'      	=> Elementor\Controls_Manager::TEXT,
				'default'   	=> '',
			]
		); 
		
		$this->add_control(
			'excerpt',
			[
				'label'     	=> __( 'Show Excerpt', 'wfr' ),
				'description'   => __( 'Displays the excerpt in each item.', 'wfr' ),
				'type'      	=> Elementor\Controls_Manager::SWITCHER,
				'default'   	=> 'no',
				'label_on'  	=> __( 'Yes', 'wfr' ),
				'label_off' 	=> __( 'No', 'wfr' ),
			]
		);	
		
		$this->add_control(
			'price',
			[
				'label'     	=> __( 'Show Price', 'wfr' ),
				'type'      	=> Elementor\Controls_Manager::SWITCHER,
				'default'   	=> 'yes',
				'label_on'  	=> __( 'Yes', 'wfr' ),
				'label_off' 	=> __( 'No', 'wfr' ),
			]
		);

		$this->add_control(
			'price_button',
			[
				'label'     	=> __( 'Price Button Text', 'wfr' ),
				'description'   => __( 'Button text for the button linking to first vendor of the reviewed item. Leave empty to disable this button.', 'wfr' ),
				'type'      	=> Elementor\Controls_Manager::TEXT,
				'default'   	=> '',
			]
		); 		
		
		$this->add_control(
			'rating',
			[
				'label'     	=> __( 'Show Ratings', 'wfr' ),
				'description'   => __( 'Displays the overall rating of the review within each item.', 'wfr' ),
				'type'      	=> Elementor\Controls_Manager::SWITCHER,
				'default'   	=> 'yes',
				'label_on'  	=> __( 'Yes', 'wfr' ),
				'label_off' 	=> __( 'No', 'wfr' ),
			]
		);
		
		$this->add_control(
			'summary',
			[
				'label'     	=> __( 'Show Summary', 'wfr' ),
				'description'   => __( 'Displays the review summary within each item.', 'wfr' ),
				'type'      	=> Elementor\Controls_Manager::SWITCHER,
				'default'   	=> 'no',
				'label_on'  	=> __( 'Yes', 'wfr' ),
				'label_off' 	=> __( 'No', 'wfr' ),
			]
        );		
        
        $this->end_controls_section();

        /**
         * Image Controls
         */
        $this->start_controls_section( 
            'section_image',
            [
                'label' => esc_html__( 'Image', 'wfr' ),
            ]
        );

		$this->add_control(
			'image',
			[
				'label'     => __( 'Show Image', 'wfr' ),
				'type'      => Elementor\Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'label_on'  => __( 'Show', 'wfr' ),
				'label_off' => __( 'Hide', 'wfr' ),
			]
        ); 
        
		$this->add_control(
			'image_featured',
			[
				'label'     => __( 'Image Source', 'wfr' ),
				'type'      => Elementor\Controls_Manager::SELECT,
				'default'   => 'standard',
				'options'   => [
                    'standard'  => __( 'Standard Featured Image', 'wfr' ),
                    'logo'      => __( 'Image from Logo in Media', 'wfr' )
                ]
			]
        );
   
		$this->add_control(
			'image_enlarge',
			[
				'label'     => __( 'Enlarge on Hover', 'wfr' ),
				'type'      => Elementor\Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'label_on'  => __( 'Yes', 'wfr' ),
				'label_off' => __( 'No', 'wfr' ),
			]
        );          
        
		$this->add_control(
			'image_float',
			[
				'label'     => __( 'Image Float', 'wfr' ),
				'type'      => Elementor\Controls_Manager::SELECT,
				'default'   => 'none',
				'options'   => wf_get_float_options()
			]
        ); 
        
		$this->add_group_control(
			Elementor\Group_Control_Image_Size::get_type(),
			[
				'name'    => 'image_size', // Actually its `image_size`.
				'default' => 'square-ld',
			]
		);        
        
		$this->end_controls_section();        
		
		/**
		 * Our query
		 */
		$this->start_controls_section( 
			'section_query',
			[
				'label' => esc_html__( 'Query', 'wfr' ),
			]
		);
		
		$this->add_control(
			'number',
			[
				'label'     	=> __('Number of Reviews to Display', 'wfr'),
				'type'      	=> Elementor\Controls_Manager::NUMBER,
				'default'   	=> 3,
				'min'   		=> 0
			]
		);

		$this->add_control(
			'offset',
			[
				'label'     	=> __('Reviews Offset', 'wfr'),
				'description'   => __('The offset is the number of reviews skipped at the beginning of the list.', 'wfr'),
				'type'      	=> Elementor\Controls_Manager::NUMBER,
				'default'   	=> 0,
				'min'   		=> 0
			]
		);

		$reviews = self::get_review_options();

		if( $reviews ) {
			foreach( ['exclude' => __('Exclude', 'wfr'), 'include' => __('Include', 'wfr')] as $key => $label ) {
				$this->add_control(
					$key,
					[
						'label'     	=> sprintf( __('Reviews to %s', 'wfr'), $label ),
						'type'      	=> Elementor\Controls_Manager::SELECT2,
						'default'   	=> '',
						'multiple'		=> true,
						'options'		=> $reviews
					]
				);
			}
		}

		// Sorting
		$sorts = wfr_get_sort_options();

		$this->add_control(
			'sort',
			[
				'label'     	=> __('Ordering of Reviews', 'wfr'),
				'type'      	=> Elementor\Controls_Manager::SELECT,
				'default'   	=> 'date_desc',
				'options'   	=> $sorts	
			]
		);

    	$taxonomies = [
			'categories' => [
				'description'	=> __('Displays reviews from the selected categories', 'wfr'),
				'label' 		=> __('Reviews Category', 'wfr'),
				'terms' 		=> self::get_term_options('reviews_category')
			],
			'tags'		 => [
				'description'	=> __('Displays reviews from the selected tags', 'wfr'),
				'label' 		=> __('Reviews Tag', 'wfr'),
				'terms' 		=> self::get_term_options('reviews_tag')
			]
		];

		foreach( $taxonomies as $name => $taxonomy ) {
			
			// We should have terms
			if( ! $taxonomy['terms'] ) {
				continue;
			}

			$this->add_control(
				$name,
				[
					'description'   => $taxonomy['description'],
					'label'     	=> $taxonomy['label'],
					'type'      	=> Elementor\Controls_Manager::SELECT2,
					'default'   	=> '',
					'multiple'   	=> true,
					'options'   	=> $taxonomy['terms'] 
				]
			); 				

		}

		$this->add_control(
			'pagination',
			[
				'label'     => __( 'Show Pagination', 'wfr' ),
				'type'      => Elementor\Controls_Manager::SWITCHER,
				'default'   => 'no',
				'label_on'  => __( 'Yes', 'elementor' ),
				'label_off' => __( 'No', 'elementor' ),
			]
        ); 		       

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			[
				'label' => __( 'Element Styling', 'wfr' ),
				'tab' => Elementor\Controls_Manager::TAB_STYLE,
			]
		);	

		$this->add_control(
			'height',
			[
				'label'         => __( 'Minimum Height in Pixel', 'wfr' ),
				'description'   => __( 'Optional minimum height for a review in pixels.', 'wfr' ),
                'type'          => Elementor\Controls_Manager::SLIDER,
				'range'         => [
					'px'        => [
						'max'   => 1000,
					],
                ], 
				'selectors' => [
					'{{WRAPPER}} .molecule-post' => 'min-height: {{SIZE}}{{UNIT}};'
				]                             
			]
        );
		
		$this->add_group_control(
			Elementor\Group_Control_Typography::get_type(),
			[
				'name' 		=> 'title_typography',
				'label' 	=> __( 'Title Typography', 'wfr' ),
				'selector'	=> '{{WRAPPER}} .entry-title'
				// 'scheme' 	=> Elementor\Core\Schemes\Typography::TYPOGRAPHY_3,
			]
		);		
		
		$this->end_controls_section();		
    }
	
	/**
	 * Converts the Elementor settings into the settings of the reviews component
	 *
	 * @return array The settings
	 */
	protected function get_component_settings() {

		$settings = $this->get_settings_for_display();

		return [
			'button'		=> isset($settings['button']) ? $settings['button'] : '',
			'categories'	=> isset($settings['categories']) ? $settings['categories'] : [],
			'exclude'		=> isset($settings['exclude']) ? $settings['exclude'] : [],
			'excerpt'		=> isset($settings['excerpt']) ? $settings['excerpt'] : '',
			'featured'		=> isset($settings['image_featured']) ? $settings['image_featured'] : 'standard',
			'grid'			=> isset($settings['grid']) ? $settings['grid'] : 'third',
			'height'		=> 0, // The minimum height is applied through the selectors of the control
			'image'			=> isset($settings['image']) ? $settings['image'] : 'yes',
			'image_enlarge'	=> isset($settings['image_enlarge']) ? $settings['image_enlarge'] : '',
			'image_float'	=> isset($settings['image_float']) ? $settings['image_float'] : 'none',
			// The image size group control saves the size as image_size_size
			'image_size'	=> isset($settings['image_size_size']) && $settings['image_size_size'] && $settings['image_size_size'] !== 'custom' ? $settings['image_size_size'] : 'square-ld',
			'include'		=> isset($settings['include']) ? $settings['include'] : [],
			'number'		=> isset($settings['number']) ? $settings['number'] : 3,
			'offset'		=> isset($settings['offset']) ? $settings['offset'] : 0,
			'pagination'	=> isset($settings['pagination']) ? $settings['pagination'] : '',
			'price'			=> isset($settings['price']) ? $settings['price'] : '',
			'price_button'	=> isset($settings['price_button']) ? $settings['price_button'] : '',
			'rating'		=> isset($settings['rating']) ? $settings['rating'] : '',
			'sort'			=> isset($settings['sort']) ? $settings['sort'] : 'date_desc',
			'summary'		=> isset($settings['summary']) ? $settings['summary'] : '',
			'tags'			=> isset($settings['tags']) ? $settings['tags'] : [],
			'target'		=> isset($settings['target']) ? $settings['target'] : 'wfr-reviews-component',
			'title'			=> isset($settings['title_tag']) ? $settings['title_tag'] : 'h4',
			'view'			=> isset($settings['view']) ? $settings['view'] : 'list'
		];

	}

}
