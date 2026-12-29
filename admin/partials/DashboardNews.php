<?php
/**
 * @since 3.0.0
 */

use WeatherStation\System\I18N\Handling as Intl;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables are local.
$form_url = live_weather_station_get_admin_page_url();
if (empty($consent)) { ?>
<form method="post" action="<?php echo esc_url($form_url); ?>">
    <?php wp_nonce_field('lws-news-consent', '_wpnonce', false); ?>
    <input type="hidden" name="lws-news-consent" value="allow" />
    <p><?php esc_html_e('The news of the project are read from its public feed, on weather.station.software. Nothing is requested until you agree.', 'live-weather-station'); ?></p>
    <?php if (!empty($can_manage)) { ?>
    <p><button type="submit" class="button button-primary"><?php esc_html_e('Show the project news', 'live-weather-station'); ?></button></p>
    <?php } else { ?>
    <p><?php esc_html_e('An administrator of the site can allow it.', 'live-weather-station'); ?></p>
    <?php } ?>
</form>
<?php
    return;
}
?>
<?php if (!empty($deferred)) { ?>
<div class="lws-news-feed" data-nonce="<?php echo esc_attr(wp_create_nonce('lws-news-feed')); ?>">
    <div class="rss-widget"><p><?php esc_html_e('Loading the news…', 'live-weather-station'); ?></p></div>
</div>
<?php } else {
    $items = isset($news['items']) ? $news['items'] : array();
    $link_target = (bool)get_option('live_weather_station_redirect_external_links') ? ' target="_blank" rel="noopener noreferrer"' : '';
    if (count($items) === 0) { ?>
<div class="rss-widget"><p><?php esc_html_e('No news available', 'live-weather-station'); ?></p></div>
    <?php } else {
        // The first news with its summary, then the others as a list.
        foreach (array(array_slice($items, 0, 1), array_slice($items, 1)) as $group) {
            if (count($group) === 0) {
                continue;
            } ?>
<div class="rss-widget">
    <ul>
        <?php foreach ($group as $item) { ?>
        <li>
            <a class="rsswidget" href="<?php echo esc_url($item['link']); ?>"<?php echo $link_target; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attributes. ?>><?php echo esc_html($item['title']); ?></a><?php echo Intl::get_language_markup(array('en')) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed <span> built by I18nHelper::get_language_markup() from a literal language code ?>
            <span class="rss-date"><?php echo esc_html(wp_date(get_option('date_format'), (int)$item['date'])); ?></span>
            <?php if (isset($item['summary'])) { ?>
            <div class="rssSummary"><?php echo esc_html($item['summary']); ?></div>
            <?php } ?>
        </li>
        <?php } ?>
    </ul>
</div>
        <?php }
        if (!empty($news['stale'])) { ?>
<div class="rss-widget"><p class="description"><?php esc_html_e('weather.station.software does not answer: these are the last news received.', 'live-weather-station'); ?></p></div>
        <?php }
    }
}
if (!empty($feed_only)) {
    return;
}
?>
<?php if (!empty($can_manage)) { ?>
<form method="post" action="<?php echo esc_url($form_url); ?>">
    <?php wp_nonce_field('lws-news-consent', '_wpnonce', false); ?>
    <input type="hidden" name="lws-news-consent" value="withdraw" />
    <p><button type="submit" class="button-link"><?php esc_html_e('Stop reading the news feed', 'live-weather-station'); ?></button></p>
</form>
<?php } ?>
