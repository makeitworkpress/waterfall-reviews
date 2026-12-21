<?php
/**
 * Displays our review summary
 */
defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

if( ! $summary['description'] && ! $summary['advantages'] && ! $summary['disadvantages'] ) {
    return;
} ?>
<div class="wfr-summary">

    <?php if( $summary['description'] ) { ?>
        <p class="wfr-summary-description">
            <?php echo wp_kses_post($summary['description']); ?>
        </p>
    <?php } ?>

    <?php if( $summary['advantages'] || $summary['disadvantages'] ) { ?>
        <div class="wfr-summary-details">
            <?php foreach( ['advantages', 'disadvantages'] as $aspect ) { ?>

                <?php if( $summary[$aspect] ) { ?>
                    <div class="summary-column">
                        <?php if( $summary[$aspect . '_title'] ) { ?>
                            <h4><?php echo esc_html($summary[$aspect . '_title']); ?></h4>
                        <?php } ?>

                        <ul class="<?php echo esc_attr($aspect); ?>">
                            <?php foreach( $summary[$aspect] as $item ) { ?>
                                <li>
                                    <i class="fa fa-<?php echo $aspect == 'advantages' ? 'check' : 'times'; ?>"></i>
                                    <?php echo esc_html($item); ?>
                                </li>
                            <?php } ?>
                        </ul>
                    </div>
                <?php } ?>

            <?php } ?>
        </div>
    <?php } ?>

</div>
