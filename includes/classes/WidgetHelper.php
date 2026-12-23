<?php

namespace WeatherStation\UI\Widget;

use WeatherStation\Utilities\CSS;

/**
 * Helper for widgets
 *
 * @package Includes\Classes
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.7.5
 */
class WidgetHelper {

    /**
     * Styles of the widgets, stored in the 'flat_design' setting of each widget so that the widgets saved before 4.0.0
     * keep their exact look: 0 and 1 are the former gradient and "flat design", 2 to 4 the styles added in 4.0.0.
     *
     * @since 4.0.0
     */
    const STYLE_CLASSIC_GRADIENT = 0;
    const STYLE_CLASSIC_FLAT = 1;
    const STYLE_GRADIENT = 2;
    const STYLE_FLAT = 3;
    const STYLE_RELIEF = 4;
    const STYLE_DEFAULT = 2;

    /**
     * A valid style, whatever was stored or posted (a former checkbox gives 0 or 1).
     *
     * @param mixed $value The stored or posted value.
     * @return integer The style.
     * @since 4.0.0
     */
    public static function sanitize_style($value) {
        if ($value === true || $value === 'on') {
            return self::STYLE_CLASSIC_FLAT;
        }
        $value = is_numeric($value) ? (int)$value : 0;
        return ($value >= self::STYLE_CLASSIC_GRADIENT && $value <= self::STYLE_RELIEF) ? $value : self::STYLE_CLASSIC_GRADIENT;
    }

    /**
     * The styles offered in the settings of a widget.
     *
     * @return array The labels, by style.
     * @since 4.0.0
     */
    public static function style_options() {
        return array(
            self::STYLE_GRADIENT => __('Gradient', 'live-weather-station'),
            self::STYLE_FLAT => __('Flat', 'live-weather-station'),
            self::STYLE_RELIEF => __('Soft relief', 'live-weather-station'),
            self::STYLE_CLASSIC_GRADIENT => __('Classic gradient', 'live-weather-station'),
            self::STYLE_CLASSIC_FLAT => __('Classic flat', 'live-weather-station'),
        );
    }

    /**
     * The CSS added by the styles of 4.0.0 (nothing for the classic ones, which keep the former look).
     *
     * @param integer $style The style.
     * @param string $id The unique id of the widget.
     * @param string $wtype The type of the widget.
     * @param string $txt_color The text color of the widget.
     * @param string $base The background color of the widget, as rgba() or a hex color.
     * @return string The CSS rules, made of fixed values and of the validated arguments.
     * @since 4.0.0
     */
    public static function style_css($style, $id, $wtype, $txt_color, $base = '') {
        $style = self::sanitize_style($style);
        if ($style < self::STYLE_GRADIENT) {
            return '';
        }
        $id = preg_replace('/[^A-Za-z0-9_-]/', '', (string)$id);
        $wtype = preg_replace('/[^a-z]/', '', (string)$wtype);
        $txt_color = preg_match('/^#[0-9A-Fa-f]{3,8}$/', (string)$txt_color) ? $txt_color : '#ffffff';
        $base = preg_replace('/\s+/', '', (string)$base);
        if (!preg_match('/^(#[0-9A-Fa-f]{3,8}|rgba?\([0-9.,]+\))$/', $base)) {
            $base = '';
        }
        switch (get_option('live_weather_station_w_box_radius')) {
            case 'short':
                $radius = 4;
                break;
            case 'large':
                $radius = 12;
                break;
            case 'none':
                $radius = 0;
                break;
            default:
                $radius = 8;
        }
        $c = '.lws-widget-container-' . $id;
        $box = '.lws-widget-' . $wtype . '-' . $id;
        $outer = '.lws-widget-outer-' . $wtype . '-' . $id;
        $css = $c . '{font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica Neue,Arial,sans-serif;font-weight:400;letter-spacing:.2px;text-shadow:none;}';
        // Explicit classes, no attribute selector: the template only lets letters, digits, spaces and #,.:;(){}%_!- through.
        $values = array();
        $units = array();
        foreach (array('big', 'med', 'small') as $size) {
            foreach (($size === 'small' ? array('-up', '-down') : array('')) as $place) {
                $values[] = $c . ' .lws-widget-' . $size . '-value' . $place . '-' . $id;
                $units[] = $c . ' .lws-widget-' . $size . '-unit' . $place . '-' . $id;
            }
        }
        $css .= implode(',', $values) . '{font-family:inherit;font-variant-numeric:tabular-nums;font-weight:500;}';
        $css .= implode(',', $units) . '{font-family:inherit;opacity:.8;}';
        $css .= $c . ' .lws-widget-title{font-weight:600;}';
        $css .= $c . ' .lws-widget-subtitle{opacity:.85;}';
        $css .= $c . ' .lws-widget-wiheader{height:128px;}';
        $css .= $c . ' .lws-widget-bevel{box-shadow:none;border-bottom:1px solid rgba(127,127,127,.3);border-bottom-color:color-mix(in srgb,' . $txt_color . ' 16%,transparent);}';
        $css .= $box . ',' . $outer . '{border-radius:' . $radius . 'px;}';
        $css .= $box . '{border:none;}';
        if ($base !== '') {
            // Standard syntax: the former rules rely on the -webkit- prefixed gradient.
            $css .= $box . '{background:' . $base . ';}';
        }
        if ($style === self::STYLE_GRADIENT && $base !== '') {
            $css .= $box . '{background:linear-gradient(to bottom,rgba(255,255,255,.07),rgba(0,0,0,.07)),' . $base . ';}';
            $css .= $c . '{text-shadow:0 1px 1px rgba(0,0,0,.16);}';
        }
        if ($style === self::STYLE_RELIEF) {
            $css .= $box . '{box-shadow:inset 0 1px 0 rgba(255,255,255,.14);}';
            $css .= $outer . '{box-shadow:0 1px 2px rgba(0,0,0,.12),0 10px 24px -10px rgba(0,0,0,.45);}';
        }
        return $css;
    }

