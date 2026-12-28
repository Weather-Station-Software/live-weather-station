<?php
/**
 * @since 3.0.0
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
    <h2><?php esc_html_e('Requirements', 'live-weather-station');?></h2>
    <?php live_weather_station_admin_header_end(); ?>
    <div>
        <div id="wpcom-stats-meta-box-container" class="metabox-holder">
            <?php
                wp_nonce_field( 'closedpostboxes', 'closedpostboxesnonce', true );
                wp_nonce_field( 'meta-box-order', 'meta-box-order-nonce', true );
            ?>
            <?php ob_start(); ?>
                jQuery(document).ready( function($) {
                    jQuery('.if-js-closed').removeClass('if-js-closed').addClass('closed');
                    if(typeof postboxes !== 'undefined')
                        postboxes.add_postbox_toggles( 'lws-requirements' );
                });
            <?php wp_print_inline_script_tag((string)ob_get_clean()); ?>
            <div class="postbox-container" style="width: 100%;margin-right: 10px;">
                <?php include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/DetailedRequirements.php'); ?>
            </div>
        </div>
    </div>
</div>