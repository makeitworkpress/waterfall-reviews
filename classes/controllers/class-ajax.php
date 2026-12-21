<?php
/**
 * This class is a container class helding several ajax powered functions,
 * such as functions for displaying charts and filtering reviews
 *
 * These are public, read-only actions that only return published data.
 */
namespace Waterfall_Reviews\Controllers;
use Waterfall_Reviews\Base as Base;
use Waterfall_Reviews\Views\Components as Components;

defined("ABSPATH") or die("Go eat veggies!");

class Ajax extends Base
{
    /**
     * The maximum number of reviews that can be compared at once
     */
    const MAX_TABLE_REVIEWS = 20;

    /**
     * The maximum number of reviews per page when filtering
     */
    const MAX_PER_PAGE = 100;

    /**
     * Registers our hooks. Is automatically performed upon initialization, as we extend the WFR_Base class
     */
    protected function register()
    {
        $this->actions = [
            ["wp_ajax_get_chart_data", "get_chart_data"],
            ["wp_ajax_nopriv_get_chart_data", "get_chart_data"],
            ["wp_ajax_load_tables", "load_tables"],
            ["wp_ajax_nopriv_load_tables", "load_tables"],
            ["wp_ajax_filter_reviews", "filter_reviews"],
            ["wp_ajax_nopriv_filter_reviews", "filter_reviews"],
        ];
    }

    /**
     * Verifies the nonce of a request.
     *
     * These actions only read public data, so for visitors the nonce is not a security measure. Moreover, nonces of
     * visitors are shared and may be outdated in cached pages, which would break the filters and charts. Hence, the
     * nonce is only enforced for logged-in users, where it prevents cross-site requests within their session.
     */
    private function verify_request()
    {
        if (!is_user_logged_in()) {
            return;
        }

        if (!check_ajax_referer("we-love-good-reviews", "nonce", false)) {
            wp_send_json_error(["message" => __("Your session has expired. Please reload the page.", "wfr")], 403);
        }
    }

