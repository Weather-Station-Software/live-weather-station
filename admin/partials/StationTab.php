<?php
/**
 * @package Admin\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included from a function scope: its variables are local.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab selector, sanitized with sanitize_key(), no state change
$active_tab = (isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'view');
$station_tabs = array(
    'view' => array('label' => __('Station details', 'live-weather-station'), 'args' => array('action'=>'manage', 'tab'=>'view', 'service'=>'station')),
    'current' => array('label' => __('Current records', 'live-weather-station'), 'args' => array('action'=>'shortcode', 'tab'=>'current', 'service'=>'station')),
    'daily' => array('label' => __('Daily data', 'live-weather-station'), 'args' => array('action'=>'shortcode', 'tab'=>'daily', 'service'=>'station')),
    'yearly' => array('label' => __('Historical data', 'live-weather-station'), 'args' => array('action'=>'shortcode', 'tab'=>'yearly', 'service'=>'station')),
    'climat' => array('label' => __('Climatological data', 'live-weather-station'), 'args' => array('action'=>'shortcode', 'tab'=>'climat', 'service'=>'station')),
);


?>

<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e('Station', 'live-weather-station'); ?>">
    <?php foreach ($station_tabs as $station_tab_slug => $station_tab) { ?>
        <a href="<?php echo esc_url(live_weather_station_re_get_admin_page_url($station_tab['args'])); ?>" class="nav-tab<?php echo ($active_tab === $station_tab_slug ? ' nav-tab-active' : ''); ?>"<?php echo ($active_tab === $station_tab_slug ? ' aria-current="page"' : ''); ?>><?php echo esc_html($station_tab['label']); ?></a>
    <?php } ?>
</nav>