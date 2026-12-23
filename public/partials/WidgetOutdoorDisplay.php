<?php
if (!defined('ABSPATH')) {
    exit;
}
/**
 * @package Public\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 1.0.0
 */
?>
<div class="lws-widget-container lws-widget-container-<?php echo esc_attr($id) ?>">
    <div class="lws-widget-outer-outdoor lws-widget-outer-outdoor-<?php echo esc_attr($id) ?>">
        <div class="lws-widget-outdoor lws-widget-outdoor-<?php echo esc_attr($id) ?> noTypo">
        <?php if ( $show_current ):?>
            <!-- CURRENT CONDITIONS -->
            <div class="lws-widget-header lws-widget-wiheader-<?php echo esc_attr($id) ?>"<?php echo ($show_tooltip ? ' title="'.esc_html__('Current weather conditions', 'live-weather-station').'"' : ''); ?>>
                <?php echo $measurements['weather']['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by DataOutput::output_iconic_value(): constant class names, color and extra class validated by regular expressions ?>
            </div>
            <?php if (($show_title || $subtitle != 0) || $show_temperature || $show_pressure || $show_humidity || $show_uv || $show_wind || $show_rain || $show_strike || $show_snow || $show_cloud_cover || $show_cloud_ceiling || $show_windchill || $show_humidex || $show_steadman || $show_summer_simmer || $show_heat || $show_frost || $show_dew):?>
                <div class="lws-widget-bevel lws-widget-bevel-<?php echo esc_attr($id) ?>"></div>
            <?php endif;?>
        <?php endif;?>
        <?php if ($show_title || $subtitle != 0):?>
            <!-- STATION NAME -->
            <div class="lws-widget-row lws-widget-row-<?php echo esc_attr($id) ?>">
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <?php if ( $show_title ):?>
                        <div class="lws-widget-title lws-widget-title-<?php echo esc_attr($id) ?>"><?php echo esc_html($title); ?></div>
                    <?php endif;?>
                    <?php if ( $subtitle == 1 ):?>
                        <div class="lws-widget-subtitle lws-widget-subtitle-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($timestamp); ?></div>
                    <?php endif;?>
                    <?php if ( $subtitle == 2 && $location != '' ):?>
                        <div class="lws-widget-subtitle lws-widget-subtitle-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($location); ?></div>
                    <?php endif;?>
                </div>
            </div>
            <?php if ($show_temperature || $show_pressure || $show_humidity || $show_uv || $show_wind || $show_rain || $show_strike || $show_snow || $show_cloud_cover || $show_cloud_ceiling || $show_windchill || $show_humidex || $show_steadman || $show_summer_simmer || $show_heat || $show_frost || $show_dew):?>
                <div class="lws-widget-bevel lws-widget-bevel-<?php echo esc_attr($id) ?>"></div>
            <?php endif;?>
        <?php endif;?>
        <?php if ($show_temperature && $temp_multipart):?>
            <!-- TEMPERATURE -->
            <div class="lws-widget-row lws-widget-row-<?php echo esc_attr($id) ?>"<?php echo ($show_tooltip ? ' title="'.esc_html__('Temperature', 'live-weather-station').'"' : ''); ?>>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-big-value lws-widget-big-value-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['temperature']['value']); ?></div>
                    <div class="lws-widget-big-unit lws-widget-big-unit-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['temperature']['unit']); ?></div>
                </div>
                <div class="lws-widget-column lws-widget-column-icon-<?php echo esc_attr($id) ?>">
                    <?php echo $measurements['temperature']['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by DataOutput::output_iconic_value(): constant class names, color and extra class validated by regular expressions ?>
                </div>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-small-row lws-widget-small-row-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-small-value-up lws-widget-small-value-up-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['temperature_max']['value']); ?></div>
                        <div class="lws-widget-small-unit-up lws-widget-small-unit-up-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['temperature_max']['unit']); ?></div>
                    </div>
                    <div class="lws-widget-small-row lws-widget-small-row-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-small-value-down lws-widget-small-value-down-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['temperature_min']['value']); ?></div>
                        <div class="lws-widget-small-unit-down lws-widget-small-unit-down-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['temperature_min']['unit']); ?></div>
                    </div>
                </div>
            </div>
            <?php if ($show_pressure || $show_humidity || $show_uv || $show_wind || $show_rain || $show_strike || $show_snow || $show_cloud_cover || $show_cloud_ceiling || $show_windchill || $show_humidex || $show_steadman || $show_summer_simmer || $show_heat || $show_frost || $show_dew):?>
                <div class="lws-widget-bevel lws-widget-bevel-<?php echo esc_attr($id) ?>"></div>
            <?php endif;?>
        <?php endif;?>
        <?php if ($show_temperature && !$temp_multipart):?>
            <!-- TEMPERATURE -->
            <div class="lws-widget-row lws-widget-row-single-<?php echo esc_attr($id) ?>"<?php echo ($show_tooltip ? ' title="'.esc_html__('Temperature', 'live-weather-station').'"' : ''); ?>>
                <div class="lws-widget-column lws-widget-column-icon-<?php echo esc_attr($id) ?>">
                    <?php echo $measurements['temperature']['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by DataOutput::output_iconic_value(): constant class names, color and extra class validated by regular expressions ?>
                </div>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-med-value lws-widget-med-value-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['temperature']['value']); ?></div>
                        <div class="lws-widget-med-unit lws-widget-med-unit-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['temperature']['unit']); ?></div>
                    </div>
                </div>
            </div>
            <?php if ($show_pressure || $show_humidity || $show_uv || $show_wind || $show_rain || $show_strike || $show_snow || $show_cloud_cover || $show_cloud_ceiling || $show_windchill || $show_humidex || $show_steadman || $show_summer_simmer || $show_heat || $show_frost || $show_dew):?>
                <div class="lws-widget-bevel lws-widget-bevel-<?php echo esc_attr($id) ?>"></div>
            <?php endif;?>
        <?php endif;?>
        <?php if ($show_pressure):?>
            <!-- PRESSURE -->
            <div class="lws-widget-row lws-widget-row-single-<?php echo esc_attr($id) ?>"<?php echo ($show_tooltip ? ' title="'.esc_html__('Barometric pressure', 'live-weather-station').'"' : ''); ?>>
                <div class="lws-widget-column lws-widget-column-icon-<?php echo esc_attr($id) ?>">
                    <?php echo $measurements['pressure_sl']['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by DataOutput::output_iconic_value(): constant class names, color and extra class validated by regular expressions ?>
                </div>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-med-value lws-widget-med-value-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['pressure_sl']['value']); ?></div>
                        <div class="lws-widget-med-unit lws-widget-med-unit-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['pressure_sl']['unit']); ?></div>
                    </div>
                </div>
            </div>
            <?php if ($show_humidity || $show_uv || $show_wind || $show_rain || $show_strike || $show_snow || $show_cloud_cover || $show_cloud_ceiling || $show_windchill || $show_humidex || $show_steadman || $show_summer_simmer || $show_heat || $show_frost || $show_dew):?>
                <div class="lws-widget-bevel lws-widget-bevel-<?php echo esc_attr($id) ?>"></div>
            <?php endif;?>
        <?php endif;?>
        <?php if ($show_humidity):?>
            <!-- HUMIDITY -->
            <div class="lws-widget-row lws-widget-row-single-<?php echo esc_attr($id) ?>"<?php echo ($show_tooltip ? ' title="'.esc_html__('Relative humidity', 'live-weather-station').'"' : ''); ?>>
                <div class="lws-widget-column lws-widget-column-icon-<?php echo esc_attr($id) ?>">
                    <?php echo $measurements['humidity']['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by DataOutput::output_iconic_value(): constant class names, color and extra class validated by regular expressions ?>
                </div>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-med-value lws-widget-med-value-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['humidity']['value']); ?></div>
                        <div class="lws-widget-med-unit lws-widget-med-unit-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['humidity']['unit']); ?></div>
                    </div>
                </div>
            </div>
            <?php if ($show_uv || $show_wind || $show_rain || $show_strike || $show_snow || $show_cloud_cover || $show_cloud_ceiling || $show_windchill || $show_humidex || $show_steadman || $show_summer_simmer || $show_heat || $show_frost || $show_dew):?>
                <div class="lws-widget-bevel lws-widget-bevel-<?php echo esc_attr($id) ?>"></div>
            <?php endif;?>
        <?php endif;?>
        <?php if ($show_uv):?>
            <!-- UV -->
            <div class="lws-widget-row lws-widget-row-single-<?php echo esc_attr($id) ?>"<?php echo ($show_tooltip ? ' title="'.esc_html__('UV', 'live-weather-station').'"' : ''); ?>>
                <div class="lws-widget-column lws-widget-column-icon-<?php echo esc_attr($id) ?>">
                    <?php echo $measurements['uv_index']['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by DataOutput::output_iconic_value(): constant class names, color and extra class validated by regular expressions ?>
                </div>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-med-value lws-widget-med-value-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['uv_index']['value']); ?></div>
                        <div class="lws-widget-med-unit lws-widget-med-unit-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['uv_index']['unit']); ?></div>
                    </div>
                </div>
            </div>
            <?php if ($show_wind || $show_rain || $show_strike || $show_snow || $show_cloud_cover || $show_cloud_ceiling || $show_windchill || $show_humidex || $show_steadman || $show_summer_simmer || $show_heat || $show_frost || $show_dew):?>
                <div class="lws-widget-bevel lws-widget-bevel-<?php echo esc_attr($id) ?>"></div>
            <?php endif;?>
        <?php endif;?>
        <?php if ($show_wind && $wind_multipart):?>
            <!-- WIND -->
            <div class="lws-widget-row lws-widget-row-<?php echo esc_attr($id) ?>"<?php echo ($show_tooltip ? ' title="'.esc_attr(__('Wind from', 'live-weather-station').' '.$measurements['windangle']['from']).'"' : ''); ?>>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-big-value lws-widget-big-value-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['windstrength']['value']); ?></div>
                    <div class="lws-widget-big-unit lws-widget-big-unit-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['windstrength']['unit']); ?></div>
                </div>
                <div class="lws-widget-column lws-widget-column-icon-<?php echo esc_attr($id) ?>">
                    <?php echo $measurements['windangle']['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by DataOutput::output_iconic_value(): constant class names, color and extra class validated by regular expressions ?>
                </div>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-small-row lws-widget-small-row-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-small-value-up lws-widget-small-value-up-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['windstrength_max']['value']); ?></div>
                        <div class="lws-widget-small-unit-up lws-widget-small-unit-up-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['windstrength_max']['unit']); ?></div>
                    </div>
                    <div class="lws-widget-small-row lws-widget-small-row-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-small-value-down lws-widget-small-value-down-<?php echo esc_attr($id) ?>"><?php esc_html_e('max', 'live-weather-station'); ?></div>
                    </div>
                </div>
            </div>
            <?php if ($show_rain || $show_strike || $show_snow || $show_cloud_cover || $show_cloud_ceiling || $show_windchill || $show_humidex || $show_steadman || $show_summer_simmer || $show_heat || $show_frost || $show_dew):?>
                <div class="lws-widget-bevel lws-widget-bevel-<?php echo esc_attr($id) ?>"></div>
            <?php endif;?>
        <?php endif;?>
        <?php if ($show_wind && !$wind_multipart):?>
            <!-- WIND -->
            <div class="lws-widget-row lws-widget-row-single-<?php echo esc_attr($id) ?>"<?php echo ($show_tooltip ? ' title="'.esc_attr(__('Wind from', 'live-weather-station').' '.$measurements['windangle']['from']).'"' : ''); ?>>
                <div class="lws-widget-column lws-widget-column-icon-<?php echo esc_attr($id) ?>">
                    <?php echo $measurements['windangle']['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by DataOutput::output_iconic_value(): constant class names, color and extra class validated by regular expressions ?>
                </div>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-med-value lws-widget-med-value-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['windstrength']['value']); ?></div>
                        <div class="lws-widget-med-unit lws-widget-med-unit-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['windstrength']['unit']); ?></div>
                    </div>
                </div>
            </div>
            <?php if ($show_rain || $show_strike || $show_snow || $show_cloud_cover || $show_cloud_ceiling || $show_windchill || $show_humidex || $show_steadman || $show_summer_simmer || $show_heat || $show_frost || $show_dew):?>
                <div class="lws-widget-bevel lws-widget-bevel-<?php echo esc_attr($id) ?>"></div>
            <?php endif;?>
        <?php endif;?>
        <?php if ($show_rain && $rain_multipart):?>
            <!-- RAIN -->
            <div class="lws-widget-row lws-widget-row-<?php echo esc_attr($id) ?>"<?php echo ($show_tooltip ? ' title="'.esc_html__('Rainfall', 'live-weather-station').'"' : ''); ?>>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-big-value lws-widget-big-value-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['rain']['value']); ?></div>
                    <div class="lws-widget-big-unit lws-widget-big-unit-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['rain']['unit']); ?></div>
                </div>
                <div class="lws-widget-column lws-widget-column-icon-<?php echo esc_attr($id) ?>">
                    <?php echo $measurements['rain']['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by DataOutput::output_iconic_value(): constant class names, color and extra class validated by regular expressions ?>
                </div>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-small-row lws-widget-small-row-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-small-value-up lws-widget-small-value-up-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['rain_day_aggregated']['value']); ?></div>
                        <div class="lws-widget-small-unit-up lws-widget-small-unit-up-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['rain_day_aggregated']['unit']); ?></div>
                    </div>
                    <div class="lws-widget-small-row lws-widget-small-row-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-small-value-down lws-widget-small-value-down-<?php echo esc_attr($id) ?>"><?php esc_html_e('today', 'live-weather-station'); ?></div>
                    </div>
                </div>
            </div>
            <?php if ($show_strike || $show_snow || $show_cloud_cover || $show_cloud_ceiling || $show_windchill || $show_humidex || $show_steadman || $show_summer_simmer || $show_heat || $show_frost || $show_dew):?>
                <div class="lws-widget-bevel lws-widget-bevel-<?php echo esc_attr($id) ?>"></div>
            <?php endif;?>
        <?php endif;?>
        <?php if ($show_rain && !$rain_multipart):?>
            <!-- RAIN -->
            <div class="lws-widget-row lws-widget-row-single-<?php echo esc_attr($id) ?>"<?php echo ($show_tooltip ? ' title="'.esc_html__('Rainfall', 'live-weather-station').'"' : ''); ?>>
                <div class="lws-widget-column lws-widget-column-icon-<?php echo esc_attr($id) ?>">
                    <?php echo $measurements['rain']['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by DataOutput::output_iconic_value(): constant class names, color and extra class validated by regular expressions ?>
                </div>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-med-value lws-widget-med-value-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['rain']['value']); ?></div>
                        <div class="lws-widget-med-unit lws-widget-med-unit-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['rain']['unit']); ?></div>
                    </div>
                </div>
            </div>
            <?php if ($show_strike || $show_snow || $show_cloud_cover || $show_cloud_ceiling || $show_windchill || $show_humidex || $show_steadman || $show_summer_simmer || $show_heat || $show_frost || $show_dew):?>
                <div class="lws-widget-bevel lws-widget-bevel-<?php echo esc_attr($id) ?>"></div>
            <?php endif;?>
        <?php endif;?>

        <?php if ($show_strike):?>
            <!-- THUNDERSTORM -->
            <div class="lws-widget-row lws-widget-row-<?php echo esc_attr($id) ?>"<?php echo ($show_tooltip ? ' title="'.esc_html__('Thunderstorm', 'live-weather-station').'"' : ''); ?>>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-big-value lws-widget-big-value-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['strike']['value']); ?></div>
                    <div class="lws-widget-big-unit lws-widget-big-unit-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['strike']['unit']); ?></div>
                </div>
                <div class="lws-widget-column lws-widget-column-icon-<?php echo esc_attr($id) ?>">
                    <?php echo $measurements['strike']['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by DataOutput::output_iconic_value(): constant class names, color and extra class validated by regular expressions ?>
                </div>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-small-row lws-widget-small-row-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-small-value-up lws-widget-small-value-up-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['strike_distance']['value']); ?></div>
                        <div class="lws-widget-small-unit-up lws-widget-small-unit-up-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['strike_distance']['unit']); ?></div>
                    </div>
                    <div class="lws-widget-small-row lws-widget-small-row-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-small-value-down lws-widget-small-value-down-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['strike_distance']['ts']); ?></div>
                    </div>
                </div>
            </div>
            <?php if ( $show_snow || $show_cloud_cover || $show_cloud_ceiling || $show_windchill || $show_humidex || $show_steadman || $show_summer_simmer || $show_heat || $show_frost || $show_dew):?>
                <div class="lws-widget-bevel lws-widget-bevel-<?php echo esc_attr($id) ?>"></div>
            <?php endif;?>
        <?php endif;?>

        <?php if ($show_snow):?>
            <!-- SNOW -->
            <div class="lws-widget-row lws-widget-row-single-<?php echo esc_attr($id) ?>"<?php echo ($show_tooltip ? ' title="'.esc_html__('Snowfall', 'live-weather-station').'"' : ''); ?>>
                <div class="lws-widget-column lws-widget-column-icon-<?php echo esc_attr($id) ?>">
                    <?php echo $measurements['snow']['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by DataOutput::output_iconic_value(): constant class names, color and extra class validated by regular expressions ?>
                </div>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-med-value lws-widget-med-value-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['snow']['value']); ?></div>
                        <div class="lws-widget-med-unit lws-widget-med-unit-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['snow']['unit']); ?></div>
                    </div>
                </div>
            </div>
            <?php if ($show_cloud_cover || $show_cloud_ceiling || $show_windchill || $show_humidex || $show_steadman || $show_summer_simmer || $show_heat || $show_frost || $show_dew):?>
                <div class="lws-widget-bevel lws-widget-bevel-<?php echo esc_attr($id) ?>"></div>
            <?php endif;?>
        <?php endif;?>
        <?php if ($show_cloud_cover):?>
            <!-- CLOUDINESS -->
            <div class="lws-widget-row lws-widget-row-single-<?php echo esc_attr($id) ?>"<?php echo ($show_tooltip ? ' title="'.esc_html__('Cloudiness', 'live-weather-station').'"' : ''); ?>>
                <div class="lws-widget-column lws-widget-column-icon-<?php echo esc_attr($id) ?>">
                    <?php echo $measurements['cloudcover']['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by DataOutput::output_iconic_value(): constant class names, color and extra class validated by regular expressions ?>
                </div>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-med-value lws-widget-med-value-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['cloudcover']['value']); ?></div>
                        <div class="lws-widget-med-unit lws-widget-med-unit-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['cloudcover']['unit']); ?></div>
                    </div>
                </div>
            </div>
            <?php if ($show_cloud_ceiling || $show_windchill || $show_humidex || $show_steadman || $show_summer_simmer || $show_heat || $show_frost || $show_dew):?>
                <div class="lws-widget-bevel lws-widget-bevel-<?php echo esc_attr($id) ?>"></div>
            <?php endif;?>
        <?php endif;?>
        <?php if ($show_cloud_ceiling):?>
            <!-- CLOUD BASE -->
            <div class="lws-widget-row lws-widget-row-single-<?php echo esc_attr($id) ?>"<?php echo ($show_tooltip ? ' title="'.esc_html__('Cloud base altitude', 'live-weather-station').'"' : ''); ?>>
                <div class="lws-widget-column lws-widget-column-icon-<?php echo esc_attr($id) ?>">
                    <?php echo $measurements['cloudceiling']['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by DataOutput::output_iconic_value(): constant class names, color and extra class validated by regular expressions ?>
                </div>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-med-value lws-widget-med-value-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['cloudceiling']['value']); ?></div>
                        <div class="lws-widget-med-unit lws-widget-med-unit-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['cloudceiling']['unit']); ?></div>
                    </div>
                </div>
            </div>
            <?php if ($show_windchill || $show_humidex || $show_steadman || $show_summer_simmer || $show_heat || $show_frost || $show_dew):?>
                <div class="lws-widget-bevel lws-widget-bevel-<?php echo esc_attr($id) ?>"></div>
            <?php endif;?>
        <?php endif;?>
        <?php if ($show_dew):?>
            <!-- DEW POINT -->
            <div class="lws-widget-row lws-widget-row-single-<?php echo esc_attr($id) ?>"<?php echo ($show_tooltip ? ' title="'.esc_html__('Dew point', 'live-weather-station').'"' : ''); ?>>
                <div class="lws-widget-column lws-widget-column-icon-<?php echo esc_attr($id) ?>">
                    <?php echo $measurements['dew']['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by DataOutput::output_iconic_value(): constant class names, color and extra class validated by regular expressions ?>
                </div>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-med-value lws-widget-med-value-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['dew']['value']); ?></div>
                        <div class="lws-widget-med-unit lws-widget-med-unit-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['dew']['unit']); ?></div>
                    </div>
                </div>
            </div>
            <?php if ($show_windchill || $show_humidex || $show_steadman || $show_summer_simmer || $show_heat || $show_frost):?>
                <div class="lws-widget-bevel lws-widget-bevel-<?php echo esc_attr($id) ?>"></div>
            <?php endif;?>
        <?php endif;?>
        <?php if ($show_frost):?>
            <!-- FROST POINT -->
            <div class="lws-widget-row lws-widget-row-single-<?php echo esc_attr($id) ?>"<?php echo ($show_tooltip ? ' title="'.esc_html__('Frost point', 'live-weather-station').'"' : ''); ?>>
                <div class="lws-widget-column lws-widget-column-icon-<?php echo esc_attr($id) ?>">
                    <?php echo $measurements['frost']['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by DataOutput::output_iconic_value(): constant class names, color and extra class validated by regular expressions ?>
                </div>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-med-value lws-widget-med-value-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['frost']['value']); ?></div>
                        <div class="lws-widget-med-unit lws-widget-med-unit-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['frost']['unit']); ?></div>
                    </div>
                </div>
            </div>
            <?php if ($show_windchill || $show_humidex || $show_steadman || $show_summer_simmer || $show_heat):?>
                <div class="lws-widget-bevel lws-widget-bevel-<?php echo esc_attr($id) ?>"></div>
            <?php endif;?>
        <?php endif;?>
        <?php if ($show_heat):?>
            <!-- HEAT INDEX -->
            <div class="lws-widget-row lws-widget-row-single-<?php echo esc_attr($id) ?>"<?php echo ($show_tooltip ? ' title="'.esc_html__('Heat index', 'live-weather-station').'"' : ''); ?>>
                <div class="lws-widget-column lws-widget-column-icon-<?php echo esc_attr($id) ?>">
                    <?php echo $measurements['heat']['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by DataOutput::output_iconic_value(): constant class names, color and extra class validated by regular expressions ?>
                </div>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-med-value lws-widget-med-value-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['heat']['value']); ?></div>
                        <?php if ($measurements['heat']['unit'] !== ''):?><div class="lws-widget-med-unit lws-widget-med-unit-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['heat']['unit']); ?></div><?php endif;?>
                    </div>
                </div>
            </div>
            <?php if ($show_windchill || $show_humidex || $show_steadman || $show_summer_simmer):?>
                <div class="lws-widget-bevel lws-widget-bevel-<?php echo esc_attr($id) ?>"></div>
            <?php endif;?>
        <?php endif;?>
        <?php if ($show_humidex):?>
            <!-- HUMIDEX -->
            <div class="lws-widget-row lws-widget-row-single-<?php echo esc_attr($id) ?>"<?php echo ($show_tooltip ? ' title="'.esc_html__('Humidex', 'live-weather-station').'"' : ''); ?>>
                <div class="lws-widget-column lws-widget-column-icon-<?php echo esc_attr($id) ?>">
                    <?php echo $measurements['humidex']['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by DataOutput::output_iconic_value(): constant class names, color and extra class validated by regular expressions ?>
                </div>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-med-value lws-widget-med-value-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['humidex']['value']); ?></div>
                        <?php if ($measurements['humidex']['unit'] !== ''):?><div class="lws-widget-med-unit lws-widget-med-unit-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['humidex']['unit']); ?></div><?php endif;?>
                    </div>
                </div>
            </div>
            <?php if ($show_windchill || $show_steadman || $show_summer_simmer):?>
                <div class="lws-widget-bevel lws-widget-bevel-<?php echo esc_attr($id) ?>"></div>
            <?php endif;?>
        <?php endif;?>

        <?php if ($show_summer_simmer):?>
            <!-- SUMMER_SIMMER -->
            <div class="lws-widget-row lws-widget-row-single-<?php echo esc_attr($id) ?>"<?php echo ($show_tooltip ? ' title="'.esc_html__('Summer Simmer index', 'live-weather-station').'"' : ''); ?>>
                <div class="lws-widget-column lws-widget-column-icon-<?php echo esc_attr($id) ?>">
                    <?php echo $measurements['summer_simmer']['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by DataOutput::output_iconic_value(): constant class names, color and extra class validated by regular expressions ?>
                </div>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-med-value lws-widget-med-value-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['summer_simmer']['value']); ?></div>
                        <?php if ($measurements['summer_simmer']['unit'] !== ''):?><div class="lws-widget-med-unit lws-widget-med-unit-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['summer_simmer']['unit']); ?></div><?php endif;?>
                    </div>
                </div>
            </div>
            <?php if ($show_windchill || $show_steadman):?>
                <div class="lws-widget-bevel lws-widget-bevel-<?php echo esc_attr($id) ?>"></div>
            <?php endif;?>
        <?php endif;?>

        <?php if ($show_steadman):?>
            <!-- STEADMAN -->
            <div class="lws-widget-row lws-widget-row-single-<?php echo esc_attr($id) ?>"<?php echo ($show_tooltip ? ' title="'.esc_html__('Steadman index', 'live-weather-station').'"' : ''); ?>>
                <div class="lws-widget-column lws-widget-column-icon-<?php echo esc_attr($id) ?>">
                    <?php echo $measurements['steadman']['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by DataOutput::output_iconic_value(): constant class names, color and extra class validated by regular expressions ?>
                </div>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-med-value lws-widget-med-value-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['steadman']['value']); ?></div>
                        <?php if ($measurements['steadman']['unit'] !== ''):?><div class="lws-widget-med-unit lws-widget-med-unit-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['steadman']['unit']); ?></div><?php endif;?>
                    </div>
                </div>
            </div>
            <?php if ($show_windchill):?>
                <div class="lws-widget-bevel lws-widget-bevel-<?php echo esc_attr($id) ?>"></div>
            <?php endif;?>
        <?php endif;?>


        <?php if ($show_windchill):?>
            <!-- WIND CHILL -->
            <div class="lws-widget-row lws-widget-row-single-<?php echo esc_attr($id) ?>"<?php echo ($show_tooltip ? ' title="'.esc_html__('Wind chill', 'live-weather-station').'"' : ''); ?>>
                <div class="lws-widget-column lws-widget-column-icon-<?php echo esc_attr($id) ?>">
                    <?php echo $measurements['windchill']['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by DataOutput::output_iconic_value(): constant class names, color and extra class validated by regular expressions ?>
                </div>
                <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                    <div class="lws-widget-column lws-widget-column-<?php echo esc_attr($id) ?>">
                        <div class="lws-widget-med-value lws-widget-med-value-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['windchill']['value']); ?></div>
                        <?php if ($measurements['windchill']['unit'] !== ''):?><div class="lws-widget-med-unit lws-widget-med-unit-<?php echo esc_attr($id) ?>"><?php echo wp_kses_post($measurements['windchill']['unit']); ?></div><?php endif;?>
                    </div>
                </div>
            </div>
        <?php endif;?>
        </div>
    </div>
</div>