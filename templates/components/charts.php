<?php
/**
 * Displays a chart or a selectable chart
 */
defined( 'ABSPATH' ) or die( 'Go eat veggies!' );
?>
<div class="wfr-charts<?php echo esc_attr($charts['class']); ?>" <?php if($charts['id']) { echo 'id="' . esc_attr($charts['id']) . '"'; } ?>>
    <?php if( $charts['form'] ) { ?>
        <form class="wfr-chart-selector" data-categories="<?php echo esc_attr($charts['categories']); ?>" data-tags="<?php echo esc_attr($charts['tags']); ?>" data-include="<?php echo esc_attr($charts['include']); ?>">
            <label><?php echo esc_html($charts['label']); ?></label>
            <select name="wfr_chart_data_source">
                <option value=""><?php echo esc_html($charts['select']); ?></option>
                <?php foreach( $charts['selector_groups'] as $group ) { ?>
                    <optgroup label="<?php echo esc_attr($group['label']); ?>">
                        <?php foreach( $group['options'] as $value => $label ) { ?>
                            <option value="<?php echo esc_attr($value); ?>"<?php selected($value, $charts['meta']); ?>><?php echo esc_html($label); ?></option>
                        <?php } ?>
                    </optgroup>
                <?php } ?>
            </select>
        </form>
    <?php } ?>
    <div class="wfr-charts-wrapper">
        <div class="wfr-load-ellipsis">
            <span></span>
            <span></span>
            <span></span>
            <span></span>
        </div>
        <canvas class="wfr-charts-chart"></canvas>
    </div>
    <?php if( $charts['weight'] ) { ?>
        <form class="wfr-charts-weight">
            <button class="wfr-charts-normal atom atom-button atom-button-small active"><?php echo esc_html($charts['normal']); ?></button>
            <button class="wfr-charts-weighted atom atom-button atom-button-small"><?php echo esc_html($charts['weighted']); ?></button>
        </form>
    <?php } ?>
    <?php if( $charts['data'] && $charts['id'] ) { ?>
        <script>window[<?php echo wp_json_encode('chart' . $charts['id']); ?>] = <?php echo Waterfall_Reviews\Views\Components\Charts::encode_data($charts['data'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;</script>
    <?php } ?>
</div>
