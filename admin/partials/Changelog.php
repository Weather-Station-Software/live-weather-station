<?php
/**
 * @package Admin\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.0.7
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
    <h2><?php echo esc_html__('Changelog', 'live-weather-station'); ?></h2>
    <?php live_weather_station_admin_header_end(); ?>
    <div class="markdown">
        <style type="text/css">
            .markdown ul {
                list-style-type: disc !important;
                padding-left: 40px !important;
            }
        </style>
        <?php echo wp_kses_post(do_shortcode('[live-weather-station-changelog]')); ?>
    </div>
</div>