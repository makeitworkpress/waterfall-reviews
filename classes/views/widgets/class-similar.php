<?php
namespace Waterfall_Reviews\Views\Widgets;
use WP_Widget as WP_Widget;
use Waterfall_Reviews\Views\Components as Components;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Similar extends WP_Widget {

	use Widget;
	
	/**
	 * Contains our form fields
	 * @access public
	 */
	public $fields = [];	

	/**
	 * Register widget with WordPress.
	 */    
    function __construct() {
		parent::__construct(
			'wfr_similar', // Base ID
			esc_html__( 'Waterfall Reviews Similar', 'wfr' ),
			[ 'classname' => 'wfr-similar-widget', 'description' => esc_html__( 'Displays similar or related reviews within a single review.', 'wfr' )]
		);    
		
		$this->fields = [
			[
				'label' => __('Title', 'wfr'),
				'id' 	=> 'title',
				'type' 	=> 'input'
			],
			[
				'label' => __('Number of Reviews to show', 'wfr'),
				'id' 	=> 'number',
				'type' 	=> 'number'
			],
			[
				'label' => __('Instead of Similar, load Related Reviews', 'wfr'),
				'id' 	=> 'related',
				'type' 	=> 'checkbox'
			],									
			[
				'label' => __('Show Button to Review', 'wfr'),
				'id' 	=> 'button',
				'type' 	=> 'checkbox'
			],
			[
				'label' => __('Label for this Button', 'wfr'),
				'id' 	=> 'button_label',
				'type' 	=> 'input'
			],
			[
				'label' => __('Show excerpt', 'wfr'),
				'id' 	=> 'excerpt',
				'type' 	=> 'checkbox'
			],			
			[
				'label' => __('Enlarge Featured Image on Hover', 'wfr'),
				'id' 	=> 'enlarge',
				'type' 	=> 'checkbox'
			],			
			[
				'label' => __('Featured Image to Show', 'wfr'),
				'id' 	=> 'featured',
				'type' 	=> 'select',
				'options' => [
					'standard' 	=> __('Standard Featured Image', 'wfr'),
					'logo' 		=> __('Logo from Review Media', 'wfr'),
				]
			],
			[
				'label' => __('Show Prices', 'wfr'),
				'id' 	=> 'price',
				'type' 	=> 'checkbox'
			],
			[
				'label' => __('Text for Price Button', 'wfr'),
				'id' 	=> 'price_button',
				'type' 	=> 'input'
			],
			[
				'label' => __('Show Rating', 'wfr'),
				'id' 	=> 'rating',
				'type' 	=> 'checkbox'
			],
			[
				'label' => __('Show Summary', 'wfr'),
				'id' 	=> 'summary',
				'type' 	=> 'checkbox'
			],
			[
				'label' => __('Style of Reviews', 'wfr'),
				'id' 	=> 'view',
				'type' 	=> 'select',
				'options' => wf_get_grid_options()
			],												
		];
	}

	/**
	 * Front-end display of widget.
	 *
	 * @see WP_Widget::widget()
	 *
	 * @param array $args     Widget arguments.
	 * @param array $instance Saved values from database.
	 */
	public function widget( $args, $instance ) {
	
		global $post;

		// The global post object should be set
		if( ! isset($post) ) {
			return;
		}

		$instance = wp_parse_args( $instance, [
			'button'		=> false,
			'button_label'	=> '',
			'enlarge'		=> false,
			'excerpt'		=> false,
			'featured'		=> 'standard',
			'number'		=> 3,
			'price'			=> false,
			'price_button'	=> '',
			'rating'		=> false,
			'related'		=> false,
			'summary'		=> false,
			'title'			=> '',
			'view'			=> 'grid'
		] );

		$options = wf_get_data();
		$number  = intval($instance['number']) > 0 ? intval($instance['number']) : 3;

		// Default properties
		$instance['post_properties']['content_atoms'] = $instance['excerpt'] ? ['content' => ['atom' => 'content', 'properties' => ['type' => 'excerpt']]] : [];
		$instance['post_properties']['header_atoms']  = [
			'title' 		=> ['atom' => 'title', 
			'properties' 	=> ['attributes' => ['itemprop' => 'name headline', 'class' => 'entry-title'], 'tag' => 'h4', 'link' => 'post']]
		];
		$instance['post_properties']['image'] 				= [
			'enlarge' 	=> $instance['enlarge'],
			'float'		=> 'none',
			'lazyload'  => isset($options['optimize']['lazyLoad']) && $options['optimize']['lazyLoad'] ? true : false,
			'link'		=> 'post',
			'size'		=> 'medium'
		];
		$instance['post_properties']['grid'] 			= 'full';
		
		// Query Properties
		$instance['query_args']['post__not_in']  		= [$post->ID];
		$instance['query_args']['posts_per_page'] 		= $number;

		// Widgets do not use schema
		$instance['schema']								= false;

		// Set-ups related reviews.
		if( $instance['related'] ) {

			$related = function_exists('ep_find_related') ? ep_find_related( $post->ID, $number ) : [];

			if( $related ) {
				// The post__not_in argument is ignored when post__in is set, so the current review is removed here
				$related = array_values( array_diff( wfr_parse_id_list( wp_list_pluck( $related, 'ID' ) ), [$post->ID] ) );
			}

			if( $related ) {
				$instance['query_args']['post__in']      = $related;
				$instance['query_args']['ep_integrate']  = true;
			} else {
				// Related reviews share one of the terms of this review
				$tax_query = [];

				foreach( get_object_taxonomies( 'reviews' ) as $taxonomy ) {
					$terms = get_the_terms( $post->ID, $taxonomy );
					if( $terms && ! is_wp_error($terms) ) {
						$tax_query[] = [
							'taxonomy'  => $taxonomy,
							'terms'     => wp_list_pluck( $terms, 'term_id' )
						];
					}
				}

				// Without terms, there are no related reviews
				if( ! $tax_query ) {
					return;
				}

				$tax_query['relation']					= 'OR';
				$instance['query_args']['tax_query'] 	= $tax_query;
			}

		// Displays similar reviews. Returns nothing if there are no similar widgets to show.
		} else {
			// The post__not_in argument is ignored when post__in is set, so the current review is removed here
			$similar = array_values( array_diff( wfr_parse_id_list( get_post_meta($post->ID, 'similar', true) ), [$post->ID] ) );
			if( $similar  ) {
				$instance['query_args']['post__in']		= $similar;
			} else {
				return;
			}
		}
		
    echo $args['before_widget'];
        
	$this->title_display( $args, $instance );

    $reviews = new Components\Reviews( $instance );
    $reviews->render();
        
    echo $args['after_widget'];
        
  } 	
	
    /**
	 * Back-end widget form.
	 *
	 * @see WP_Widget::form()
	 *
	 * @param array $instance Previously saved values from database.
	 */
	public function form( $instance ) {
		$this->form_fields( $instance, $this->fields );
  } 
    
	/**
	 * Sanitize widget form values as they are saved.
	 *
	 * @see WP_Widget::update()
	 *
	 * @param array $new Values just sent to be saved.
	 * @param array $old Previously saved values from database.
	 *
	 * @return array Updated safe values to be saved.
	 */
	public function update( $new, $old ) {
		return $this->sanitize_fields( $new, $this->fields );
	} 	

}