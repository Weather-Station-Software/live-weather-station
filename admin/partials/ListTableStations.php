<?php
/**
 * @since 3.0.0
 */

use WeatherStation\UI\ListTable\Stations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables are local.
$stationsListTable = new Stations();
$stationsListTable->prepare_items();

?>
<div class="wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e('Stations', 'live-weather-station');?></h1>
    <a href="#" class="page-title-action add-trigger" role="button" aria-expanded="false" aria-controls="lws-add-panel"><?php esc_html_e('Add', 'live-weather-station'); ?></a>
    <?php live_weather_station_admin_header_end(); ?>
    <?php settings_errors(); ?>
    <div class="add-text" id="lws-add-panel" style="display:none;">
        <div class="metabox-holder">
            <div class="postbox-container" style="width: 100%;margin-right: 10px;">
                <?php include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/ChooseStationType.php'); ?>
            </div>
        </div>
    </div>
    <?php $stationsListTable->views(); ?>
    <form id="stations-filter" method="get">
        <input type="hidden" name="page" value="lws-stations" />
        <?php $stationsListTable->display(); ?>
    </form>
    <?php ob_start(); ?>
        jQuery(document).ready(function($) {
            $(".add-trigger").on("click", function(e) {
                e.preventDefault();
                var trigger = $(this);
                trigger.attr("aria-expanded", trigger.attr("aria-expanded") === "true" ? "false" : "true");
                $(".add-text").slideToggle(400);
            });
        });
    <?php wp_print_inline_script_tag((string)ob_get_clean()); ?>
</div>