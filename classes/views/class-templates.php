<?php
/**
 * Adds the block templates for reviews to block themes, such as Waterfall when its block theme is enabled under Theme Options, General.
 * The templates are in templates/blocks and can be customized in the site editor, under Appearance, Editor, Templates.
 *
 * The templates reflect the default lay-out of reviews in the classic theme. Blocks with the class wfr-automatic, such as the
 * rating and summary in the single review template, are not displayed for reviews with Manual Editing enabled, as within the classic theme.
 */
namespace Waterfall_Reviews\Views;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Templates extends \Waterfall_Reviews\Base {

    /**
     * The class for blocks that are hidden for reviews with manual editing
     */
    const AUTOMATIC = 'wfr-automatic';

    /**
     * Registers our hooks
     */
    protected function register() {
        $this->actions = [
            ['init', 'register_templates']
        ];

        $this->filters = [
            ['render_block', 'hide_automatic_blocks', 10, 2]
        ];
    }

    /**
     * Returns the templates, with the file in templates/blocks that contains the template
     *
     * @return array The templates, as slug => properties
     */
    private function get_templates() {
        $archive = ['file' => 'archive-reviews', 'description' => __('Displays the reviews of a review archive.', 'wfr')];

        return apply_filters( 'wfr_block_templates', [
            'single-reviews'            => ['file' => 'single-reviews', 'title' => __('Single Review', 'wfr'), 'description' => __('Displays a single review, with its rating and summary.', 'wfr')],
            'archive-reviews'           => ['title' => __('Reviews Archive', 'wfr')] + $archive,
            'taxonomy-reviews_category' => ['title' => __('Review Category Archive', 'wfr')] + $archive,
            'taxonomy-reviews_tag'      => ['title' => __('Review Tag Archive', 'wfr')] + $archive
        ] );
    }

    /**
     * Registers the templates for block themes. Classic themes use the PHP templates of the theme.
     */
    public function register_templates() {
        if( ! function_exists('register_block_template') || ! wp_is_block_theme() ) {
            return;
        }

        foreach( $this->get_templates() as $slug => $template ) {
            $file = WFR_PATH . 'templates/blocks/' . sanitize_file_name( $template['file'] ) . '.html';

            if( ! is_readable($file) ) {
                continue;
            }

            $registered = register_block_template( 'waterfall-reviews//' . $slug, [
                'title'         => $template['title'],
                'description'   => $template['description'],
                'content'       => (string) file_get_contents( $file )
            ] );

            // WordPress marks registered templates as custom templates, which can be selected for any post. These templates follow the template hierarchy instead.
            if( $registered instanceof \WP_Block_Template ) {
                $registered->is_custom = false;
            }
        }
    }

    /**
     * Hides the blocks that are automatically added to reviews, for reviews with manual editing
     *
     * @param string $content   The rendered block
     * @param array  $block     The parsed block
     *
     * @return string The rendered block
     */
    public function hide_automatic_blocks( $content, $block ) {
        if( empty($block['attrs']['className']) || ! is_string($block['attrs']['className']) || ! is_singular('reviews') ) {
            return $content;
        }

        if( ! in_array( self::AUTOMATIC, explode(' ', $block['attrs']['className']), true ) ) {
            return $content;
        }

        return get_post_meta( get_queried_object_id(), 'manual_editing', true ) == true ? '' : $content;
    }

}
