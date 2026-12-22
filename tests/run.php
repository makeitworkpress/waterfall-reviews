<?php
/**
 * Tests for the calculation of ratings: the overall rating from weighted criteria, the influence of visitors, and the
 * visitor rating from the ratings in comments.
 *
 * The tests run against an installed WordPress site with Waterfall and this plugin active, and remove the data they create.
 * The options of the site are changed during the tests and restored afterwards. Run them from the command line, with the
 * path to wp-load.php (defaults to the WordPress root of this plugin):
 *
 *     php tests/run.php [/path/to/wp-load.php] [host]
 *
 * The host is the domain of the (main) site, required for a multisite. Exits with 1 if a test fails.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}

$wp_load = $argv[1] ?? dirname(__DIR__, 4) . '/wp-load.php';
$_SERVER['HTTP_HOST'] = $argv[2] ?? 'localhost';
$_SERVER['SERVER_NAME'] = $_SERVER['HTTP_HOST'];
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

require $wp_load;

use Waterfall_Reviews\Controllers\Score;

$wfr_tests = [];

/**
 * Registers a test
 */
function wfr_test(string $name, callable $test): void
{
    global $wfr_tests;
    $wfr_tests[$name] = $test;
}

/**
 * Checks that two values are equal within a test
 */
function wfr_assert_equals($expected, $actual, string $message): void
{
    if ($expected != $actual) {
        throw new RuntimeException($message . ': expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

/**
 * Runs a test with rating options and a review, and removes the review and restores the options afterwards
 *
 * @param array    $options The rating options
 * @param array    $meta    The meta of the review
 * @param callable $test    The test, which receives the scoring controller and the review id
 */
function wfr_with_review(array $options, array $meta, callable $test): void
{
    $saved = get_option('waterfall_options', []);
    $review = 0;

    try {
        update_option('waterfall_options', array_merge(is_array($saved) ? $saved : [], $options));

        // The controller reads the options when it is created
        $score = new Score();
        $review = wp_insert_post(['post_type' => 'reviews', 'post_status' => 'draft', 'post_title' => 'Rating test review']);

        foreach ($meta as $key => $value) {
            update_post_meta($review, $key, $value);
        }

        $test($score, $review);
    } finally {
        if ($review) {
            wp_delete_post($review, true);
        }

        update_option('waterfall_options', $saved);
    }
}

$wfr_options = [
    'rating_calculation' => 'automatic',
    'rating_criteria' => [['name' => 'Design', 'weight' => 2], ['name' => 'Price', 'weight' => 1]],
    'rating_visitors_influence' => 'overall',
    'rating_weight_ratio' => 1,
];

/**
 * 1. The overall rating is the weighted average of the criteria, and visitors influence it once
 */
wfr_test('the rating weighs the criteria and visitors, also when saved again', function () use ($wfr_options) {
    wfr_with_review($wfr_options, ['design_rating' => 4, 'price_rating' => 1, 'visitors_rating' => 5], function ($score, $review) {
        // (4 * 2 + 1 * 1) / 3 = 3, with visitors (3 + 5) / 2 = 4
        $score->snapshot_rating($review);
        $score->score($review);
        wfr_assert_equals(3.0, (float) get_post_meta($review, '_wfr_rating_base', true), 'the rating of the criteria');
        wfr_assert_equals(4.0, (float) get_post_meta($review, 'rating', true), 'the rating with visitors');

        // Saving again should not add the influence of visitors again
        $score->snapshot_rating($review);
        $score->score($review);
        wfr_assert_equals(4.0, (float) get_post_meta($review, 'rating', true), 'the rating after saving again');
    });
});

/**
 * 2. The visitor rating is the average of the approved comments with a rating, and updates the overall rating
 */
wfr_test('the visitor rating is the average of approved ratings', function () use ($wfr_options) {
    wfr_with_review($wfr_options, ['design_rating' => 4, 'price_rating' => 1], function ($score, $review) {
        $score->snapshot_rating($review);
        $score->score($review);

        $comments = [];
        foreach (['5' => 1, '3' => 1, '1' => 0] as $rating => $approved) {
            $comment = wp_insert_comment(['comment_post_ID' => $review, 'comment_content' => 'Rating ' . $rating, 'comment_approved' => $approved]);
            add_comment_meta($comment, 'rating', (int) $rating);
            $comments[] = $comment;
        }

        // Replies that are not counted are ignored as well
        $reply = wp_insert_comment(['comment_post_ID' => $review, 'comment_content' => 'Reply', 'comment_approved' => 1]);
        add_comment_meta($reply, 'rating', 1);
        add_comment_meta($reply, 'rating_not_counted', 1);

        $score->update_visitor_ratings($review);

        // The unapproved rating of 1 is not counted: (5 + 3) / 2 = 4, with the criteria (3 + 4) / 2 = 3.5
        wfr_assert_equals(4.0, (float) get_post_meta($review, 'visitors_rating', true), 'the visitor rating');
        wfr_assert_equals(3.5, (float) get_post_meta($review, 'rating', true), 'the overall rating');
    });
});

$wfr_failures = 0;

foreach ($wfr_tests as $name => $test) {
    try {
        $test();
        echo "PASS  $name\n";
    } catch (Throwable $exception) {
        $wfr_failures++;
        echo "FAIL  $name: " . $exception->getMessage() . "\n";
    }
}

exit($wfr_failures ? 1 : 0);
