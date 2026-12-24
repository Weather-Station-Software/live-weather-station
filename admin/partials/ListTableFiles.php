<?php
/**
 * @package Admin\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.7.0
 */

use WeatherStation\UI\ListTable\File;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included from a function scope: its variables are local.
$upload_allowed = (bool)get_option('live_weather_station_upload_allowed');
$file_list_table = new File();
$file_list_table->prepare_items();

?>
<div class="wrap">
    <?php if ($upload_allowed) { ?>
        <h1 class="wp-heading-inline"><?php esc_html_e('Export/Import files', 'live-weather-station');?></h1>
        <a href="#" class="page-title-action add-trigger" role="button" aria-expanded="false" aria-controls="lws-add-panel"><?php esc_html_e('Add', 'live-weather-station'); ?></a>
    <?php } else { ?>
        <h1><?php esc_html_e('Export/Import files', 'live-weather-station');?></h1>
    <?php } ?>
    <?php live_weather_station_admin_header_end(); ?>
    <?php settings_errors(); ?>
    <?php if ($upload_allowed) { ?>
        <div class="add-text" id="lws-add-panel" style="display:none;">
            <div class="metabox-holder">
                <div class="postbox-container" style="width: 100%;margin-right: 10px;">
                    <?php include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/ChooseFileToAdd.php'); ?>
                </div>
            </div>
        </div>
    <?php } ?>
    <?php $file_list_table->views(); ?>
    <form id="files-filter" method="get">
        <input type="hidden" name="page" value="lws-files" />
        <?php $file_list_table->display(); ?>
    </form>

    <script type="text/javascript">
        jQuery(document).ready(function($) {
            $(".add-trigger").on("click", function(e) {
                e.preventDefault();
                var trigger = $(this);
                trigger.attr("aria-expanded", trigger.attr("aria-expanded") === "true" ? "false" : "true");
                $(".add-text").slideToggle(400);
            });
        });
    </script>
</div>