    /**
     * Retrieves a string value from the request
     *
     * @param string $key The key
     * @return string The sanitized value, or an empty string
     */
    private function input($key)
    {
        return isset($_POST[$key]) && is_scalar($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : "";
    }

    /**
     * Retrieves the settings of the reviews that are targeted by a filter, as sent by the filter script.
     * These come from the client, so only the settings of the reviews component are accepted, sanitized against its schema.
     *
     * @param string $target The data id of the targeted reviews
     * @return array|false The sanitized settings, or false if none are given
     */
    private function reviews_settings($target)
    {
        if (!isset($_POST["settings"]) || !is_string($_POST["settings"]) || strlen($_POST["settings"]) > 20000) {
            return false;
        }

        $settings = json_decode(wp_unslash($_POST["settings"]), true);

        if (!is_array($settings) || !$settings) {
            return false;
        }

        // Unknown keys are dropped and the values are validated against the attribute schema of the reviews component
        $settings = Components\Reviews::sanitize_attributes($settings);
        $settings["target"] = $target;

        return $settings;
    }

    /**
     * Retrieves the chart data for a certain meta key
     */
    public function get_chart_data()
    {
        $this->verify_request();

        $args = [
            "categories" => wfr_parse_id_list($this->input("categories"), 100),
            "include" => wfr_parse_id_list($this->input("include"), 500),
            "meta" => sanitize_key($this->input("key")),
            "tags" => wfr_parse_id_list($this->input("tags"), 100),
            "weight" => true,
        ];

        // The charts component only returns data for meta keys that can be charted
        $chart = new Components\Charts($args);
        $data = $chart->get_chart_data();

        // Encodes floats with their shortest representation, such as 4.2 instead of 4.2000000000000002. The request ends after sending.
        @ini_set("serialize_precision", "-1");

        wp_send_json_success($data);
    }

    /**
     * Loads comparison tables for the selected reviews
     */
    public function load_tables()
    {
        $this->verify_request();

        $reviews = isset($_POST["reviews"]) && is_array($_POST["reviews"]) ? wfr_parse_id_list(wp_unslash($_POST["reviews"]), self::MAX_TABLE_REVIEWS) : [];

        // Without reviews, the tables component would load all reviews
        if (!$reviews) {
            wp_send_json_error(["message" => __("Select at least one review.", "wfr")], 400);
        }

        $view = $this->input("view");

        $args = [
            "attributes" => wfr_parse_key_list($this->input("attributes")),
            "categories" => wfr_parse_id_list($this->input("categories"), 100),
            "form" => false,
            "groups" => wfr_parse_key_list($this->input("groups")),
            "load" => true,
            "price" => false,
            "properties" => wfr_parse_key_list($this->input("properties")),
            "reviews" => $reviews, // Only published reviews are loaded by the component
            "tags" => wfr_parse_id_list($this->input("tags"), 100),
            "view" => in_array($view, ["tabs", "table"], true) ? $view : "tabs",
            "weight" => (bool) $this->input("weight"),
        ];

        $tables = new Components\Tables($args);

        wp_send_json_success($tables->render(false));
    }

    /**
     * Executes a filter action for use in filters
     */
    public function filter_reviews()
    {
        $this->verify_request();

        $number = intval($this->input("number"));

        $args = [
            "ep_integrate" => true, // We support elastic search if the plugin is installed
            "fields" => "ids",
            "has_password" => false, // Password protected reviews are not exposed through this public action
            "post_status" => "publish",
            "posts_per_page" => $number > 0 ? min($number, self::MAX_PER_PAGE) : (int) get_option("posts_per_page"),
            "post_type" => "reviews",
        ];

        $page = intval($this->input("page"));

        if ($page > 1) {
            $args["paged"] = $page;
        }

        // Our minimum and maximum prices
        $price_min = $this->input("price_min");
        $price_max = $this->input("price_max");
        $price_min = is_numeric($price_min) && floatval($price_min) > 0 ? floatval($price_min) : false;
        $price_max = is_numeric($price_max) && floatval($price_max) > 0 ? floatval($price_max) : false;

        if ($price_min !== false && $price_max !== false) {
            $args["meta_query"]["prices"] = [
                "compare" => "BETWEEN",
                "key" => "price",
                "type" => "DECIMAL(10,2)",
                "value" => [min($price_min, $price_max), max($price_min, $price_max)],
            ];
        } elseif ($price_min !== false || $price_max !== false) {
            $args["meta_query"]["prices"] = [
                "compare" => $price_min !== false ? ">=" : "<=",
                "key" => "price",
                "type" => "DECIMAL(10,2)",
                "value" => $price_min !== false ? $price_min : $price_max,
            ];
        }

        // Manual Rating
        $rating = $this->input("rating");

        if ($rating) {
            $maximum = isset($this->options["rating_maximum"]) && floatval($this->options["rating_maximum"]) > 0 ? floatval($this->options["rating_maximum"]) : 5;
            $smileys = ["frown" => 0, "meh" => 0.34, "smile" => 0.68]; // The thresholds used for smileys by the rating component

            if (isset($smileys[$rating])) {
                $value = round($smileys[$rating] * $maximum, 2);
                $compare = ">=";
            } else {
                $value = min(floatval($rating), $maximum);
                $compare = $value >= $maximum ? "=" : ">=";
            }

            // The minimum of the rating slider (1) includes all reviews, so it does not exclude reviews without a rating
            if ($value > 1) {
                $args["meta_query"][] = [
                    "compare" => $compare,
                    "key" => "rating",
                    "type" => "DECIMAL(10,2)",
                    "value" => $value,
                ];
            }
        }

        // Search fields, also used by ElasticPress
        $search = $this->input("search");

        if ($search) {
            $args["s"] = $search;
            $args["search_fields"] = [
                "meta" => [
                    "advantages",
                    "disadvantages",
                    "reviewed_item",
                    "summary",
                ],
                "post_title",
                "post_content",
                "post_excerpt",
                "taxonomies" => ["reviews_category"],
            ];
        }

        // Taxonomy terms or category archive
        $term = absint($this->input("term"));
        $category = absint($this->input("category"));

        if ($term || $category) {
            $args["tax_query"][] = [
                "taxonomy" => "reviews_category",
                "terms" => [$term ? $term : $category],
            ];
        }

        $target = preg_replace("/[^A-Za-z0-9_-]/", "", (string) $this->input("target")) ?: "wfr-reviews-component";
        $params = [
            "attributes" => [
                "class" => "archive-posts wfr-reviews-component",
                "data" => ["id" => $target],
            ],
        ];

        // The display settings of the targeted reviews block, shortcode or widget, which are used for the results
        $settings = $this->reviews_settings($target);
        $sort = $this->input("sort");

        if ($settings) {
            $params = Components\Reviews::settings_to_params($settings);
            $query = $params["query_args"];

            if ($number <= 0) {
                $args["posts_per_page"] = $settings["number"];
            }

            // The categories and tags the reviews are limited to also limit the filtered results
            if (isset($query["tax_query"])) {
                $args["tax_query"] = array_merge($query["tax_query"], isset($args["tax_query"]) ? $args["tax_query"] : []);
            }

            foreach (["post__in", "post__not_in"] as $key) {
                if (isset($query[$key])) {
                    $args[$key] = $query[$key];
                }
            }

            // An offset overrides the page, so the page is included in the offset
            if ($settings["offset"] > 0) {
                $args["offset"] = $settings["offset"] + (max(1, $page) - 1) * $args["posts_per_page"];
                $args["wfr_offset"] = $settings["offset"];
            }

            // Without a sorting option in the filter, the sorting of the reviews is used
            $sort = $sort ? $sort : $settings["sort"];
        }

        // Sorting, after the meta queries so these are merged
        if ($sort) {
            $args = wfr_sorting_arguments($args, $sort);
        }

        // The ids of all matching reviews, used by charts that follow the filter
        $posts = array_map("intval", get_posts(array_diff_key(wp_parse_args(["fields" => "ids", "posts_per_page" => 500, "paged" => 1, "no_found_rows" => true], $args), ["offset" => true])));

        $params["query_args"] = $args;
        $reviews = new Components\Reviews($params);

        // Send our filtered results
        wp_send_json_success([
            "html" => $reviews->render(false),
            "posts" => $posts,
        ]);
    }
}
