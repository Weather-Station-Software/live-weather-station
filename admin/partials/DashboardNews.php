<?php
/**
 * @package Admin\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.0.0
 */

use WeatherStation\System\I18N\Handling as Intl;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included from a function scope: its variables are local.
$rss = null;
// Nothing is requested before the administrator agrees (the feed is read from weather.station.software).
if (!empty($consent) && $url !== '') {
    try {
        $rss = fetch_feed($url);
    } catch (\Exception $ex) {
        $rss = null;
    }
}
$maxitems = 0;
if (isset($rss) && !is_wp_error($rss)) {
    $maxitems = $rss->get_item_quantity(4);
    if (isset($maxitems)) {
        if ($maxitems > 0) {
            $rss_items = $rss->get_items(0, $maxitems);
            $description = $rss_items[0]->get_description(true);
            $pos = strpos($description, '</p>');
            if ($pos > 0) {
                $description = str_replace('<p>', '', substr($description, 0, $pos));
            }
            $description = wp_trim_words(wp_strip_all_tags($description), 33);
            $id = $rss_items[0]->get_id();
        }
    }
    else {
        $maxitems = 0;
    }
}

$form_url = live_weather_station_get_admin_page_url();
if (empty($consent)) { ?>
<form method="post" action="<?php echo esc_url($form_url); ?>">
    <?php wp_nonce_field('lws-news-consent', '_wpnonce', false); ?>
    <input type="hidden" name="lws-news-consent" value="allow" />
    <p><?php esc_html_e('The news of the project are read from its public feed, on weather.station.software. Nothing is requested until you agree.', 'live-weather-station'); ?></p>
    <?php if (!empty($can_manage)) { ?>
    <p><button type="submit" class="button"><?php esc_html_e('Show the project news (reads the feed of weather.station.software)', 'live-weather-station'); ?></button></p>
    <?php } else { ?>
    <p><?php esc_html_e('An administrator of the site can allow it.', 'live-weather-station'); ?></p>
    <?php } ?>
</form>
<?php
    return;
}
?>
<div class="rss-widget">
    <ul>
    <?php if ($maxitems == 0) { ?>
        <li><?php esc_html_e( 'No available news', 'live-weather-station'); ?></li>
    <?php } else { ?>
        <?php foreach ($rss_items as $item) { ?>
            <li>
                <?php if ($item->get_id() == $id) { ?>
                <a class="rsswidget" href="<?php echo esc_url($item->get_permalink()); ?>"<?php echo ((bool)get_option('live_weather_station_redirect_external_links') ? ' target="_blank" rel="noopener noreferrer" ' : ''); ?>><?php echo esc_html($item->get_title()); ?></a><?php echo Intl::get_language_markup(array('en')) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed <span> built by I18nHelper::get_language_markup() from a literal language code ?>
                <span class="rss-date"><?php echo esc_html(wp_date(get_option('date_format'), (int) $item->get_date('U'))); ?></span>
                <div class="rssSummary">
                    <?php echo esc_html($description); ?>
                </div>
                <?php } ?>
            </li>
        <?php } ?>
    <?php } ?>
    </ul>
</div>
<div class="rss-widget">
    <ul>
        <?php if ($maxitems > 1) { ?>
            <?php foreach ($rss_items as $item) { ?>
                <?php if ($item->get_id() != $id) { ?>
                <li>
                    <a class="rsswidget" href="<?php echo esc_url($item->get_permalink()); ?>"<?php echo ((bool)get_option('live_weather_station_redirect_external_links') ? ' target="_blank" rel="noopener noreferrer" ' : ''); ?>><?php echo esc_html($item->get_title()); ?></a><?php echo Intl::get_language_markup(array('en')) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed <span> built by I18nHelper::get_language_markup() from a literal language code ?>
                    <span class="rss-date"><?php echo esc_html(wp_date(get_option('date_format'), (int) $item->get_date('U'))); ?></span>
                </li>
                <?php } ?>
            <?php } ?>
        <?php } ?>
    </ul>
</div>
<?php if (!empty($can_manage)) { ?>
<form method="post" action="<?php echo esc_url($form_url); ?>">
    <?php wp_nonce_field('lws-news-consent', '_wpnonce', false); ?>
    <input type="hidden" name="lws-news-consent" value="withdraw" />
    <p><button type="submit" class="button-link"><?php esc_html_e('Stop reading the news feed', 'live-weather-station'); ?></button></p>
</form>
<?php } ?>
