<?php

use WeatherStation\System\Logs\Logger;

/**
 * @package Admin\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included from a function scope: its variables are local.
$color = Logger::get_color($log['level']);
if ($color != '') {
    $color = 'style="color:' . esc_attr($color) . '"';
}
$title = '<i ' . $color . ' class="' . LIVE_WEATHER_STATION_FAS . ' fa-fw ' . esc_attr(Logger::get_icon($log['level'])) . '"></i>&nbsp;' . esc_html(Logger::get_name($log['level'])) . ' (#' . absint($log['id']) . ')';

?>

<div class="wrap">
    <h2><?php echo wp_kses_post($title);?></h2>
    <?php live_weather_station_admin_header_end(); ?>
    <br />
    <p>
        <strong><?php echo esc_html(sprintf(/* translators: %s: name of a field, followed by its value; keep the colon (French puts a no-break space before it) */ __('%s:', 'live-weather-station'), __('Timestamp', 'live-weather-station'))); ?></strong>&nbsp;<?php echo esc_html($log['displayed_timestamp']);?>
        <br />
        <strong><?php echo esc_html(sprintf(/* translators: %s: name of a field, followed by its value; keep the colon (French puts a no-break space before it) */ __('%s:', 'live-weather-station'), __('System', 'live-weather-station'))); ?></strong>&nbsp;<?php echo esc_html($log['system']);?> <?php echo esc_html($log['version']);?>
        <br />
        <strong><?php echo esc_html(sprintf(/* translators: %s: name of a field, followed by its value; keep the colon (French puts a no-break space before it) */ __('%s:', 'live-weather-station'), __('Service', 'live-weather-station'))); ?></strong>&nbsp;<?php echo esc_html($log['service']);?>
    </p>
    <p>
        <strong><?php echo esc_html(sprintf(/* translators: %s: name of a field, followed by its value; keep the colon (French puts a no-break space before it) */ __('%s:', 'live-weather-station'), __('Station', 'live-weather-station'))); ?></strong>&nbsp;<?php echo esc_html($log['device_name']);?> (<?php echo esc_html($log['device_id']);?>)
        <br />
        <strong><?php echo esc_html(sprintf(/* translators: %s: name of a field, followed by its value; keep the colon (French puts a no-break space before it) */ __('%s:', 'live-weather-station'), __('Module', 'live-weather-station'))); ?></strong>&nbsp;<?php echo esc_html($log['module_name']);?> (<?php echo esc_html($log['module_id']);?>)
    </p>
    <p>
        <strong><?php echo esc_html(sprintf(/* translators: %s: name of a field, followed by its value; keep the colon (French puts a no-break space before it) */ __('%s:', 'live-weather-station'), __('Error code', 'live-weather-station'))); ?></strong>&nbsp;<?php echo esc_html($log['code']);?>
        <br />
        <strong><?php echo esc_html(sprintf(/* translators: %s: name of a field, followed by its value; keep the colon (French puts a no-break space before it) */ __('%s:', 'live-weather-station'), __('Full message', 'live-weather-station'))); ?></strong>&nbsp;
        <br />
        <textarea readonly aria-label="<?php esc_attr_e('Message', 'live-weather-station'); ?>" cols="80" rows="8" style="font-family:Consolas,Monaco,Lucida Console,Liberation Mono,DejaVu Sans Mono,Bitstream Vera Sans Mono,Courier New, monospace;"><?php echo esc_textarea($log['message']);?></textarea>
    </p>
</div>