    /**
     * Get the text shadow.
     *
     * @return string The shadow string, ready to be inserted in css declaration.
     * @since 3.7.5
     */
    public static function text_shadow() {
        $result = '';
        $shadow = CSS::shadow(  get_option('live_weather_station_w_text_shadow_position'),
                                get_option('live_weather_station_w_text_shadow_length'),
                                get_option('live_weather_station_w_text_shadow_diffusion'),
                                get_option('live_weather_station_w_text_shadow_obscurity'),
                                get_option('live_weather_station_w_text_shadow_color'));
        if ($shadow !== '') {
            $result = 'text-shadow:' . $shadow . ';';
        }
        return $result;
    }

    /**
     * Get the SVG drop shadow.
     *
     * @return string The shadow string, ready to be inserted in css declaration.
     * @since 3.7.5
     */
    public static function svg_shadow() {
        $result = '';
        $shadow = CSS::shadow(  get_option('live_weather_station_w_text_shadow_position'),
                                get_option('live_weather_station_w_text_shadow_length'),
                                get_option('live_weather_station_w_text_shadow_diffusion'),
                                get_option('live_weather_station_w_text_shadow_obscurity'),
                                get_option('live_weather_station_w_text_shadow_color'));
        if ($shadow !== '') {
            $result = 'filter: drop-shadow(' . $shadow . ');';
        }
        return $result;
    }

    /**
     * Get the box shadow.
     *
     * @return string The shadow string, ready to be inserted in css declaration.
     * @since 3.7.5
     */
    public static function box_shadow() {
        $result = '';
        $shadow = CSS::shadow(  get_option('live_weather_station_w_box_shadow_position'),
                                get_option('live_weather_station_w_box_shadow_length'),
                                get_option('live_weather_station_w_box_shadow_diffusion'),
                                get_option('live_weather_station_w_box_shadow_obscurity'),
                                get_option('live_weather_station_w_box_shadow_color'));
        if ($shadow !== '') {
            $result = 'box-shadow:' . $shadow . ';';
        }
        return $result;
    }

    /**
     * Get the box radius.
     *
     * @return string The border radius string, ready to be inserted in css declaration.
     * @since 3.7.5
     */
    public static function box_radius() {
        $result = '';
        switch (get_option('live_weather_station_w_box_radius')) {
            case 'short':
                $size = 2 ;
                break;
            case 'medium':
                $size = 4 ;
                break;
            case 'large':
                $size = 8 ;
                break;
            default:
                $size = 0;
        }
        if ($size > 0) {
            $result = 'border-radius:' . $size . 'px;';
        }
        return $result;
    }
}



