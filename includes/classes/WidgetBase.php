<?php

namespace WeatherStation\UI\Widget;

use WeatherStation\System\Cache\Cache;
use WeatherStation\System\Output\Guard;

/**
 * Outdoor weather widget class for Weather Station plugin
 *
 * @since 3.8.0
 */
abstract class Base extends \WP_Widget {


    /**
     * What a widget shows, for the visibility check: its station, or its module (the indoor widget names a module only).
     *
     * @param array $instance The settings of the widget.
     * @return array The attributes for live_weather_station_visitor_may_see().
     * @since 4.0.0
     */
    protected static function visibility_attributes($instance) {
        $attributes = array();
        foreach (array('station' => 'device_id', 'module' => 'module_id') as $key => $attribute) {
            if (is_array($instance) && isset($instance[$key]) && is_scalar($instance[$key]) && (string)$instance[$key] !== '') {
                $attributes[$attribute] = (string)$instance[$key];
            }
        }
        // A widget which names nothing shows nothing: an unknown station is not public.
        if (count($attributes) === 0) {
            $attributes['device_id'] = 'none';
        }
        return $attributes;
    }

    /**
     * Get the widget output.
     *
     * @param array $args An array containing the widget's arguments.
     * @param array $instance An array containing settings for the widget.
     * @return string The widget content.
     * @since 3.8.0
     */
    public abstract function widget_content($args, $instance);

    /**
     * Enqueues widget styles.
     *
     * @since 3.8.0
     */
    public function enqueue_styles() {
        wp_enqueue_style('lws-public');
        wp_enqueue_style('lws-weather-icons');
        wp_enqueue_style('lws-weather-icons-wind');
        live_weather_station_font_awesome();
    }

    /**
     * Get the widget output.
     *
     * @param array $args An array containing the widget's arguments.
     * @param array $instance An array containing settings for the widget.
     * @since 3.8.0
     */
    public function widget($args, $instance) {
        // A visitor sees nothing of a station which is not public, nor of a hidden module.
        if (!live_weather_station_visitor_may_see(self::visibility_attributes($instance))) {
            return;
        }
        $this->enqueue_styles();
        // The AJAX mode needs a stored widget instance to refer to (the server never trusts client-supplied settings).
        // Widgets rendered without a real sidebar slot (Legacy Widget block, Customizer preview: number = -1 or
        // unsaved) have no stored instance and are rendered inline. Never coerce with absint(): -1 would become 1.
        $number = (isset($this->number) && is_numeric($this->number) && (int)$this->number > 0) ? (int)$this->number : 0;
        if ($number > 0) {
            $stored = get_option('widget_' . $this->id_base);
            if (!is_array($stored) || !isset($stored[$number]) || !is_array($stored[$number]) ||
                self::sanitize_instance($stored[$number]) != self::sanitize_instance((array)$instance)) {
                $number = 0;
            }
        }
        if ($number > 0 && (bool)get_option('live_weather_station_ajax_widget', 1) && !is_admin()) {
            wp_enqueue_script('jquery');
            $cache_id = md5(serialize(array_merge($args, $instance)));
            $result = Cache::get_widget($cache_id);
            if (!$result) {
                $fingerprint = uniqid('', true);
                $uuid = substr ($fingerprint, strlen($fingerprint)-6, 80);
                $widget = str_replace('weatherstation\ui\widget\\', '', strtolower(static::class));
                $uniq = 'widget-' . $widget . '-' . $uuid;
                $id = 'id="' . $uniq . '"';
                $before = '<div id="' . $uniq . '" class="widget lws-widget-wrapper">';
                $after = '</div>';
                if (array_key_exists('before_widget', $args) && array_key_exists('after_widget', $args)) {
                    if (preg_match('/(?<![\w-])id="/i', $args['before_widget'])) {
                        $before = preg_replace('/(?<![\w-])id="[^"]*"/i', $id,  $args['before_widget'], 1);
                    }
                    else {
                        $before = str_replace('class=', $id . ' class=', $args['before_widget']);
                    }
                    $after = $args['after_widget'];
                }
                $result = $before . '&nbsp;';
                $jsInitId = wp_unique_id('lws');
                $result .= live_weather_station_print_begin_script($jsInitId) . PHP_EOL;
                $result .= '  ' . live_weather_station_query_helper() . PHP_EOL;
                $result .= '  lwsReady(function($) {'.PHP_EOL;
                $result .= '    lwsQuery(' . Guard::js('widget/' . $widget) . ', ' . Guard::js('lws_w_' . $widget) . ', {wnum: ' . $number . '}, true, function(data) {$("#' . $uniq . '").html(data);}, function() {$("#' . $uniq . '").hide();});' . PHP_EOL;
                $result .= '  });' . PHP_EOL;
                $result .= live_weather_station_print_end_script($jsInitId);
                $result .= $after;
                Cache::set_widget($cache_id, $result);
            }
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a safe JS literal.
            echo $result;
        }
        else {
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- widget markup (it can hold script and canvas elements) built by widget_content() of the widget classes, which escape their own values; before_widget/after_widget come from the theme sidebar definition, as for any WordPress widget.
            echo $this->widget_content($args, $instance);
        }
    }

