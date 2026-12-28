<?php

namespace WeatherStation\System\Plugin;

use WeatherStation\Data\Output;
use WeatherStation\SDK\Clientraw\Plugin\StationCollector;


/**
 * The public front functionality of the plugin.
 *
 * @since 1.0.0
 */
class Frontend {

	use Output;

	private $Live_Weather_Station;
	private $version;
	private $allowed_shortcodes = array('live-weather-station-textual', 'live-weather-station-icon', 'live-weather-station-snapshot', 'live-weather-station-timelapse');

	/**
	 * Initialize the class and set its properties.
	 *
	 * @param string $Live_Weather_Station The name of the plugin.
	 * @param string $version The version of this plugin.
     * @since 1.0.0
     *
     */
	public function __construct( $Live_Weather_Station, $version ) {
		$this->Live_Weather_Station = $Live_Weather_Station;
		$this->version = $version;
	}

    /**
     * Registers (but don't enqueues) the styles for the public-front side of the site.
     *
     * In doing this way, we can enqueue the needed styles only when rendering shortcodes...
     * /!\ for widgets it is not possible to use registered styles, full enqueueing must be used instead.
     *
     * @since 3.2.0
     */
    public function register_styles() {
        live_weather_station_register_style('lws-public', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/live-weather-station-public.min.css');
        wp_add_inline_style('lws-public', live_weather_station_lcd_font_face());
        live_weather_station_register_style('lws-font-chart-icons', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/font-chart-icons.min.css');
        live_weather_station_register_style('lws-lcd', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/lws-lcd.min.css');
        wp_add_inline_style('lws-lcd', live_weather_station_lcd_font_face());
        live_weather_station_register_style('lws-table', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/live-weather-station-table.min.css');
        live_weather_station_register_style('lws-font-awesome-7', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/fontawesome-7.min.css');
        live_weather_station_register_style('lws-weather-icons', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/weather-icons.min.css');
        live_weather_station_register_style('lws-weather-icons-wind', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/weather-icons-wind.min.css');
        live_weather_station_register_style('lws-nvd3', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/nv.d3.min.css', array(), false);
        live_weather_station_register_style('lws-cal-heatmap', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/cal-heatmap.min.css');
        live_weather_station_register_style('lws-leaflet', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/leaflet.min.css');
        live_weather_station_register_style('lws-leaflet-140', LIVE_WEATHER_STATION_PUBLIC_URL, 'css/leaflet-140.min.css');
    }

	/**
	 * Enqueues the public stylesheet when a shortcode of the plugin is rendered.
	 *
	 * @param false|string $output The output given by another filter, left as it is.
	 * @param string $tag The name of the shortcode.
	 * @return false|string The same output.
	 * @since 4.0.0
	 */
	public function enqueue_shortcode_style($output, $tag) {
		if (strpos((string)$tag, 'live-weather-station-') === 0) {
			wp_enqueue_style('lws-public');
		}
		return $output;
	}

	/**
	 * Removes the blank lines of the scripts printed by the shortcodes of the plugin.
	 *
	 * In a template or a template part, WordPress runs the shortcodes before the Shortcode block, and this block
	 * then turns every blank line into a paragraph, even in a script.
	 *
	 * @param string $output The output of the shortcode.
	 * @param string $tag The name of the shortcode.
	 * @return string The output, its scripts without blank line.
	 * @since 4.0.0
	 */
	public function protect_shortcode_scripts($output, $tag) {
		if (!is_string($output) || strpos((string)$tag, 'live-weather-station-') !== 0) {
			return $output;
		}
		$result = preg_replace_callback('#(<script\b[^>]*>)(.*?)(</script>)#is', static function ($parts) {
			return $parts[1] . trim((string)preg_replace('/\s*\n\s*/', "\n", $parts[2])) . $parts[3];
		}, $output);
		return $result === null ? $output : $result;
	}


	/**
	 * Enqueues the scripts for the public-front side of the site.
	 *
	 * No public script is enqueued globally: every script is registered, then enqueued on demand when rendering
	 * shortcodes. The method is kept because SystemPluginCore still hooks it on wp_enqueue_scripts.
	 *
	 * @since 1.0.0
	 */
	public function enqueue_scripts() {
	}

    /**
     * Registers (but don't enqueues) the scripts for the public-front side of the site.
     *
     * In doing this way, we can enqueue the needed scripts only when rendering shortcodes...
     *
     * @since 1.0.0
     */
    public function register_scripts() {
        live_weather_station_register_script('lws-lcd', LIVE_WEATHER_STATION_PUBLIC_URL, 'js/lws-lcd.min.js', array('jquery'));
        live_weather_station_register_script('lws-tween', LIVE_WEATHER_STATION_PUBLIC_URL, 'js/tween.min.js');
        live_weather_station_register_script('lws-steelseries', LIVE_WEATHER_STATION_PUBLIC_URL, 'js/steelseries.min.js', array('jquery', 'lws-tween'));
        live_weather_station_register_script('lws-radarchart', LIVE_WEATHER_STATION_PUBLIC_URL, 'js/radarchart.min.js', array('lws-d3'));
        live_weather_station_register_script('lws-bilinechart', LIVE_WEATHER_STATION_PUBLIC_URL, 'js/bilinechart.min.js', array('lws-nvd3'));
        live_weather_station_register_script('lws-scale-radial', LIVE_WEATHER_STATION_PUBLIC_URL, 'js/d3-scale-radial.min.js', array('lws-d4'));
        live_weather_station_register_script('lws-windrose', LIVE_WEATHER_STATION_PUBLIC_URL, 'js/windrose.min.js', array('lws-d4', 'lws-scale-radial'));
        wp_register_script('lws-clipboard', false, array('clipboard', 'jquery'), LIVE_WEATHER_STATION_VERSION, false); // the copy of clipboard.js shipped with WordPress is used (the plugin no longer bundles its own)
        live_weather_station_register_script('lws-raphael', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/raphael.min.js', array('jquery'));
        live_weather_station_register_script('lws-justgage', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/justgage.min.js', array('lws-raphael'));
        live_weather_station_register_script('lws-d3', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/d3.v3.min.js', array('jquery'));
        live_weather_station_register_script('lws-d4', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/d3.v4.min.js', array('jquery'));
        live_weather_station_register_script('lws-nvd3', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/nv.d3.v3.min.js', array('lws-d3'));
        live_weather_station_register_script('lws-cal-heatmap', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/cal-heatmap.min.js', array('lws-d3'));
        live_weather_station_register_script('lws-colorbrewer', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/colorbrewer.min.js');
        live_weather_station_register_script('lws-spin', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/spin.min.js');
        live_weather_station_register_script('lws-fa-loader', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/fontawesome.min.js');
        live_weather_station_register_script('lws-fa-all', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/fontawesome-all.min.js');
        live_weather_station_register_script('lws-fa-brands', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/fa-brands.min.js', array('lws-fa-loader'), true);
        live_weather_station_register_script('lws-fa-regular', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/fa-regular.min.js', array('lws-fa-loader'), true);
        live_weather_station_register_script('lws-fa-solid', LIVE_WEATHER_STATION_PUBLIC_URL , 'js/fa-solid.min.js', array('lws-fa-loader'), true);
        live_weather_station_register_script('lws-leaflet', LIVE_WEATHER_STATION_PUBLIC_URL, 'js/leaflet-194.min.js');
        // Leaflet 1.4 stays for the Windy maps only: the Windy map API accepts no other version.
        live_weather_station_register_script('lws-leaflet-140', LIVE_WEATHER_STATION_PUBLIC_URL, 'js/leaflet-140.min.js');
        live_weather_station_register_script('lws-stamen-boot', LIVE_WEATHER_STATION_PUBLIC_URL, 'js/stamen.min.js');
        wp_register_script('lws-windy-boot', 'https://api.windy.com/assets/map-forecast/libBoot.js', array(), LIVE_WEATHER_STATION_VERSION, (bool)get_option('live_weather_station_footer_scripts', false));

    }

	/**
	 * Callback method for querying data for graphs.
	 *
	 * @since 3.4.0
	 */
	public function lws_graph_data_callback() {
        $this->lws_rate_limit('lws_graph_data_callback');
        $answer = $this->live_answer('graph', $this->lws_posted_values());
        // The script reads this answer with JSON.parse(): plain text, so a browser never renders it as a page (application/json would be decoded by jQuery before, and break the script).
        if (!headers_sent()) {
            header('Content-Type: text/plain; charset=' . get_option('blog_charset'));
        }
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- AJAX response read as JSON by the script: live_answer() returns the JSON series built by DataOutput (wp_json_encode)
        echo is_string($answer) ? $answer : '[]';
        exit;
    }

    /**
     * Callback method for querying data for graphs.
     *
     * @since 3.8.0
     */
    public function lws_ltgraph_data_callback() {
        $this->lws_rate_limit('lws_ltgraph_data_callback');
        $answer = $this->live_answer('ltgraph', $this->lws_posted_values());
        // The script reads this answer with JSON.parse(): plain text, so a browser never renders it as a page (application/json would be decoded by jQuery before, and break the script).
        if (!headers_sent()) {
            header('Content-Type: text/plain; charset=' . get_option('blog_charset'));
        }
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- AJAX response read as JSON by the script: live_answer() returns the JSON series built by DataOutput (wp_json_encode)
        echo is_string($answer) ? $answer : '[]';
        exit;
    }

    /**
     * Callback method for querying data for radial.
     *
     * @since 3.8.0
     */
    public function lws_radial_data_callback() {
        $this->lws_rate_limit('lws_radial_data_callback');
        $answer = $this->live_answer('radial', $this->lws_posted_values());
        // The script reads this answer with JSON.parse(): plain text, so a browser never renders it as a page (application/json would be decoded by jQuery before, and break the script).
        if (!headers_sent()) {
            header('Content-Type: text/plain; charset=' . get_option('blog_charset'));
        }
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- AJAX response read as JSON by the script: live_answer() returns the JSON series built by DataOutput (wp_json_encode)
        echo is_string($answer) ? $answer : '[]';
        exit;
    }

    /**
     * Callback method for querying code to inject for graphs.
     *
     * @since 3.4.0
     */
    public function lws_graph_code_callback() {
        $this->lws_rate_limit('lws_graph_code_callback');
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a safe JS literal.
        echo $this->graph_shortcodes($this->live_attributes('graph', $this->lws_posted_values()));
        exit;
    }

    /**
     * Callback method for querying code to inject for graphs.
     *
     * @since 3.8.0
     */
    public function lws_ltgraph_code_callback() {
        $this->lws_rate_limit('lws_ltgraph_code_callback');
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a safe JS literal.
        echo $this->ltgraph_shortcodes($this->live_attributes('ltgraph', $this->lws_posted_values()));
        exit;
    }

    /**
     * Callback method for querying code to inject for climat textual.
     *
     * @since 3.8.0
     */
    public function lws_lttextual_code_callback() {
        $this->lws_rate_limit('lws_lttextual_code_callback');
        $attributes = array();
        foreach ($this->lttextual_allowed_parameter as $param) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- public read-only AJAX endpoint (wp_ajax_nopriv): it only reads published weather data for anonymous visitors, changes no state, and a nonce would break full page caching
            if (array_key_exists($param, $_POST)) {
                $attributes[$param] = $this->lws_post_value($param);
            }
        }
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a safe JS literal.
        echo $this->lttextual_shortcodes($attributes);
        exit;
    }

    /**
     * Callback method for querying code to inject for graphs.
     *
     * @since 3.8.0
     */
    public function lws_radial_code_callback() {
        $this->lws_rate_limit('lws_radial_code_callback');
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Guard::js() returns a safe JS literal.
        echo $this->radial_shortcodes($this->live_attributes('radial', $this->lws_posted_values()));
        exit;
    }

    /**
     * Callback method for querying measurements by the lcd control.
     *
     * @since 1.0.0
     */
    public function lws_query_lcd_measurements_callback() {
        $this->lws_rate_limit('lws_query_lcd_measurements_callback');
        $answer = $this->live_answer('lcd', $this->lws_posted_values());
        wp_send_json(is_array($answer) ? $answer : array());
    }

    /**
     * Callback method for querying config for the clean gauge control.
     *
     * @since 2.1.0
     */
    public function lws_query_justgage_config_callback() {
        $this->lws_rate_limit('lws_query_justgage_config_callback');
        $_attributes = array();
        $_attributes['id'] = $this->lws_post_value('id');
        $_attributes['device_id'] = $this->lws_post_value('device_id');
        $_attributes['module_id'] = $this->lws_post_value('module_id');
        $_attributes['measure_type'] = $this->lws_post_value('measure_type');
        $_attributes['design'] = $this->lws_post_value('design');
        $_attributes['color'] = $this->lws_post_value('color');
        $_attributes['pointer'] = $this->lws_post_value('pointer');
        $_attributes['title'] = $this->lws_post_value('title');
        $_attributes['subtitle'] = $this->lws_post_value('subtitle');
        $_attributes['unit'] = $this->lws_post_value('unit');
        $_attributes['size'] = $this->lws_post_value('size');
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- public read-only AJAX endpoint (wp_ajax_nopriv): it only reads published weather data for anonymous visitors, changes no state, and a nonce would break full page caching
        if (array_key_exists('force', $_POST)) {
            $_attributes['force'] = $this->lws_post_value('force');
        }
        $response = $this->justgage_attributes($_attributes);
        wp_send_json($response);
    }

    /**
     * Callback method for querying measurements by the clean gauge control.
     *
     * @since 2.1.0
     */
    public function lws_query_justgage_measurements_callback() {
        $this->lws_rate_limit('lws_query_justgage_measurements_callback');
        $answer = $this->live_answer('justgage', $this->lws_posted_values());
        wp_send_json(is_array($answer) ? $answer : array());
    }

    /**
     * Callback method for querying config for the clean gauge control.
     *
     * @since 2.2.0
     */
    public function lws_query_steelmeter_config_callback() {
        $this->lws_rate_limit('lws_query_steelmeter_config_callback');
        $_attributes = array();
        $_attributes['device_id'] = $this->lws_post_value('device_id');
        $_attributes['module_id'] = $this->lws_post_value('module_id');
        $_attributes['measure_type'] = $this->lws_post_value('measure_type');
        $_attributes['design'] = $this->lws_post_value('design');
        $_attributes['frame'] = strtoupper($this->lws_post_value('frame'));
        $_attributes['background'] = strtoupper($this->lws_post_value('background'));
        $_attributes['orientation'] = strtoupper($this->lws_post_value('orientation'));
        $_attributes['main_pointer_type'] = strtoupper($this->lws_post_value('main_pointer_type'));
        $_attributes['main_pointer_color'] = strtoupper($this->lws_post_value('main_pointer_color'));
        $_attributes['aux_pointer_type'] = strtoupper($this->lws_post_value('aux_pointer_type'));
        $_attributes['aux_pointer_color'] = strtoupper($this->lws_post_value('aux_pointer_color'));
        $_attributes['knob'] = strtoupper($this->lws_post_value('knob'));
        $_attributes['lcd'] = strtoupper($this->lws_post_value('lcd'));
        $_attributes['alarm'] = strtoupper($this->lws_post_value('alarm'));
        $_attributes['trend'] = strtoupper($this->lws_post_value('trend'));
        $_attributes['minmax'] = $this->lws_post_value('minmax');
        $_attributes['index_style'] = strtoupper($this->lws_post_value('index_style'));
        $_attributes['index_color'] = strtoupper($this->lws_post_value('index_color'));
        $_attributes['glass'] = strtoupper($this->lws_post_value('glass'));
        $_attributes['size'] = $this->lws_post_value('size');
        $response = $this->steelmeter_attributes($_attributes);
        wp_send_json($response);
    }

    /**
     * Callback method for querying measurements by the clean gauge control.
     *
     * @since 2.2.0
     */
    public function lws_query_steelmeter_measurements_callback() {
        $this->lws_rate_limit('lws_query_steelmeter_measurements_callback');
        $answer = $this->live_answer('steelmeter', $this->lws_posted_values());
        wp_send_json(is_array($answer) ? $answer : array());
    }

    /**
     * Callback method for testing clientraw.txt validity.
     *
     * Registered only for logged-in users (wp_ajax_lws_clientraw_test, no nopriv) and restricted to administrators: it
     * performs an outbound connection / file access on a user-supplied resource.
     *
     * @since 3.0.0
     */
    public function lws_clientraw_test_callback() {
        if (!current_user_can(live_weather_station_manage_capability())) {
            wp_send_json(array('result' => __('You are not allowed to do this.', 'live-weather-station')), 403);
        }
        check_ajax_referer('lws_clientraw_test', 'nonce');
        $_attributes = array();
        $_attributes['connection_type'] = $this->lws_post_value('connection_type');
        $_attributes['resource'] = $this->lws_post_value('resource');
        $collector = new StationCollector();
        $s = $collector->test($_attributes['connection_type'], $_attributes['resource']);
        if ($s == '') {
            $s = __('File is accessible and its format seems good.', 'live-weather-station');
        }
        wp_send_json(array('result' => $s));
    }


    /**
     * Callback method for rendering allowed shortcodes (i.e. outputting only HTML).
     *
     * @since 3.6.0
     */
    public function lws_shortcode_callback() {
        $this->lws_rate_limit('lws_shortcode_callback');
        // Magic quotes add backslashes before quotes: remove them so the shortcode parser works. Values are never trusted by the SQL layer.
        $answer = $this->live_answer('shortcode', wp_unslash($this->lws_posted_values()));
        if ($answer === false) {
            exit('<p>' . esc_html__('Malformed shortcode. Please check it.', 'live-weather-station') . '</p>');
        }
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup of the shortcodes of this plugin (allowed_shortcodes), which escape their own values.
        echo is_string($answer) ? $answer : '';
        exit;
    }

    /**
     * Get the values sent by a live display through admin-ajax.php.
     *
     * @return array The values, as received: live_value() sanitizes them.
     * @since 4.0.0
     */
    private function lws_posted_values() {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- public read-only AJAX endpoint (wp_ajax_nopriv): it only reads published weather data for anonymous visitors, changes no state, and a nonce would break full page caching
        $values = $_POST;
        if (isset($values['lws_locale'])) {
            live_weather_station_use_page_locale($values['lws_locale']);
        }
        return $values;
    }

    /**
     * Get a sanitized value from $_POST.
     *
     * @param string $key The key of the value.
     * @return string The sanitized value, empty string if missing or not a scalar.
     * @since 4.0.0
     */
    private function lws_post_value($key) {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- public read-only AJAX endpoint (wp_ajax_nopriv): it only reads published weather data for anonymous visitors, changes no state, and a nonce would break full page caching; the callers which change something check their own nonce
        return $this->live_value($_POST, $key);
    }

    /**
     * Get a sanitized value sent by a live display.
     *
     * @param array $values The values received.
     * @param string $key The key of the value.
     * @return string The sanitized value, empty string if missing or not a scalar.
     * @since 4.0.0
     */
    private function live_value($values, $key) {
        if (!isset($values[$key]) || !is_scalar($values[$key])) {
            return '';
        }
        $value = wp_kses((string)$values[$key], array());
        // Anonymous visitors must not bypass the cache: only administrators may force a fresh computation.
        if ($key === 'cache' && $value === 'no_cache' && !current_user_can(live_weather_station_manage_capability())) {
            return 'cache';
        }
        return $value;
    }

    /**
     * Get the names of the values a live display may send.
     *
     * @param string $display The display.
     * @return array The names.
     * @since 4.0.0
     */
    private function live_parameters($display) {
        $series = array();
        switch ($display) {
            case 'graph':
                $names = $this->graph_allowed_parameter;
                $series = $this->graph_allowed_series;
                break;
            case 'ltgraph':
                $names = $this->ltgraph_allowed_parameter;
                $series = $this->ltgraph_allowed_series;
                break;
            case 'radial':
                $names = $this->radial_allowed_parameter;
                break;
            case 'shortcode':
                $names = array('sc');
                break;
            default:
                $names = array('device_id', 'module_id', 'measure_type');
        }
        for ($i = 1; $i <= 8; $i++) {
            foreach ($series as $name) {
                $names[] = $name . '_' . $i;
            }
        }
        return $names;
    }

    /**
     * Get the attributes of a graph from the values sent by its script.
     *
     * @param string $display The display.
     * @param array $values The values received.
     * @return array The sanitized attributes.
     * @since 4.0.0
     */
    private function live_attributes($display, $values) {
        $attributes = array();
        foreach ($this->live_parameters($display) as $name) {
            // The values of a series without station are ignored.
            if ($display === 'graph' && preg_match('/_([1-8])$/', $name, $number) && !array_key_exists('device_id_' . $number[1], $values)) {
                continue;
            }
            if (array_key_exists($name, $values)) {
                $attributes[$name] = $this->live_value($values, $name);
            }
        }
        return $attributes;
    }

    /**
     * Get the answer to a live display, for the REST API as for admin-ajax.php.
     *
     * @param string $display The display.
     * @param array $values The values received.
     * @return array|string|false|null The measurements (JSON for a graph, HTML for a shortcode), null if the visitor may
     *                                 not see the station, false if the request makes no sense.
     * @since 4.0.0
     */
    private function live_answer($display, $values) {
        if ($display === 'shortcode') {
            $shortcode = trim($this->live_value($values, 'sc'));
            if (strpos($shortcode, '[') === false) {
                $shortcode = '[' . $shortcode . ']';
            }
            if (substr_count($shortcode, '[') !== 1 || !preg_match('/^\[([a-z0-9_-]+)\b([^\]]*)\]/i', $shortcode, $parts) || !in_array($parts[1], $this->allowed_shortcodes, true)) {
                return false;
            }
            $attributes = shortcode_parse_atts($parts[2]);
            if (is_array($attributes) && !live_weather_station_visitor_may_see($attributes)) {
                return null;
            }
            return do_shortcode($shortcode);
        }
        $attributes = $this->live_attributes($display, $values);
        if (!live_weather_station_visitor_may_see($attributes)) {
            return null;
        }
        switch ($display) {
            case 'graph':
                return $this->lws_result_values($this->graph_query($this->graph_prepare($attributes), true));
            case 'ltgraph':
                return $this->lws_result_values($this->graph_query($this->ltgraph_prepare($attributes), true));
            case 'radial':
                return $this->lws_result_values($this->graph_query($this->radial_prepare($attributes), true));
        }
        $attributes = array_merge(array('device_id' => '', 'module_id' => '', 'measure_type' => ''), $attributes);
        switch ($display) {
            case 'lcd':
                return $this->lcd_value($attributes);
            case 'justgage':
                return $this->justgage_value($attributes);
            case 'steelmeter':
                return $this->steelmeter_value($attributes);
        }
        return false;
    }

    /**
     * Register the REST routes of the live displays and of the widgets.
     *
     * They are public and read-only: the rate limit and the visibility of the station are checked by each answer.
     *
     * @since 4.0.0
     */
    public function register_live_routes() {
        // The rate limit counts the requests of a display together, whatever the address it calls.
        $displays = array(
            'graph' => 'lws_graph_data_callback',
            'ltgraph' => 'lws_ltgraph_data_callback',
            'radial' => 'lws_radial_data_callback',
            'lcd' => 'lws_query_lcd_measurements_callback',
            'justgage' => 'lws_query_justgage_measurements_callback',
            'steelmeter' => 'lws_query_steelmeter_measurements_callback',
            'shortcode' => 'lws_shortcode_callback',
        );
        foreach ($displays as $display => $counter) {
            register_rest_route('live-weather-station/v1', '/live/' . $display, array(
                'methods' => \WP_REST_Server::READABLE,
                'permission_callback' => '__return_true',
                'args' => array_fill_keys(array_merge($this->live_parameters($display), array('lws_locale')), array('type' => 'string')),
                'callback' => function ($request) use ($display, $counter) {
                    return $this->live_rest_answer($request, $counter, function () use ($display, $request) {
                        $answer = $this->live_answer($display, $request->get_query_params());
                        if (is_string($answer) && in_array($display, array('graph', 'ltgraph', 'radial'), true)) {
                            $answer = json_decode($answer);
                            return $answer === null ? array() : $answer;
                        }
                        return $answer;
                    }, MINUTE_IN_SECONDS);
                },
            ));
        }
        foreach (live_weather_station_widget_names() as $widget) {
            $class = '\\WeatherStation\\UI\\Widget\\' . ucfirst($widget);
            register_rest_route('live-weather-station/v1', '/live/widget/' . $widget, array(
                'methods' => \WP_REST_Server::READABLE,
                'permission_callback' => '__return_true',
                'args' => array(
                    'wnum' => array('type' => 'integer', 'minimum' => 1, 'required' => true),
                    'lws_locale' => array('type' => 'string'),
                ),
                'callback' => function ($request) use ($class) {
                    return $this->live_rest_answer($request, 'lws_widget_' . ltrim($class, '\\'), static function () use ($class, $request) {
                        return $class::saved_widget_content((int)$request['wnum']);
                    });
                },
            ));
        }
    }

    /**
     * Build the REST answer to a live display.
     *
     * @param \WP_REST_Request $request The request.
     * @param string $counter The counter of the rate limit.
     * @param callable $answer Gives the answer: null if the visitor may not see the station, false if there is none.
     * @param int $max_age Optional. How long a browser or a CDN may keep the answer given to a visitor.
     * @return \WP_REST_Response|\WP_Error The answer.
     * @since 4.0.0
     */
    private function live_rest_answer($request, $counter, $answer, $max_age = 0) {
        $wait = live_weather_station_public_rate_exceeded($counter);
        if ($wait > 0) {
            $response = new \WP_REST_Response(array('error' => 'too_many_requests'), 429);
            $response->header('Retry-After', (string)$wait);
            return $response;
        }
        live_weather_station_use_page_locale($request['lws_locale']);
        $result = $answer();
        if ($result === null || $result === false) {
            return new \WP_Error('live_weather_station_not_found', __('No data to display', 'live-weather-station'), array('status' => 404));
        }
        $response = new \WP_REST_Response($result);
        if ($max_age > 0 && !is_user_logged_in()) {
            $response->header('Cache-Control', 'public, max-age=' . $max_age);
        }
        return $response;
    }

    /**
     * Get the 'values' part of a graph query result as a JSON string, whatever the result is.
     *
     * @param mixed $result The result of graph_query().
     * @return string A JSON string (an empty series if the result is unusable).
     * @since 4.0.0
     */
    private function lws_result_values($result) {
        if (is_array($result) && isset($result['values']) && is_scalar($result['values']) && (string)$result['values'] !== '') {
            return (string)$result['values'];
        }
        return '[]';
    }

    /**
     * Rate limit wrapper (see live_weather_station_public_rate_limit() in functions.php).
     *
     * @param string $action The endpoint identifier.
     * @since 4.0.0
     */
    private function lws_rate_limit($action) {
        live_weather_station_public_rate_limit($action);
    }
}
