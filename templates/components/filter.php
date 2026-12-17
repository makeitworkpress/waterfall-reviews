<?php
/**
 * Displays our filter form
 * Only applies if a reviews element is near
 */
defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

$id = $filter['id']; // Unique prefix for field ids, so multiple filters can be on one page
?>
<form class="wfr-filter <?php if($filter['instant']) { echo 'wfr-instant-filter'; } ?>" data-category="<?php echo esc_attr($filter['category']); ?>" data-target="<?php echo esc_attr($filter['target']); ?>">

    <?php if( $filter['sort'] ) { ?>
        <p class="wfr-filter-sort wfr-filter-field">
            <?php if( $filter['sort_label'] ) { ?>
                <label for="<?php echo esc_attr($id); ?>-sort"><?php echo esc_html($filter['sort_label']); ?></label>
            <?php } ?>
            <select name="sort" id="<?php echo esc_attr($id); ?>-sort">
                <option value=""><?php esc_html_e('Select', 'wfr'); ?></option>
                <?php foreach( $filter['sortOptions'] as $option => $name ) { ?>
                    <option value="<?php echo esc_attr($option); ?>"><?php echo esc_html($name); ?></option>
                <?php } ?>
            </select>
        </p>
    <?php } ?>

    <?php if( $filter['search'] ) { ?>
        <p class="wfr-filter-search wfr-filter-field">
            <?php if( $filter['search_label'] ) { ?>
                <label for="<?php echo esc_attr($id); ?>-search"><?php echo esc_html($filter['search_label']); ?></label>
            <?php } ?>
            <input name="search" id="<?php echo esc_attr($id); ?>-search" type="search" placeholder="<?php echo esc_attr($filter['searchPlaceholder']); ?>">
        </p>
    <?php } ?>

    <?php if( $filter['price'] ) { ?>
        <p class="wfr-filter-price wfr-filter-field">
            <?php if( $filter['price_label'] ) { ?>
                <label for="<?php echo esc_attr($id); ?>-price"><?php echo esc_html($filter['price_label']); ?></label>
            <?php } ?>
            <input name="price_min" id="<?php echo esc_attr($id); ?>-price" type="number" min="0" step="any" placeholder="<?php esc_attr_e('min', 'wfr'); ?>" />
            <input name="price_max" type="number" min="0" step="any" placeholder="<?php esc_attr_e('max', 'wfr'); ?>" />
        </p>
    <?php } ?>

    <?php if( $filter['rating'] ) { ?>
        <p class="wfr-filter-rating wfr-filter-field">
            <label for="<?php echo esc_attr($id); ?>-rating"><?php echo esc_html($filter['rating_label']); ?></label>
            <?php if( $filter['ratingStyle'] == 'smileys' ) { ?>
                <input name="rating" id="<?php echo esc_attr($id); ?>-rating" type="radio" value="frown" /><i class="fa fa-frown-o"></i>
                <input name="rating" type="radio" value="meh" /><i class="fa fa-meh-o"></i>
                <input name="rating" type="radio" value="smile" /><i class="fa fa-smile-o"></i>
            <?php } else { ?>
                <input name="rating" id="<?php echo esc_attr($id); ?>-rating" type="range" min="1" max="<?php echo esc_attr($filter['ratingMax']); ?>" value="<?php echo esc_attr($filter['rating_min']); ?>" data-style="<?php echo esc_attr($filter['ratingStyle']); ?>" />
                <span class="wfr-range-value"><?php echo esc_html($filter['rating_min']); ?></span>
            <?php } ?>
        </p>
    <?php } ?>

    <?php if( $filter['taxonomy'] && $filter['terms'] ) { ?>
        <p class="wfr-filter-taxonomy wfr-filter-field">
            <?php if( $filter['taxonomy_label'] ) { ?>
                <label for="<?php echo esc_attr($id); ?>-term"><?php echo esc_html($filter['taxonomy_label']); ?></label>
            <?php } ?>
            <select name="term" id="<?php echo esc_attr($id); ?>-term">
                <option value=""><?php esc_html_e('Select', 'wfr'); ?></option>
                <?php foreach( $filter['terms'] as $term_id => $name ) { ?>
                    <option value="<?php echo esc_attr($term_id); ?>"><?php echo esc_html($name); ?></option>
                <?php } ?>
            </select>
        </p>
    <?php } ?>

    <?php if( ! $filter['instant'] ) { ?>
        <input type="submit" value="<?php echo esc_attr($filter['label']); ?>">
    <?php } ?>

</form>
