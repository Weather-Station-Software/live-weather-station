<?php
/**
 * @package Admin\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.6.0
 */

use WeatherStation\System\Notifications\Notifier;
use WeatherStation\System\Output\Guard;
use WeatherStation\System\I18N\Handling as Intl;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included from a function scope: its variables are local.
$boxes = '';
$d = '<i aria-hidden="true" style="font-size:80%" class="' . LIVE_WEATHER_STATION_FAS . ' fa-chevron-circle-down fa-fw"></i>&nbsp;';
$c = '<i aria-hidden="true" style="font-size:80%" class="' . LIVE_WEATHER_STATION_FAS . ' fa-chevron-circle-up fa-fw"></i>&nbsp;';
$t = '<i aria-hidden="true" style="font-size:80%" class="' . LIVE_WEATHER_STATION_FAS . ' fa-trash fa-fw"></i>&nbsp;';
foreach (Notifier::get() as $notification) {
    $id = (int)$notification['id'];
    $level = Guard::token($notification['level'], 'info');
    $url = '';
    $delete = '<button type="button" class="button-link lws-notification-delete" data-id="' . $id . '">' . $t . esc_html__('delete', 'live-weather-station') . '</button>';
    $expand = '<span id="ex-' . $id . '"><button type="button" class="button-link lws-notification-expand" data-id="' . $id . '">' . $d . esc_html__('expand', 'live-weather-station') . '</button></span>';
    $collapse = '<span id="co-' . $id . '" style="display:none;"><button type="button" class="button-link lws-notification-collapse" data-id="' . $id . '">' . $c . esc_html__('collapse', 'live-weather-station') . '</button></span>';
    $ago = '<span style="float:left;">' . esc_html(sprintf( /* translators: %s: elapsed time, for example 3 hours */ __('%s ago', 'live-weather-station'), human_time_diff(strtotime($notification['timestamp'])))) . '</span>';
    $links = '<span style="text-align:right;float:right">' . $collapse . $expand . '&nbsp; &nbsp; &nbsp; &nbsp;' . $delete . '</span>';
    if ($notification['url'] !== '') {
        $target = '';
        if ((bool)get_option('live_weather_station_redirect_external_links')) {
            $target = ' target="_blank" rel="noopener noreferrer" ';
        }
        $url = ' - <a href="' . esc_url($notification['url']) . '"' . $target . '>' . esc_html__('see details', 'live-weather-station') . '</a>' . Intl::get_language_markup(array('en'));
    }
    $content = '<div style="display:inline-block; width:100%">' . esc_html($notification['name']) . $url . '</div>';
    $content .= '<div style="font-size:75%; display:inline-block;width:100%">' . $ago . $links . '</div>';
    $content .= '<div id="dx-' . $id . '" style="font-size:75%; display:none;width:100%">' . wp_kses_post($notification['description']) . '</div>';
    $boxes .= '<div id="notification-' . $id . '" class="lws-notification-box notice-' . esc_attr($level) . ' bg-notice-' . esc_attr($level) . '">' . $content . '</div>';
}

?>

<div class="activity-block" style="padding-bottom: 0px;">
    <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $boxes is assembled above from escaped parts only: (int) ids, Guard::token() + esc_attr() levels, esc_html() names, esc_url() urls, wp_kses_post() descriptions and esc_html__() labels ?>
    <?php echo $boxes; ?>
</div>
<script>
jQuery(function($) {
    var nonce = <?php echo wp_json_encode(wp_create_nonce('lws-delete-notification')); ?>;
    $(document).on('click', '.lws-notification-expand, .lws-notification-collapse', function() {
        var id = parseInt($(this).data('id'), 10), open = $(this).hasClass('lws-notification-expand');
        $('#dx-' + id).toggle(open);
        $('#ex-' + id).toggle(!open);
        $('#co-' + id).toggle(open);
    });
    $(document).on('click', '.lws-notification-delete', function() {
        var id = parseInt($(this).data('id'), 10);
        $.post(ajaxurl, {action: 'delete_notification', nonce: nonce, id: id});
        $('#notification-' + id).animate({opacity: 0}, 500, function() {
            $(this).hide();
            var i = parseInt($('.lws-notification .plugin-count').html(), 10) - 1;
            if (i > 0) { $('.lws-notification .plugin-count').html(i.toString()); } else { $('.lws-notification').hide(); }
        });
    });
});
</script>


