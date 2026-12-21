<?php
/**
 * This class adapts the hooks in our single.php template in the Waterfall theme, so the data from the review is loaded accordingly.
 */
namespace Waterfall_Reviews\Views;
use MakeitWorkPress\WP_Components as WP_Components;
use Waterfall_Reviews\Base as Base;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Single_Reviews extends Base {

    /**
     * Contains the post types for which no schema is applied
     * @access private
     */
    private $noSchema;

    /**
     * Registers our associated custom fields, actions and filters
     */
    protected function register() {

        $this->actions = [  
            ['comment_form_top', 'comment_fields'],
            ['components_post_header_container_end', 'modify_header'],   
            ['waterfall_before_reviews_content', 'before_content'],   
            ['waterfall_after_reviews_content', 'after_content'],   
            ['waterfall_before_reviews_related', 'similar_reviews']   
        ];

        $this->filters = [
            ['comment_text', 'comment_text'],
            ['waterfall_blog_schema_post_types', 'blog_schema'],
            ['waterfall_singular_schema', 'article_schema'],
            ['waterfall_related_args', 'modify_related_args'], 
            ['waterfall_content_content_args', 'modify_content_args'],
            ['waterfall_content_footer_args', 'comment_rating'], 
        ];

        $this->noSchema = isset($this->options['scheme_post_types_disable']) && is_array($this->options['scheme_post_types_disable']) ? $this->options['scheme_post_types_disable'] : [];

    }

    /**
     * Sets our Blog Post Schema if we have it selected
     * @param   string      $types The post types that retrieve the blog schema
     * @return  string      $types The added types
     */
    public function blog_schema($types) {

        // We should be looking at reviews
        if( ! is_singular('reviews') ) {
            return $types;
        } 
        
        // Schemas should not be disabled
        if( in_array('reviews', $this->noSchema) ) {
            return $types;     
        }        

        if( isset($this->options['review_scheme']) && $this->options['review_scheme'] == 'BlogPosting' ) {
            $types[] = 'reviews';
        }

        return $types;

    }

    /**
     * Describes the page of a review as an Article, if the Article scheme is selected. The review itself, with the reviewed
     * item, its ratings and prices, is described as JSON-LD by Views\Schema. The microdata of the theme only describes the page,
     * so the other schemes, which are the type of the reviewed item, keep the default of the theme.
     *
     * @param   string  $schema The microdata attributes of the page
     * @return  string  $schema The altered microdata attributes
     */
    public function article_schema($schema) {

        // Only applies to reviews
        if( ! is_singular('reviews') ) {
            return $schema;
        }

        // Schemes should not be disabled
        if( in_array('reviews', $this->noSchema) ) {
            return $schema;     
        }

        if( isset($this->options['review_scheme']) && $this->options['review_scheme'] === 'Article' ) {
            $schema = 'itemscope="itemscope" itemtype="http://schema.org/Article"';
        }

        return $schema;
    }    


    /**
     * Alters the atoms within our header
     * 
     * @return void
     */
    public function modify_header() {

        if( ! is_singular('reviews') ) {
            return;
        }

        global $post;

        // Displays the media within the header
        if( $this->layout['reviews_header_media'] ) {

            $images = get_post_meta( $post->ID, 'media', true );
            $video  = get_post_meta( $post->ID, 'video', true );

            // Slider arguments
            if( $video || $images) {
                $args = ['attributes' => ['class' => 'wfr-media'], 'slides' => []];
            }

            if( $video ) {
                $args['slides'][] = ['video' => ['schema' => false, 'video' => $video, 'videoHeight' => 480, 'videoWidth' => 854]];
            } 
            
            if( $images ) {
                $images = array_filter(explode( ',', $images ));

                foreach( $images as $image ) {
                    $args['slides'][] = ['image' => ['image'  => $image, 'size' => 'sd']];
                }
            }

            if( isset($args) ) {
                WP_Components\Build::molecule( 'slider', $args );
            }

        }  
        
        $source = [];

        // Displays the overall rating within the header
        if( $this->layout['reviews_header_rating'] ) {
            $source[] = 'overall';
        }

        // If we want to display additional ratings
        if( $this->layout['reviews_visitors_rating_add'] && $this->layout['reviews_header_rating_criteria'] ) {
            $source[] = 'users';
        }
        
        if( $this->layout['reviews_header_rating_criteria'] ) {
            $source[] = 'criteria';
        }  
        
        if( $source ) {
            $rating = new Components\Rating( ['source' => $source] );
            $rating->render();
        }

        // Displays the prices
        if( ! $this->layout['reviews_header_prices_disable'] ) {
            $prices = new Components\Prices( [
                'best' => isset($this->layout['reviews_prices_best']) ? $this->layout['reviews_prices_best'] : false
            ]);
            $prices->render();
        }

    }

    /**
     * Adds a couple of sections before our content
     */
    public function before_content() {

        if( ! is_singular('reviews') ) {
            return;
        }        

        global $post;

        // We have to add an extra opening bracket for our content
        $readable = $this->layout['reviews_content_readable'] ? ' readable-content' : '';
        echo '<div class="content' . $readable . '">';

        // No extra content is added in our content section
        if( get_post_meta($post->ID, 'manual_editing', true) == true ) {
            return;
        }

        // Displays our rating criteria
        if( ! $this->layout['reviews_content_rating_disable'] ) {

            $source = ['overall'];

            if( $this->layout['reviews_visitors_rating_add'] ) {
                $source[] = 'users';
            }
            if( isset($this->options['rating_criteria']) && $this->options['rating_criteria'] ) {
                $source[] = 'criteria';
            } 

            $rating = new Components\Rating( [
                'source' => $source
            ] );
            $rating->render();           

        }           

        if( ! $this->layout['reviews_content_summary_disable'] ) {
            $summary = new Components\Summary( ['author' => get_the_author_meta('display_name', $post->post_author)] );
            $summary->render();
        }


        // Loads the prices within our review
        if( $this->layout['reviews_content_prices'] ) {
            $prices = new Components\Prices(['best' => $this->layout['reviews_prices_best']]);
            $prices->render();
        }             

        // Loads our custom properties
        $hide_properties = get_post_meta($post->ID, 'wfr_hide_properties', true);
        if( $this->layout['reviews_content_properties_before'] && ! $hide_properties ) {

            $properties = new Components\Tables( [
                'groups'        => $this->property_groups(),
                'reviews'       => [$post->ID],
                'weight'        => true
            ] );
            $properties->render();

        }        

    } 

    /**
     * Alters our content class, so that we can wrap the content container around all our elements
     * 
     * @param array $args The arguments for the content element
     * @return array $args The altered arguments for the content element
     */
    public function modify_content_args( $args ) {

        if( ! is_singular('reviews') ) {
            return $args;
        }        

        $args['attributes']['class'] = 'entry-content';
        return $args;

    }
    
    /**
     * Adds a couple of sections after our content
     */
    public function after_content() {

        if( ! is_singular('reviews') ) {
            return;
        }        

        global $post;

        // No extra content is added in our content section
        if( get_post_meta($post->ID, 'manual_editing', true) == true ) {
            echo '</div><!-- .content -->'; // Make sure we close it, even with manual editing
            return;
        }
        
        // Displays our rating criteria
        if( $this->layout['reviews_content_rating_after'] ) {

            // Define our sources
            $source = ['overall'];

            if( $this->layout['reviews_visitors_rating_add'] ) {
                $source[] = 'users';
            }

            if( isset($this->options['rating_criteria']) && $this->options['rating_criteria'] ) {
                $source[] = 'criteria';
            }

            $rating = new Components\Rating( [
                'source' => $source
            ] );
            $rating->render();           

        }         

        if( $this->layout['reviews_content_summary_after'] ) {
            $summary = new Components\Summary( ['author' => get_the_author_meta('display_name', $post->post_author)] );
            $summary->render();
        }
        
        if( $this->layout['reviews_content_prices_after'] ) {
            $prices = new Components\Prices( ['best' => $this->layout['reviews_prices_best']] );
            $prices->render();
        }        

        // Loads our custom properties
        $hide_properties = get_post_meta($post->ID, 'wfr_hide_properties', true);
        if( $this->layout['reviews_content_properties_after'] && ! $hide_properties ) {
            $properties = new Components\Tables( [
                'groups'        => $this->property_groups(),
                'reviews'       => [$post->ID],
                'weight'        => true
            ] );
            $properties->render();  
        }
        
        // We have to add an extra closing bracket for our content so our sidebar aligns out nicely
        echo '</div><!-- .content -->';        

    }
    
    /**
     * Alters our related posts to just display what we need
     * 
     * @param array $args The arguments filtered
     * @return array $args The altered arguments
     */
    public function modify_related_args( $args ) {

        if( ! is_singular('reviews') ) {
            return $args;
        }        
        
        // Create a new instance of the reviews component, so we can use it arguments to pass to filter
        $reviews = new Components\Reviews( [
            'featured'      => $this->layout['reviews_related_featured'],
            'price'         => $this->layout['reviews_related_price'],
            'price_button'  => $this->layout['reviews_related_price_button'],
            'rating'        => $this->layout['reviews_related_rating'],
            'summary'       => $this->layout['reviews_related_summary']
        ] );

        if( $reviews->params['featured'] == 'logo' && isset($args['post_properties']['image']) && is_array($args['post_properties']['image']) ) {
            $args['post_properties']['image']['image']           = 'logo'; // Looks for the image under the media meta key
        }

        // Custom related reviews, as selected in the review settings, overwrite the general related reviews
        $related = array_values( array_diff( wfr_parse_id_list( get_post_meta( get_the_ID(), 'related', true ) ), [get_the_ID()] ) );

        if( $related ) {
            $args['query_args'] = [
                'ignore_sticky_posts'   => true,
                'orderby'               => 'post__in',
                'post__in'              => $related,
                'post_status'           => 'publish',
                'post_type'             => 'reviews',
                'posts_per_page'        => isset($args['query_args']['posts_per_page']) ? $args['query_args']['posts_per_page'] : count($related)
            ];
        }

        // Adds the price
        if( $reviews->params['price'] ) {
            $args['post_properties']['footer_atoms']['price']    = $reviews->params['post_properties']['footer_atoms']['price'];  
        } 
            
        // Adds the rating component
        if( $reviews->params['rating'] ) {
            $args['post_properties']['header_atoms']['rating']   = $reviews->params['post_properties']['header_atoms']['rating'];
        }

        // Adds our summary
        if( $reviews->params['summary'] ) {
            $args['post_properties']['content_atoms']['summary'] = $reviews->params['post_properties']['content_atoms']['summary'];
        }        

        return $args;

    }

    /**
     * Displays a host of similar posts
     */
    public function similar_reviews() {

        if( ! is_singular('reviews') ) {
            return;
        }        

        if( ! $this->layout['reviews_similar'] ) {
            return;
        }

        // Watch for similar posts
        global $post;
        $similar = array_values( array_diff( wfr_parse_id_list( get_post_meta( $post->ID, 'similar' , true) ), [$post->ID] ) );

        if( ! $similar ) {
            return;
        }

        // The element properties
        $reviews = new Components\Reviews( [
            'attributes'        => [
                'class'         => 'wfr-similar-reviews',
                'style'         => ['min-height' => $this->layout['reviews_similar_height'] ? $this->layout['reviews_similar_height'] . 'px' : '']
            ],
            'button'            => $this->layout['reviews_similar_button'] ? true : false,
            'button_label'      => $this->layout['reviews_similar_button'],
            'featured'          => $this->layout['reviews_similar_featured'],
            'pagination'        => false,
            'post_properties'    => [
                'content_atoms'  => [],
                'grid'          => $this->layout['reviews_similar_grid'],
                'header_atoms'   => [
                    'title'     => ['atom' => 'title', 'properties' => ['attributes' => ['itemprop' => 'name headline', 'class' => 'entry-title'], 'tag' => 'h3', 'link' => 'post']]     
                ],                
                'image'         => [ 
                    'enlarge'   => $this->layout['reviews_similar_image_enlarge'],
                    'float'     => $this->layout['reviews_similar_image_float'], 
                    'lazyload'  => isset($this->options['optimize']['lazyLoad']) && $this->options['optimize']['lazyLoad'] ? true : false, 
                    'link'      => 'post', 
                    'size'      => $this->layout['reviews_similar_image']
                ]                 
            ],
            'price'             => $this->layout['reviews_similar_price'],
            'price_button'      => $this->layout['reviews_similar_price_button'],
            'rating'            => $this->layout['reviews_similar_rating'],
            'summary'           => $this->layout['reviews_similar_summary'],            
            'query_args'        => [
                'post_type'         => 'reviews', 
                'posts_per_page'    => $this->layout['reviews_similar_number'],
                'post__in'          => $similar,
                'orderby'           => 'post__in'
            ],
            'view'              => $this->layout['reviews_similar_style']
        ] );          

        if( $this->layout['reviews_similar_title'] ) {
            echo '<h2 class="wfr-similar-title">' . esc_html($this->layout['reviews_similar_title']) . '</h2>';
        }
        
        $reviews->render();

    }

    /**
     * Adds additional fields to our comments field
     */
    public function comment_fields() {

        if( ! is_singular('reviews') ) {
            return;
        }        

        // Ratings should be enabled
        if( ! isset($this->options['rating_visitors']) || ! $this->options['rating_visitors'] ) {
            return;
        }

        // Our scripts show the value of the rating sliders and toggle them for replies
        wp_enqueue_script( 'wfr-scripts' );

        $maximum = max( 1, intval( wfr_get_rating_maximum() ) );
        $style   = isset($this->options['rating_style']) ? $this->options['rating_style'] : '';

        $output  = '<p class="comment-form-rating wfr-comment-form-rating">';
        $output .= '<label for="rating">' . esc_html__('Overall Rating', 'wfr') . '</label>';
        $output .= '<input type="range" id="rating" name="rating" min="1" max="' . esc_attr($maximum) . '" value="' . esc_attr($maximum) . '" />';
        $output .= '<span class="wfr-range-value">' . esc_html($maximum) . '</span>';
        $output .= '</p>';

        // Subrating - for each of our criteria
        foreach( wfr_get_rating_criteria() as $key => $name ) {
            $output .= '<p class="comment-form-rating wfr-comment-form-criteria-rating">';
            $output .= '<label for="' . esc_attr($key) . '">' . esc_html( sprintf( __('%s Rating', 'wfr'), $name ) ) . '</label>';
            $output .= '<input type="range" id="' . esc_attr($key) . '" name="' . esc_attr($key) . '" min="1" max="' . esc_attr($maximum) . '" value="' . esc_attr($maximum) . '" data-style="' . esc_attr($style) . '" />';
            $output .= '<span class="wfr-range-value">' . esc_html($maximum) . '</span>';
            $output .= '</p>';
        }

        if( isset($this->layout['reviews_visitors_rating_reply']) && $this->layout['reviews_visitors_rating_reply'] ) {
            $output .= '<p class="comment-form-reply wfr-comment-form-reply">';
            $output .= '    <input type="checkbox" id="wfr-reply" name="wfr_reply" />';
            $output .= '    <label for="wfr-reply">' . esc_html($this->layout['reviews_visitors_rating_reply']) . '</label>';         
            $output .= '</p>';             
        }

        echo $output;

    }

    /**
     * Adds the rating text to a comment's text
     * 
     * @param string $text The text from the comment
     */
    public function comment_text( $text ) {

        if( ! is_singular('reviews') ) {
            return $text;
        }

        // Ratings should be enabled
        if( ! isset($this->options['rating_visitors']) || ! $this->options['rating_visitors'] ) {
            return $text;
        }        

        $id     = get_comment_ID();
        $source = ['overall'];
        $values = [];

        // Regular rating
        $values['overall'] = get_comment_meta( $id, 'rating', true );

        // Criteria ratings
        foreach( array_keys( wfr_get_rating_criteria() ) as $key ) {
            $values[$key]   = get_comment_meta( $id, 'rating_' . $key, true );
        }

        if( count( array_filter($values) ) > 1 ) {
            $source[] = 'criteria';
        }

        // If we have a rating value, we render the text
        if( $values['overall'] ) {

            // The visitor ratings are part of the aggregate rating in the JSON-LD of Views\Schema, so no microdata is added here
            $component = new Components\Rating( [
                'source' => $source, 
                'values' => $values
            ] );            
            
            $text      = '<div class="wfr-comment-text">' . $component->render(false) . '<div class="wfr-comment-text-body">' . $text . '</div></div>';

        }

        return $text;

    }

    /**
     * Displays our visitor ratings scores, when enabled in the customizer
     * 
     * @param Array $args The arguments for the Footer Molecule
     */
    public function comment_rating( $args ) {

        // The element should be enabled
        if( ! is_singular('reviews') || ! $this->layout['reviews_visitors_rating_component'] ) {
            return $args;
        }

        // Ratings should be enabled
        if( ! isset($this->options['rating_visitors']) || ! $this->options['rating_visitors'] ) {
            return $args;
        }          

        global $post;

        // Retrieves the various rating sources
        $source = ['overall'];
        $values = [];

        // Regular rating
        $values['overall'] = get_post_meta( $post->ID, 'visitors_rating', true );

        // Criteria ratings
        foreach( array_keys( wfr_get_rating_criteria() ) as $key ) {
            $values[$key]   = get_post_meta( $post->ID, 'visitors_rating_' . $key, true );
        }

        if( count( array_filter($values) ) > 1 ) {
            $source[] = 'criteria';
        }

        $component  = new Components\Rating( ['class' => 'wfr-rating-average-visitors', 'source' => $source, 'values' => $values ] );
        $string     = $component->render(false); 
        $title      = $this->layout['reviews_visitors_rating_title'] ? '<h3 class="wfr-rating-average-visitors-title">' . esc_html($this->layout['reviews_visitors_rating_title']) . '</h3>' : '';

        // Remove the comments
        $comments = isset($args['atoms']['comments']) ? $args['atoms']['comments'] : false;
        unset($args['atoms']['comments']);

        $args['atoms']['title']     = ['atom' => 'string', 'properties' => ['string' => $title]];
        $args['atoms']['rating']    = ['atom' => 'string', 'properties' => ['string' => $string]];

        // Put the comments back on the end
        if( $comments ) {
            $args['atoms']['comments']  = $comments;
        }
        
        return $args;

    }

    /**
     * Returns our property groups
     * 
     * @return Array $groups The array with property groups
     */
    private function property_groups() {

        $groups = ['properties'];

        if( $this->layout['reviews_content_criteria'] && isset($this->options['rating_criteria']) && $this->options['rating_criteria'] ) {

            $groups = array_merge( $groups, array_keys( wfr_get_rating_criteria() ) );
            
        }
        
        return $groups;
        
    }

}