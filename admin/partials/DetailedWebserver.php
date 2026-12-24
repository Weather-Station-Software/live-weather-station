<?php
/**
 * @package Admin\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.1.0
 */

use WeatherStation\System\Environment\Manager as Env;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// This template shows the server host, IP, document root and database user: administrators only.
if ( ! current_user_can( live_weather_station_manage_capability() ) ) {
	return;
}
?>
<div id="normal-sortables" class="meta-box-sortables ui-sortable">
    <div id="referrers" class="postbox ">
        <div class="handlediv" title="<?php esc_attr_e('Click to toggle', 'live-weather-station'); ?>"><br></div>
        <h3 class="hndle"><span><?php esc_html_e('Webserver', 'live-weather-station');?></span></h3>
        <div class="inside">
            <table cellspacing="10" width="99%">
                <tbody>
                <tr>
                    <td width="10%"></td><td width="20px"><i style="color:#999999" class="<?php echo esc_attr(LIVE_WEATHER_STATION_FAS);?> fa-lg fa-window-maximize"></i></td>
                    <td><?php echo esc_html(sprintf(/* translators: 1: name of the web server software, 2: name of the server API (for instance PHP-FPM) */ __('%1$s with %2$s', 'live-weather-station'), Env::webserver_software_name(), Env::webserver_api())); ?></td>
                </tr>
                <tr>
                    <td width="10%"></td><td width="20px"><i style="color:#999999" class="<?php echo esc_attr(LIVE_WEATHER_STATION_FAS);?> fa-lg fa-bolt"></i></td>
                    <td><?php echo esc_html(sprintf(/* translators: 1: web protocol (for instance HTTPS), 2: port number */ __('%1$s on port %2$s', 'live-weather-station'), Env::webserver_protocol(), Env::webserver_port())); ?></td>
                </tr>
                <tr>
                    <td width="10%"></td><td width="20px"><i style="color:#999999" class="<?php echo esc_attr(LIVE_WEATHER_STATION_FAS);?> fa-<?php echo esc_attr(LIVE_WEATHER_STATION_FA5 ? 'hdd' : 'hdd-o');?>"></i></td>
                    <td><?php echo esc_html__('Document root', 'live-weather-station').' <code>'.esc_html(Env::webserver_document_root()).'</code>'; ?></td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>