<?php
/**
 * Displays a rating component
 */
defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

if( ! isset($rating['ratings']) ) {
    return;
} ?>

<div class="wfr-rating <?php echo esc_attr($rating['class']); ?>">
    <?php if( ! $rating['ratings'] ) { ?>
        <?php if( $rating['nothing'] ) { ?>
            <p><?php echo esc_html($rating['nothing']); ?></p>
        <?php } ?>
    <?php } else { ?>
        <?php foreach($rating['ratings'] as $element ) { ?>
            <div class="wfr-rating-source wfr-source-<?php echo esc_attr($element['source']); ?>">
                <div class="wfr-rating-element wfr-style-<?php echo esc_attr($rating['style']); ?>">

                    <?php if( $element['name'] && $rating['names'] ) { ?>
                        <div class="wfr-rating-name">
                            <?php echo esc_html($element['name']); ?>
                        </div>
                    <?php } ?>

                    <div class="wfr-rating-display">
                        <?php echo $element['display']; /* Escaped while building the display */ ?>
                    </div>

                </div>

            </div>
        <?php } ?>
    <?php } ?>
</div>
