<?php
/**
 * @package Admin\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 4.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included from a function scope: its variables are local.
$thsp_setting = \WeatherStation\SDK\ThingSpeak\Plugin\StationCollector::split_thsp_service_id(isset($station['service_id']) ? $station['service_id'] : '');
$thsp_has_key = ($thsp_setting[1] !== '');
$thsp_measures = \WeatherStation\SDK\ThingSpeak\Plugin\StationCollector::thsp_measures();
$thsp_units = \WeatherStation\SDK\ThingSpeak\Plugin\StationCollector::thsp_units();
$thsp_unit_labels = array(
    'temperature' => __('Temperature unit', 'live-weather-station'),
    'pressure'    => __('Pressure unit', 'live-weather-station'),
    'wind'        => __('Wind speed unit', 'live-weather-station'),
    'rain'        => __('Rain unit', 'live-weather-station'),
);
$url = ($dashboard ? 'lws-dashboard' : 'lws-stations');
$message = __('Adding this station, please wait', 'live-weather-station');
if ($error_message == '') {
    $errmsg = __('The station you specified is not accessible. Please, verify its ID and retry.', 'live-weather-station' );
}
else {
    $errmsg = __('Unable to access this station:', 'live-weather-station' ) . ' ' . $error_message;
}


?>

<div class="wrap">
    <?php if ($station['guid'] == 0) { ?>
        <h1><?php esc_html_e('Add a ThingSpeak channel', 'live-weather-station');?></h1>
    <?php } ?>
    <?php if ($station['guid'] != 0) { ?>
        <h1><?php esc_html_e('Edit a ThingSpeak channel', 'live-weather-station');?></h1>
    <?php } ?>
    <?php live_weather_station_admin_header_end(); ?>
    <form method="post" name="add-edit-thsp-form" id="add-edit-thsp-form" action="<?php echo esc_url(live_weather_station_get_admin_page_url($url)); ?>">
        <input name="station_id" type="hidden" value="<?php echo esc_attr($station['station_id']); ?>" />
        <input name="guid" type="hidden" value="<?php echo esc_attr($station['guid']); ?>" />
        <input name="service" type="hidden" value="ThingSpeak" />
        <input name="tab" type="hidden" value="add-edit" />
        <input name="action" type="hidden" value="do" />
        <?php if ($dashboard) { ?>
            <input name="dashboard" type="hidden" value="1" />
        <?php } ?>
        <?php wp_nonce_field('add-edit-thsp'); ?>
        <table class="form-table">
            <tr class="form-field form-required">
                <th scope="row"><label for="loc_city"><?php esc_html_e('City', 'live-weather-station' );?> <span class="description"><?php esc_html_e( '(required)', 'live-weather-station' );?></span></label></th>
                <td><input required name="loc_city" type="text" id="loc_city" value="<?php echo esc_attr($station['loc_city']) ?>" maxlength="60" style="width:25em;" /></td>
            </tr>
            <tr class="form-field form-required">
                <th scope="row"><label for="loc_country_code"><?php esc_html_e('Country', 'live-weather-station' );?> <span class="description"><?php esc_html_e( '(required)', 'live-weather-station' );?></span></label></th>
                <td>
                    <select name="loc_country_code" id="loc_country_code" style="width:25em;">
                        <?php foreach ($countries as $key => $val) { ?>
                            <option value="<?php echo esc_attr($key) ?>"<?php if ($station['loc_country_code']==$key) {?> selected="selected"<?php } ?>><?php echo esc_html($val); ?></option>
                        <?php } ?>
                    </select>
                </td>
            </tr>
            <tr class="form-field form-required">
                <th scope="row"><label for="service_id"><?php esc_html_e('Channel ID', 'live-weather-station' );?> <span class="description"><?php esc_html_e( '(required)', 'live-weather-station' );?></span></label></th>
                <td><input required name="service_id" aria-required="true" type="text" id="service_id" inputmode="numeric" pattern="[0-9]*" value="<?php echo esc_attr($thsp_setting[0]) ?>" maxlength="12" style="width:25em;" /></td>
            </tr>
            <tr class="form-field">
                <th scope="row"><label for="service_token"><?php esc_html_e('Read API key', 'live-weather-station' );?> <span class="description"><?php echo ($thsp_has_key ? esc_html__('(leave empty to keep the current key)', 'live-weather-station') : esc_html__('(only for a private channel)', 'live-weather-station')); ?></span></label></th>
                <td><input name="service_token" type="password" id="service_token" value="" maxlength="32" autocomplete="off" style="width:25em;" /></td>
            </tr>
            <?php if ($thsp_has_key) { ?>
                <tr class="form-field">
                    <th scope="row"><label for="thsp_clear_key"><?php esc_html_e('Remove the stored key', 'live-weather-station' );?></label></th>
                    <td><input name="thsp_clear_key" type="checkbox" id="thsp_clear_key" value="1" /> <span class="description"><?php esc_html_e('The channel is public: no key is needed.', 'live-weather-station' );?></span></td>
                </tr>
            <?php } ?>
        </table>
        <h2><?php esc_html_e('Fields of the channel', 'live-weather-station');?></h2>
        <p><?php esc_html_e('A ThingSpeak channel has up to 8 fields, which have no meaning by themselves: tell which measure each field carries (see the name of each field in the settings of the channel on ThingSpeak). Leave a field on "not used" to ignore it. A measure can be chosen only once.', 'live-weather-station');?></p>
        <table class="form-table">
            <?php for ($thsp_n = 1; $thsp_n <= 8; $thsp_n++) { ?>
                <tr class="form-field">
                    <th scope="row"><label for="thsp_field_<?php echo esc_attr($thsp_n); ?>"><?php echo esc_html(sprintf(/* translators: %d: number of a field of a ThingSpeak channel, from 1 to 8 */ __('Field %d', 'live-weather-station'), $thsp_n)); ?></label></th>
                    <td>
                        <select name="thsp_field_<?php echo esc_attr($thsp_n); ?>" id="thsp_field_<?php echo esc_attr($thsp_n); ?>" style="width:25em;">
                            <option value=""><?php esc_html_e('Not used', 'live-weather-station'); ?></option>
                            <?php foreach ($thsp_measures as $thsp_code => $thsp_measure) { ?>
                                <option value="<?php echo esc_attr($thsp_code); ?>"<?php if (isset($thsp_setting[2][$thsp_n]) && $thsp_setting[2][$thsp_n] === $thsp_code) { ?> selected="selected"<?php } ?>><?php echo esc_html($thsp_measure[2]); ?></option>
                            <?php } ?>
                        </select>
                    </td>
                </tr>
            <?php } ?>
        </table>
        <h2><?php esc_html_e('Units of the channel', 'live-weather-station');?></h2>
        <p><?php esc_html_e('Choose the unit in which the channel sends its values: they are converted when they are stored.', 'live-weather-station');?></p>
        <table class="form-table">
            <?php foreach ($thsp_units as $thsp_group => $thsp_list) { ?>
                <tr class="form-field">
                    <th scope="row"><label for="thsp_unit_<?php echo esc_attr($thsp_group); ?>"><?php echo esc_html($thsp_unit_labels[$thsp_group]); ?></label></th>
                    <td>
                        <select name="thsp_unit_<?php echo esc_attr($thsp_group); ?>" id="thsp_unit_<?php echo esc_attr($thsp_group); ?>" style="width:25em;">
                            <?php foreach ($thsp_list as $thsp_id => $thsp_label) { ?>
                                <option value="<?php echo esc_attr($thsp_id); ?>"<?php if ((int)$thsp_setting[3][$thsp_group] === (int)$thsp_id) { ?> selected="selected"<?php } ?>><?php echo esc_html($thsp_label); ?></option>
                            <?php } ?>
                        </select>
                    </td>
                </tr>
            <?php } ?>
        </table>
        <p><?php esc_html_e('The plugin reads the last entry of the channel (field values and time of the entry). The data of a public channel are under the license chosen by its owner: read it before showing them on your site. A free ThingSpeak account only lets a channel be updated every 15 seconds, the plugin reads it every few minutes.', 'live-weather-station');?></p>
        <?php if ($error != 0) { ?>
            <p style="color:red;"><?php echo esc_html($errmsg);?></p>
        <?php } ?>
        <?php if ($station['guid'] == 0) { ?>
            <p class="submit"><input type="submit" name="add-edit-thsp" id="add-edit-thsp" class="button button-primary" value="<?php esc_attr_e( 'Add This Station', 'live-weather-station' );?>"  /> &nbsp;&nbsp;&nbsp;
                <?php if ($dashboard) { ?>
                    <a href="<?php echo esc_url(live_weather_station_get_admin_page_url('lws-dashboard')); ?>" class="button" ><?php esc_html_e( 'Cancel', 'live-weather-station' );?></a>
                <?php } else { ?>
                    <a href="<?php echo esc_url(live_weather_station_get_admin_page_url('lws-stations')); ?>" class="button" ><?php esc_html_e( 'Cancel', 'live-weather-station' );?></a>
                <?php } ?>
                <span id="span-sync" style="display: none;"><i class="<?php echo esc_attr(LIVE_WEATHER_STATION_FAS);?> fa-cog fa-spin fa-lg fa-fw"></i>&nbsp;<strong><?php echo esc_html($message);?>&hellip;</strong></span></p>
        <?php } ?>
        <?php if ($station['guid'] != 0) { ?>
            <p class="submit"><input type="submit" name="add-edit-thsp" id="add-edit-thsp" class="button button-primary" value="<?php esc_attr_e( 'Save Changes', 'live-weather-station' );?>"  /> &nbsp;&nbsp;&nbsp;
                <?php if ($dashboard) { ?>
                    <a href="<?php echo esc_url(live_weather_station_get_admin_page_url('lws-dashboard')); ?>" class="button" ><?php esc_html_e( 'Cancel', 'live-weather-station' );?></a>
                <?php } else { ?>
                    <a href="<?php echo esc_url(live_weather_station_get_admin_page_url('lws-stations')); ?>" class="button" ><?php esc_html_e( 'Cancel', 'live-weather-station' );?></a>
                <?php } ?>
                <span id="span-sync" style="display: none;"><i class="<?php echo esc_attr(LIVE_WEATHER_STATION_FAS);?> fa-cog fa-spin fa-lg fa-fw"></i>&nbsp;<strong><?php echo esc_html__('Updating this station, please wait', 'live-weather-station');?>&hellip;</strong></span></p>
        <?php } ?>
    </form>
</div>
