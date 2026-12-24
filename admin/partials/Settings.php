<?php
/**
 * @package Admin\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included from a function scope: its variables are local.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab selection restricted to an allowlist just below, no state change
$active_tab = (isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'general');
if (!in_array($active_tab, array('general', 'services', 'display', 'styles', 'thresholds', 'history', 'system', 'maintenance'), true)) {
    $active_tab = 'general';
}
$tabs = array('general' => __('General', 'live-weather-station'), 'services' => __('Services', 'live-weather-station'));
if ((bool)get_option('live_weather_station_advanced_mode')) {
    $tabs['display'] = __('Display', 'live-weather-station');
    $tabs['styles'] = __('Styles', 'live-weather-station');
    $tabs['thresholds'] = __('Thresholds', 'live-weather-station');
    $tabs['history'] = __('History', 'live-weather-station');
    $tabs['system'] = __('System', 'live-weather-station');
    $tabs['maintenance'] = __('Maintenance', 'live-weather-station');
}


?>

<div class="wrap">

    <h1><?php esc_html_e('Settings', 'live-weather-station');?></h1>
    <?php live_weather_station_admin_header_end(); ?>
    <?php settings_errors(); ?>

    <nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e('Settings', 'live-weather-station'); ?>">
        <?php foreach ($tabs as $tab_slug => $tab_label) { ?>
            <a href="<?php echo esc_url(live_weather_station_get_admin_page_url('lws-settings', null, $tab_slug)); ?>" class="nav-tab<?php echo ($active_tab === $tab_slug ? ' nav-tab-active' : ''); ?>"<?php echo ($active_tab === $tab_slug ? ' aria-current="page"' : ''); ?>><?php echo esc_html($tab_label); ?></a>
        <?php } ?>
    </nav>

    <form action="<?php echo esc_url(live_weather_station_get_admin_page_url('lws-settings', null, $active_tab)); ?>" method="POST">
        <?php if ($active_tab !== 'general' && $active_tab !== 'services' && $active_tab !== 'maintenance') { ?>
            <?php do_settings_sections('lws_'.$active_tab); ?>
            <?php settings_fields($active_tab);?>
            <?php if ($active_tab === 'styles') { ?>
                <?php include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/SettingsStyles.php'); ?>
            <?php } ?>
            <p class="submit"><?php submit_button(null, 'primary', 'submit', false); ?> &nbsp;&nbsp;&nbsp; <?php submit_button(__('Reset to Defaults', 'live-weather-station'), 'secondary', 'reset', false); ?></p>
        <?php } ?>
    </form>
    <?php if ($active_tab === 'general') { ?>
        <?php include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/SettingsGeneral.php'); ?>
    <?php } ?>
    <?php if ($active_tab === 'services') { ?>
        <?php $this->_services->get(); ?>
    <?php } ?>
    <?php if ($active_tab === 'maintenance') { ?>
        <?php include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/SettingsMaintenance.php'); ?>
    <?php } ?>
    <?php if ($active_tab === 'history') { ?>
        <?php include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/SettingsHistory.php'); ?>
    <?php } ?>

</div>