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
     * keep their exact look: 0 is the gradient, 1 the former "flat design" checkbox. 2 was a style of the 4.0.0
     * development versions, shown now as flat.
     *
     * @since 4.0.0
     */
    const STYLE_CLASSIC_GRADIENT = 0;
    const STYLE_CLASSIC_FLAT = 1;
    const STYLE_DEFAULT = 1;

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
        if ($value === 2) {
            return self::STYLE_CLASSIC_FLAT;
        }
        return ($value === self::STYLE_CLASSIC_FLAT) ? self::STYLE_CLASSIC_FLAT : self::STYLE_CLASSIC_GRADIENT;
    }

    /**
     * The styles offered in the settings of a widget.
     *
     * @return array The labels, by style.
     * @since 4.0.0
     */
    public static function style_options() {
        return array(
            self::STYLE_CLASSIC_FLAT => __('Flat', 'live-weather-station'),
            self::STYLE_CLASSIC_GRADIENT => __('Gradient', 'live-weather-station'),
        );
    }

    /**
     * A color as red, green, blue and alpha, from a hex color or rgb()/rgba().
     *
     * @param string $color The color.
     * @return array|null The components, null if the color is not understood.
     * @since 4.0.0
     */
    private static function rgba_components($color) {
        $color = preg_replace('/\s+/', '', (string)$color);
        if (preg_match('/^#([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$/', $color, $m)) {
            $hex = strlen($m[1]) === 3 ? $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2] : $m[1];
            return array(hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2)), 1.0);
        }
        if (preg_match('/^rgba?\(([0-9.]+),([0-9.]+),([0-9.]+)(?:,([0-9.]+))?\)$/', $color, $m)) {
            return array((int)$m[1], (int)$m[2], (int)$m[3], isset($m[4]) ? (float)$m[4] : 1.0);
        }
        return null;
    }

    /**
     * The relative luminance of a color (WCAG 2).
     *
     * @param array $c The components.
     * @return float The luminance, from 0 (black) to 1 (white).
     * @since 4.0.0
     */
    private static function luminance($c) {
        $l = array();
        for ($i = 0; $i < 3; $i++) {
            $v = $c[$i] / 255;
            $l[$i] = $v <= 0.03928 ? $v / 12.92 : pow(($v + 0.055) / 1.055, 2.4);
        }
        return 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2];
    }

    /**
     * The contrast ratio of two colors (WCAG 2).
     *
     * @param array $a The components of the first color.
     * @param array $b The components of the second color.
     * @return float The ratio, from 1 to 21.
     * @since 4.0.0
     */
    private static function contrast($a, $b) {
        $x = self::luminance($a);
        $y = self::luminance($b);
        return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
    }

    /**
     * The CSS fixes added to both styles: readable text on the light end of the gradient, visible edge of a light
     * widget shown without border.
     *
     * @param integer $style The style.
     * @param string $id The unique id of the widget.
     * @param string $wtype The type of the widget.
     * @param string $txt_color The text color of the widget.
     * @param string $base The background color of the widget (light end of the gradient), as rgba() or a hex color.
     * @param string $dark Optional. The dark end of the gradient, as rgba() or a hex color.
     * @param boolean $borders Optional. Whether the separators and the border are shown.
     * @return string The CSS rules, made of fixed values and of the validated arguments.
     * @since 4.0.0
     */
    public static function style_css($style, $id, $wtype, $txt_color, $base = '', $dark = '', $borders = true) {
        $style = self::sanitize_style($style);
        $id = preg_replace('/[^A-Za-z0-9_-]/', '', (string)$id);
        $wtype = preg_replace('/[^a-z]/', '', (string)$wtype);
        $txt_color = preg_match('/^#[0-9A-Fa-f]{3,8}$/', (string)$txt_color) ? $txt_color : '#ffffff';
        $base = preg_replace('/\s+/', '', (string)$base);
        if (!preg_match('/^(#[0-9A-Fa-f]{3,8}|rgba?\([0-9.,]+\))$/', $base)) {
            $base = '';
        }
        $dark = preg_replace('/\s+/', '', (string)$dark);
        if (!preg_match('/^(#[0-9A-Fa-f]{3,8}|rgba?\([0-9.,]+\))$/', $dark)) {
            $dark = '';
        }
        $box = '.lws-widget-' . $wtype . '-' . $id;
        $css = '';
        $txt = self::rgba_components($txt_color);
        $bg = self::rgba_components($base);
        // A light widget without border fades into a light page: a thin edge keeps its shape.
        if ($bg && $bg[3] > 0.5 && self::luminance($bg) > 0.8 && !$borders) {
            $css .= $box . '{box-shadow:0 0 0 1px rgba(0,0,0,.14);}';
        }
        // The light end of the classic gradient is darkened until a light text reaches a 4.5:1 contrast.
        if ($style === self::STYLE_CLASSIC_GRADIENT && $txt && $bg && $dark !== '' && self::luminance($txt) > self::luminance($bg)) {
            $adjusted = $bg;
            for ($i = 0; $i < 20 && self::contrast($txt, $adjusted) < 4.5; $i++) {
                for ($j = 0; $j < 3; $j++) {
                    $adjusted[$j] = (int)round($adjusted[$j] * 0.95);
                }
            }
            if ($adjusted !== $bg) {
                $light = 'rgba(' . $adjusted[0] . ',' . $adjusted[1] . ',' . $adjusted[2] . ',' . round($adjusted[3], 2) . ')';
                $css .= $box . '{background:linear-gradient(to bottom,' . $dark . ' 10px,' . $light . ' 200px);}';
            }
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



