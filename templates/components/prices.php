<?php
/**
 * Displays our price(s)
 */
defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

if( ! $prices['prices'] ) {
    return;
} ?>
<div class="wfr-prices">
    <?php foreach( $prices['prices'] as $price ) { ?>
        <?php $schema = $prices['schema'] && ( ! isset($price['schema']) || $price['schema'] ); ?>
        <div class="wfr-price <?php echo esc_attr($price['class']); ?>"<?php if($schema) { ?> itemprop="offers" itemscope="itemscope" itemtype="http://schema.org/Offer"<?php } ?>>
            <?php if( $schema && ! empty($price['code']) ) { ?>
                <meta itemprop="priceCurrency" content="<?php echo esc_attr($price['code']); ?>" />
            <?php } ?>
            <?php if( $price['name'] ) { ?>
                <span class="wfr-price-name"<?php if($schema) { ?> itemprop="name"<?php } ?>>
                    <?php echo esc_html($price['name']); ?>
                </span>
            <?php } ?>
            <span class="wfr-price-value">
                <?php if( $price['prefix'] ) { ?>
                    <span class="wfr-price-prefix">
                        <?php echo esc_html($price['prefix']); ?>
                    </span>
                <?php } ?>
                <?php if( $price['currency'] ) { ?>
                    <span class="wfr-price-currency"><?php echo esc_html( trim($price['currency']) ); ?></span>
                <?php } ?>
                <span class="wfr-price-number"<?php if($schema) { ?> itemprop="price"<?php } ?>>
                    <?php echo esc_html($price['value']); ?>
                </span>
                <?php if( $price['unit'] ) { ?>
                    <span class="wfr-price-unit">
                        <?php echo esc_html($price['unit']); ?>
                    </span>
                <?php } ?>
            </span>
            <?php
                // Rendered and escaped by the WP Components button atom
                if( $price['button'] ) { echo $price['button']; }
            ?>
        </div>
    <?php } ?>
</div>
