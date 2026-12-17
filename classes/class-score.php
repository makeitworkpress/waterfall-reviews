<?php
/**
 * This algorithm automatically scores a review based upon the values of subattributes.
 * Scoring is hooked upon the saving of a post and examines existing values to top values in the record.
 */
namespace Waterfall_Reviews;
use Waterfall_Reviews\Base as Base;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Score extends Base {

    /**
     * Registers our hooks. Is automatically performed upon initialization, as we extend the WFR_Base class
     */
    protected function register() {

        $this->actions = [
            ['comment_post', 'save_comment', 20, 2],
            ['transition_comment_status', 'process_comment_rating', 10, 3],
            ['save_post', 'snapshot_rating', 5, 1], // Before the custom fields are saved
            ['save_post', 'score', 20, 1] // After the custom fields are saved (priority 10). Note that save_post_{type} runs before save_post.
        ];

    }

    /**
     * The overall ratings of reviews before they are saved, keyed by post id
     * @access private
     */
    private $previous_ratings = [];

    /**
     * Returns an option with a fallback
     *
     * @param string $key       The option key
     * @param mixed  $default   The default value
     * @return mixed
     */
    private function option( $key, $default = false ) {
        return is_array($this->options) && isset($this->options[$key]) ? $this->options[$key] : $default;
    }

    /**
     * Returns the rating criteria as key => criteria
     *
     * @return array
     */
    private function criteria() {

        $criteria = [];

        foreach( (array) $this->option('rating_criteria', []) as $item ) {

            if( ! isset($item['name']) || ! $item['name'] ) {
                continue;
            }

            $criteria[wfr_get_item_key($item)] = $item;

        }

        return $criteria;

    }

    /**
     * Returns the maximum rating
     *
     * @return float
     */
    private function maximum() {
        $maximum = floatval( $this->option('rating_maximum', 5) );
        return $maximum > 0 ? $maximum : 5;
    }

    /**
     * Returns a rating from the comment form, limited between 0 and the maximum rating
     *
     * @param string $key The key of the field
     * @return int|false The rating, or false if not given
     */
    private function posted_rating( $key ) {

        if( ! isset($_POST[$key]) || ! is_numeric($_POST[$key]) ) {
            return false;
        }

        return max( 0, min( intval($_POST[$key]), intval($this->maximum()) ) );

    }

    /**
     * Saves our new comment data
     *
     * @param int           $id         The comment id that is saved
     * @param int|string    $approved   The approval status of the comment
     */
    public function save_comment( $id, $approved ) {

        // Ratings should be enabled
        if( ! $this->option('rating_visitors') ) {
            return;
        }

        // Only comments on reviews can have a rating
        $comment = get_comment($id);

        if( ! $comment || get_post_type($comment->comment_post_ID) !== 'reviews' ) {
            return;
        }

        // Visitors may disable ratings within the form
        if( isset($_POST['wfr_reply']) && $_POST['wfr_reply'] ) {
            add_comment_meta( $id, 'rating_not_counted', true );
            return;
        }

        // If we have a rating, process it
        $rating = $this->posted_rating('rating');

        if( $rating !== false ) {
            add_comment_meta( $id, 'rating', $rating );
        }

        // Add the rating for each of our criteria
        foreach( $this->criteria() as $key => $criteria ) {

            $rating = $this->posted_rating($key);

            if( $rating !== false ) {
                add_comment_meta( $id, 'rating_' . $key, $rating );
            }

        }

        // Process the comment ratings to calculate other scores if it is immediately approved such as in logged in accounts
        if( $approved === 1 || $approved === '1' ) {
            $this->process_comment_rating( 'approved', 'unapproved', $comment );
        }

    }

    /**
     * Process ratings when comments are approved
     *
     * @param String $new       The new status for the comment
     * @param String $old       The old status for the comment
     * @param Object $comment   The comment object
     *
     * @return Void
     */
    public function process_comment_rating( $new, $old, $comment ) {

        // Only process a rating if we are approving new comments or disapproving old ones
        if( $new != 'approved' && $old != 'approved' ) {
            return;
        }

        // Upon permanent deletion, the rating is already processed properly. Also, the comment will not exist anymore.
        if( ! isset($comment->comment_post_ID) ) {
            return;
        }

        // Ratings that are not counted are not processed, this is there is only replying and not rating
        if( get_comment_meta($comment->comment_ID, 'rating_not_counted', true) ) {
            return;
        }

        // Only the reviews post type is benefiting from the calculation.
        if( get_post_type( $comment->comment_post_ID ) !== 'reviews' ) {
            return;
        }

        $post_id        = $comment->comment_post_ID;
        $count          = wp_count_comments( $post_id )->approved - count( get_comments(['fields' => 'ids', 'post_id' => $post_id, 'status' => 'approve', 'meta_key' => 'rating_not_counted', 'meta_value' => true]) );
        $currentRating  = floatval( get_post_meta($post_id, 'visitors_rating', true) );
        $visitorRating  = intval( get_comment_meta($comment->comment_ID, 'rating', true) );

        // A newly approved comment influencing the overall rating
        if( $new == 'approved' && $visitorRating && $count > 0 ) {
            $newRating = ( (($count - 1) * $currentRating ) + $visitorRating ) / $count;
        // A previously approved comment is spammed, disapproved or removed
        } elseif( $old == 'approved' && $visitorRating ) {
            $newRating = $count > 0 ? ( (($count + 1) * $currentRating ) - $visitorRating ) / $count : 0;
        }

        // Check if we end up with a number and update our post meta.
        if( isset($newRating) && is_numeric($newRating) && ! is_nan($newRating) ) {
            // Update our post meta, so that the rating for all visitors are tied to a post
            update_post_meta( $post_id, 'visitors_rating', round(max(0, $newRating), 1) );

            // If only visitors calculate the rating for a review, it is updated here
            if( $this->option('rating_calculation') == 'visitors' ) {
                update_post_meta( $post_id, 'rating', round(max(0, $newRating), 1) );
            }
        }

        // Update the criteria ratings for visitors
        foreach( $this->criteria() as $key => $criteria ) {

            $cR     = floatval( get_post_meta( $post_id, 'visitors_rating_' . $key, true ) );
            $vR     = intval( get_comment_meta($comment->comment_ID, 'rating_' . $key, true) );
            $nR     = null;

            if( $new == 'approved' && $vR && $count > 0 ) {
                $nR = ( (($count - 1) * $cR ) + $vR ) / $count;
            } elseif( $old == 'approved' && $vR ) {
                $nR = $count > 0 ? ( (($count + 1) * $cR ) - $vR ) / $count : 0;
            }

            // Don't update if it is not a number
            if( $nR === null || is_nan($nR) ) {
                continue;
            }

            update_post_meta( $post_id, 'visitors_rating_' . $key, round(max(0, $nR), 1) );

            // Visitors influence all of the criteria
            if( $this->option('rating_calculation') == 'visitors' ) {
                update_post_meta( $post_id,  $key . '_rating', round(max(0, $nR), 1) );
            }

        }

        // Update the rating based on criteria if users influence as a criteria.
        if( $this->option('rating_visitors_influence') == 'criteria' ) {
            $this->weight_criteria( $post_id );
        }

        // Update the general rating if visitors may influence this.
        $this->weight_visitors( $post_id );

    }

    /**
     * Remembers the overall rating before the custom fields are saved, so we know if it is changed by the editor
     *
     * @param Int $id The post ID for the post being saved
     */
    public function snapshot_rating( $id ) {

        if( get_post_type($id) === 'reviews' ) {
            $this->previous_ratings[$id] = get_post_meta( $id, 'rating', true );
        }

    }

    /**
     * Calculates our rating scores for each of the criteria
     * Also sets some default values that are needed for a proper functioning of the site
     *
     * @param Int $id The post ID for the post being saved
     */
    public function score( $id ) {

        if( wp_is_post_revision($id) || wp_is_post_autosave($id) || get_post_type($id) !== 'reviews' ) {
            return;
        }

        /**
         * Automatically calculates our scores when these are set to automatic. Criteria and ratings are required.
         */
        $calculated = $this->weight_criteria( $id );

        /**
         * The rating before visitors influence it, so visitor ratings are not added again and again on each save or comment.
         * The rating field shows the rating including the influence of visitors. If an editor did not change it, the existing base is kept.
         */
        $rating     = get_post_meta( $id, 'rating', true );
        $base       = get_post_meta( $id, '_wfr_rating_base', true );
        $changed    = ! array_key_exists($id, $this->previous_ratings) || (string) $this->previous_ratings[$id] !== (string) $rating;

        if( $calculated || $changed || ! is_numeric($base) ) {
            update_post_meta( $id, '_wfr_rating_base', $rating );
        }

        /**
         * Influence the rating if visitors may have influence on the overall rating
         */
        $this->weight_visitors( $id );

        /**
         * Calculate the best price from the saved prices
         */
        $prices = get_post_meta( $id, 'prices', true );
        $best   = false;

        if( is_array($prices) ) {

            $prices = array_filter( $prices, function($price) {
                return is_array($price) && isset($price['price']) && is_numeric($price['price']);
            } );

            // Check if we have a manual best price
            foreach( $prices as $price ) {
                if( isset($price['best']) && $price['best'] ) {
                    $best = floatval($price['price']);
                }
            }

            // No manual best price has been set-up, so we take the lowest
            if( $best === false && $prices ) {
                $best = min( array_map( 'floatval', array_column($prices, 'price') ) );
            }

        }

        if( $best !== false ) {
            update_post_meta( $id, 'price', $best );
        }

        /**
         * Calculate and set the highest values
         * The highest values are stored in the options table, and may be used for easy reference
         */
        $options    = get_option( 'wfr_review_maxima' );
        $options    = is_array($options) ? $options : [];
        $newOptions = $options;

        $values = [
            'price'     => $best,
            'rating'    => get_post_meta( $id, 'rating', true )
        ];

        foreach( $values as $factor => $value ) {
            if( is_numeric($value) && ( ! isset($options[$factor]) || floatval($value) > floatval($options[$factor]) ) ) {
                $newOptions[$factor] = floatval($value);
            }
        }

        // If our options have changed, update them.
        if( $options != $newOptions ) {
            update_option( 'wfr_review_maxima', $newOptions, false );
        }

    }

    /**
     * Helper function to update the overal ratings, when this may be influenced by visitors
     *
     * @param Int $id The post id
     */
    private function weight_visitors( $id ) {

        // The theme settings should allow for the influence of visitors as a part of the overall rating. If only visitors rate, we return.
        if( $this->option('rating_visitors_influence') != 'overall' || $this->option('rating_calculation') == 'visitors' ) {
            return;
        }

        // Automatic calculations should be allowed
        if( get_post_meta($id, 'disable_calculation', true) == true ) {
            return;
        }

        $rating         = floatval( get_post_meta($id, 'visitors_rating', true) );

        // Visitors should have an average rating
        if( ! $rating ) {
            return;
        }

        // The rating without the influence of visitors. Older reviews that have not been saved since may not have it.
        $base           = get_post_meta($id, '_wfr_rating_base', true);
        $base           = is_numeric($base) ? floatval($base) : floatval( get_post_meta($id, 'rating', true) );

        $ratio          = floatval( $this->option('rating_weight_ratio', 1) );
        $ratio          = $ratio > 0 ? $ratio : 1;
        $overallRating  = ($base + $rating * $ratio)/(1 + $ratio);

        update_post_meta( $id, 'rating', round($overallRating, 1) );

    }

    /**
     * Helper function to calculate the scores of criteria automatically, and their influence on the overall score
     *
     * @param Int $id The post id
     * @return bool Whether the rating is calculated
     */
    private function weight_criteria( $id ) {

        // Rating criteria should be defined
        $criteria = $this->criteria();

        if( ! $criteria ) {
            return false;
        }

        // Rating calculation should be automatic
        if( $this->option('rating_calculation') != 'automatic' ) {
            return false;
        }

        // Automatic calculation should not be disabled
        if( get_post_meta($id, 'disable_calculation', true) == true ) {
            return false;
        }

        // Automatically calculates the overall rating based on the ratings for the several criteria, which are already saved.
        $ratio      = 0;
        $rating     = 0;

        foreach( $criteria as $key => $item ) {

            $score  = floatval( get_post_meta( $id, $key . '_rating', true) );
            $weight = isset($item['weight']) && floatval($item['weight']) > 0 ? floatval($item['weight']) : 1;

            if( $score ) {
                $rating += $score * $weight;
                $ratio  += $weight;
            }

        }

        // Visitors rating act as one of the criteria and is added to the other criteria
        if( $this->option('rating_visitors_influence') == 'criteria' ) {

            $score  = floatval( get_post_meta( $id, 'visitors_rating', true ) );
            $weight = floatval( $this->option('rating_weight_ratio', 1) );
            $weight = $weight > 0 ? $weight : 1;

            if( $score ) {
                $rating += $score * $weight;
                $ratio  += $weight;
            }

        }

        if( $rating && $ratio ) {
            $rating = $rating/$ratio;
            update_post_meta( $id, 'rating', round($rating, 1) );
            return true;
        }

        return false;

    }

}