    /**
     * Get the widget settings as js vars.
     *
     * @return string The vars strings ready to print.
     * @since 3.8.0
     */
    public function outputvar($args, $instance) {
        $result = '';
        $excluded = array('name', 'id', 'description', 'widget_id', 'widget_name');
        foreach (array_merge($args, $instance) as $key => $arg) {
            if (!in_array($key, $excluded)) {
                if (!is_string($key) || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key)) {
                    continue;
                }
                if (is_bool($arg)) {
                    $result .= $key . ':' . ($arg?'true':'false') . ', ';
                    continue;
                }
                if (is_numeric($arg) || is_string($arg)) {
                    $result .= $key . ':' . Guard::js($arg) . ', ';
                    continue;
                }
            }
        }
        return $result;
    }

    /**
     * Sanitize a color setting.
     *
     * @param mixed $value The candidate (#rgb, #rrggbb, with or without #).
     * @param string $default The value returned if the candidate is not acceptable.
     * @return string The color, with a leading #, or the default.
     * @since 4.0.0
     */
    protected static function sanitize_color($value, $default = '') {
        if (is_scalar($value) && preg_match('/^#?([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$/', trim((string)$value), $m)) {
            return '#' . $m[1];
        }
        return $default;
    }

    /**
     * Sanitize a picture URL setting. The special value "self" is kept.
     * The result can safely be inserted in a CSS url("...") declaration or in an HTML attribute.
     *
     * @param mixed $value The candidate.
     * @return string The URL or an empty string.
     * @since 4.0.0
     */
    protected static function sanitize_url($value) {
        if (!is_string($value)) {
            return '';
        }
        $value = trim($value);
        if ($value === 'self') {
            return $value;
        }
        $url = esc_url_raw($value, array('http', 'https'));
        if ($url === '' || preg_match('/["\\\\\s<>]/', $url)) {
            return '';
        }
        return str_replace(array('(', ')', "'"), array('%28', '%29', '%27'), $url);
    }

    /**
     * Get a CSS background-image declaration from a picture URL.
     *
     * @param string $url The URL.
     * @return string The CSS declaration, or an empty string if the URL is not acceptable.
     * @since 4.0.0
     */
    protected static function css_background($url) {
        $url = self::sanitize_url($url);
        if ($url === '' || $url === 'self') {
            return '';
        }
        return 'background-image: url("' . $url . '");';
    }

    /**
     * Sanitize the settings of a widget instance (same rules as in update() methods), whatever the widget is.
     *
     * @param array $instance The settings.
     * @return array The sanitized settings.
     * @since 4.0.0
     */
    protected static function sanitize_instance($instance) {
        $result = array();
        foreach ((array)$instance as $key => $val) {
            if (!is_string($key) || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key)) {
                continue;
            }
            switch ($key) {
                case 'subtitle':
                case 'format':
                case 'mode':
                case 'bg_opacity':
                case 'width':
                    $result[$key] = absint($val);
                    break;
                case 'bg_color':
                    $result[$key] = self::sanitize_color($val, '#444444');
                    break;
                case 'txt_color':
                    $result[$key] = self::sanitize_color($val, '#ffffff');
                    break;
                case 'station':
                case 'module':
                    $result[$key] = Guard::token($val, 'N/A');
                    break;
                default:
                    if (substr($key, -4) === '_url') {
                        $result[$key] = self::sanitize_url($val);
                    }
                    else {
                        $result[$key] = is_scalar($val) ? sanitize_text_field((string)$val) : '';
                    }
            }
        }
        return $result;
    }

    /**
     * Get the widget content via ajax.
     *
     * Design note: the widget markup is cached and served to every visitor, so no per-user nonce can be baked in it
     * (this is why the former 'lws_widget_nonce' check, which was verified but never created, always failed).
     * Instead, this public endpoint does not trust anything coming from the client: it only receives the number of
     * the widget instance and loads the settings saved by the administrator in the widget option. It is read-only and
     * rate-limited.
     *
     * @since 3.8.0
     */
    public static function lws_widget_callback() {
        live_weather_station_public_rate_limit('lws_widget_' . static::class);
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- Public read-only endpoint (see the docblock above): only the number of the widget and the language of the page are read; no state is modified.
        $number = (isset($_POST['wnum']) && is_scalar($_POST['wnum'])) ? absint($_POST['wnum']) : 0;
        if (isset($_POST['lws_locale']) && is_string($_POST['lws_locale'])) {
            live_weather_station_use_page_locale(sanitize_text_field(wp_unslash($_POST['lws_locale'])));
        }
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        $content = static::saved_widget_content($number);
        if ($content === false) {
            status_header(404);
            exit ('');
        }
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- widget markup (it can hold script and canvas elements) built by widget_content() of the widget classes, which escape their own values; before_widget/after_widget come from the theme sidebar definition, as for any WordPress widget.
        echo (string)$content;
        exit;
    }

    /**
     * Get the content of a widget saved by the administrator.
     *
     * @param int $number The number of the widget.
     * @return string|false|null The content, false if there is no such widget, null if the visitor may not see the station.
     * @since 4.0.0
     */
    public static function saved_widget_content($number) {
        $widget = new static;
        $options = get_option('widget_' . $widget->id_base);
        if ($number < 1 || !is_array($options) || !isset($options[$number]) || !is_array($options[$number])) {
            return false;
        }
        $args = array('before_widget' => '', 'after_widget' => '', 'before_title' => '', 'after_title' => '');
        $instance = self::sanitize_instance($options[$number]);
        if (!live_weather_station_visitor_may_see(self::visibility_attributes($instance))) {
            return null;
        }
        return (string)$widget->widget_content($args, $instance);
    }

    /**
     * Get the time zone of the station, before its modules are read: they come in no fixed order.
     *
     * @param array $modules The widget data.
     * @return string The time zone, empty if it is unknown.
     * @since 4.0.0
     */
    protected function get_station_timezone($modules) {
        foreach ($modules['modules'] as $module) {
            if ($module['type'] == 'NAMain' && isset($module['measurements']['loc_timezone']['value'])) {
                return $module['measurements']['loc_timezone']['value'];
            }
        }
        return '';
    }
}
