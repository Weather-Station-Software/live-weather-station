<?php
/**
 * @since 3.0.7
 */

use WeatherStation\System\Help\Changelog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
    <h2><?php echo esc_html__('Changelog', 'live-weather-station'); ?></h2>
    <?php live_weather_station_admin_header_end(); ?>
    <div class="lws-changelog">
        <?php
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Changelog::html() escapes each part.
        echo Changelog::html();
        ?>
    </div>
</div>