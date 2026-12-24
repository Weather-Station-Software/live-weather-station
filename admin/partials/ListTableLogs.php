<?php
/**
 * @package Admin\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 2.8.0
 */

use WeatherStation\UI\ListTable\Log;
use WeatherStation\System\Plugin\SiteHealth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included from a function scope: its variables are local.
$logListTable = new Log();
$logListTable->prepare_items();

$report_url = wp_nonce_url(add_query_arg(array('page' => 'lws-events', 'lws-report' => '1'), admin_url('admin.php')), 'lws-support-report');
$show_report = false;
if (current_user_can(live_weather_station_manage_capability()) && isset($_GET['lws-report']) && isset($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'lws-support-report')) {
    $show_report = true;
    wp_enqueue_script('lws-clipboard');
    wp_add_inline_script('lws-clipboard', 'jQuery(document).ready(function($) { new ClipboardJS(".lws-copy-report-button"); });');
}

?>
<div class="wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e('Events log', 'live-weather-station');?></h1>
    <a href="<?php echo esc_url($report_url);?>" class="page-title-action"><?php esc_html_e('Support report', 'live-weather-station');?></a>
    <?php live_weather_station_admin_header_end(); ?>
    <?php if ($show_report) : ?>
        <div class="notice notice-info inline" style="padding-bottom:12px;">
            <p><?php esc_html_e('This report can be pasted in a support request. It holds no key, token, station name, address or e-mail, and nothing is sent anywhere: it is only displayed here.', 'live-weather-station');?></p>
            <label for="lws-support-report" class="screen-reader-text"><?php esc_html_e('Support report', 'live-weather-station');?></label>
            <textarea readonly rows="16" style="width:100%;font-family:Consolas,Monaco,Lucida Console,Liberation Mono,DejaVu Sans Mono,Bitstream Vera Sans Mono,Courier New, monospace;" id="lws-support-report"><?php echo esc_textarea(SiteHealth::report_text());?></textarea>
            <p><button type="button" data-clipboard-target="#lws-support-report" class="button button-primary lws-copy-report-button"><?php esc_html_e('Copy', 'live-weather-station');?></button></p>
        </div>
    <?php endif; ?>
    <?php $logListTable->views(); ?>
    <form id="logs-filter" method="get">
        <input type="hidden" name="page" value="lws-events" />
        <?php if ($logListTable->get_level() != '') : ?>
            <input type="hidden" name="level" value="<?php echo esc_attr($logListTable->get_level()); ?>" />
        <?php endif; ?>
        <?php $logListTable->display(); ?>
    </form>
</div>