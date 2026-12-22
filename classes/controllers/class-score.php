<?php
/**
 * This algorithm automatically scores a review based upon the values of subattributes.
 * Scoring is hooked upon the saving of a post and examines existing values to top values in the record.
 */
namespace Waterfall_Reviews\Controllers;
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
            ['edit_comment', 'edit_comment', 20, 1],
            ['save_post', 'snapshot_rating', 5, 1], // Before the custom fields are saved
            ['save_post', 'score', 20, 1], // After the custom fields are saved (priority 10). Note that save_post_{type} runs before save_post.
            // The maxima are recalculated when published reviews, their prices or their ratings change
            ['transition_post_status', 'post_status_changed', 10, 3],
            ['deleted_post', 'post_deleted', 10, 1],
            ['added_post_meta', 'meta_changed', 10, 3],
            ['updated_post_meta', 'meta_changed', 10, 3],
            ['deleted_post_meta', 'meta_changed', 10, 3]
        ];

    }

    /**
     * The overall ratings of reviews before they are saved, keyed by post id
     * @access private
     */
    private $previous_ratings = [];

    /**
     * Whether the maxima of reviews should be recalculated at the end of the request
     * @access private
     */
    private $maxima_changed = false;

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
        return wfr_get_rating_maximum();
    }

    /**
     * Returns a rating from the comment form, limited to the maximum rating
     *
     * @param string $key The key of the field
     * @return int|false The rating, or false if not given or invalid, such as ratings below the minimum of 1
     */
    private function posted_rating( $key ) {

        if( ! isset($_POST[$key]) || ! is_scalar($_POST[$key]) || ! is_numeric($_POST[$key]) ) {
            return false;
        }

        $rating = intval($_POST[$key]);

        if( $rating < 1 ) {
            return false;
        }

        return min( $rating, max(1, intval($this->maximum())) );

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
     * Process ratings when comments are approved, unapproved, spammed, trashed or deleted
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

        if( ! isset($comment->comment_post_ID) ) {
            return;
        }

        $this->update_visitor_ratings( (int) $comment->comment_post_ID );

    }

    /**
     * Recalculates the ratings when an approved comment is edited
     *
     * @param int $id The comment id
     */
    public function edit_comment( $id ) {

        $comment = get_comment($id);

        if( $comment && $comment->comment_approved === '1' ) {
            $this->update_visitor_ratings( (int) $comment->comment_post_ID );
        }

    }

    /**
     * Recalculates the visitor ratings of a review from scratch, using the approved comments that have a rating.
     * This is done for the overall visitor rating and for each of the criteria.
     *
     * @param int $post_id The id of the review
     */
    public function update_visitor_ratings( $post_id ) {

        // Only the reviews post type is benefiting from the calculation.
        if( ! $post_id || get_post_type( $post_id ) !== 'reviews' ) {
            return;
        }

        $maximum    = max( 1, intval($this->maximum()) );
        $criteria   = $this->criteria();
        $keys       = array_merge( ['' => 'rating'], array_combine( array_keys($criteria), array_map(function($key) { return 'rating_' . $key; }, array_keys($criteria)) ) );
        $totals     = array_fill_keys( array_keys($keys), [0, 0] ); // The sum and count for each rating
        $comments   = get_comments( ['fields' => 'ids', 'post_id' => $post_id, 'status' => 'approve', 'number' => 0] );

        // Comments queried as ids do not load their meta, so the ratings of all comments are loaded in one query
        update_meta_cache( 'comment', $comments );

        foreach( $comments as $comment_id ) {

            // Ratings that are not counted are not processed, this is there is only replying and not rating
            if( get_comment_meta($comment_id, 'rating_not_counted', true) ) {
                continue;
            }

            foreach( $keys as $key => $meta_key ) {

                $value = get_comment_meta( $comment_id, $meta_key, true );

                // Unrated comments and invalid ratings are not counted
                if( ! is_numeric($value) || floatval($value) < 1 ) {
                    continue;
                }

                $totals[$key][0] += min( floatval($value), $maximum );
                $totals[$key][1]++;

            }

        }

        $visitors_only = $this->option('rating_calculation') == 'visitors';

        foreach( $totals as $key => $total ) {

            $meta_key   = $key === '' ? 'visitors_rating' : 'visitors_rating_' . $key;
            $rating_key = $key === '' ? 'rating' : $key . '_rating';

            // Without ratings, there is no average
            if( ! $total[1] ) {
                delete_post_meta( $post_id, $meta_key );

                if( $visitors_only ) {
                    delete_post_meta( $post_id, $rating_key );
                }

                continue;
            }

            $average = round( min( $maximum, max( 1, $total[0] / $total[1] ) ), 1 );

            // Update our post meta, so that the rating for all visitors are tied to a post
            update_post_meta( $post_id, $meta_key, $average );

            // If only visitors calculate the rating for a review, it is updated here
            if( $visitors_only ) {
                update_post_meta( $post_id, $rating_key, $average );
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
         * The highest values are stored in the options table, and may be used for easy reference
         */
        $this->schedule_maxima();

    }

    /**
     * Marks the maxima for recalculation if the status of a review changes from or to published
     *
     * @param string    $new    The new status
     * @param string    $old    The old status
     * @param \WP_Post  $post   The post
     */
    public function post_status_changed( $new, $old, $post ) {

        if( isset($post->post_type) && $post->post_type === 'reviews' && $new !== $old && ($new === 'publish' || $old === 'publish') ) {
            $this->schedule_maxima();
        }

    }

    /**
     * Marks the maxima for recalculation if a review is deleted
     *
     * @param int $id The post id
     */
    public function post_deleted( $id ) {

        // The post no longer exists in the database, but is still cached
        if( get_post_type($id) === 'reviews' ) {
            $this->schedule_maxima();
        }

    }

    /**
     * Marks the maxima for recalculation if the price or rating of a review changes
     *
     * @param int|array $meta_id    The meta id or ids
     * @param int       $object_id  The post id
     * @param string    $meta_key   The meta key
     */
    public function meta_changed( $meta_id, $object_id, $meta_key ) {

        if( in_array($meta_key, ['price', 'rating'], true) && get_post_type($object_id) === 'reviews' ) {
            $this->schedule_maxima();
        }

    }

    /**
     * Schedules the recalculation of the maxima at the end of the request, so these are only calculated once
     */
    private function schedule_maxima() {

        if( $this->maxima_changed ) {
            return;
        }

        $this->maxima_changed = true;
        add_action( 'shutdown', [$this, 'update_maxima'] );

    }

    /**
     * Recalculates the highest price and rating of all published reviews, stored in the wfr_review_maxima option.
     * Password protected reviews are not included, as the maxima are public.
     */
    public function update_maxima() {

        global $wpdb;

        $this->maxima_changed = false;

        $options    = get_option( 'wfr_review_maxima' );
        $options    = is_array($options) ? $options : [];
        $newOptions = $options;

        foreach( ['price', 'rating'] as $factor ) {

            $maximum = $wpdb->get_var( $wpdb->prepare(
                "SELECT MAX(CAST(meta.meta_value AS DECIMAL(20,4))) FROM {$wpdb->postmeta} AS meta
                INNER JOIN {$wpdb->posts} AS posts ON posts.ID = meta.post_id
                WHERE meta.meta_key = %s AND meta.meta_value <> '' AND posts.post_type = 'reviews' AND posts.post_status = 'publish' AND posts.post_password = ''",
                $factor
            ) );

            if( is_numeric($maximum) ) {
                $newOptions[$factor] = floatval($maximum);
            } else {
                unset($newOptions[$factor]);
            }

        }

        // If our options have changed, update them.
        if( $options !== $newOptions ) {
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

        // The rating without the influence of visitors. Older reviews that have not been saved since may not have it.
        $base           = get_post_meta($id, '_wfr_rating_base', true);

        // Without an average rating of visitors, the rating equals the rating without their influence
        if( ! $rating ) {
            if( is_numeric($base) ) {
                update_post_meta( $id, 'rating', round(floatval($base), 1) );
            }
            return;
        }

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
