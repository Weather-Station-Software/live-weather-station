<?php
/**
 * Utilities functions.
 *
 * @since 3.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the proper admin page url.
 *
 * @param string $page The main page.
 * @param string $action Optional. The specific action on the page.
 * @param string $tab Optional. The tab if the page is tabbed.
 * @param string $service Optional. The service concerned by the page.
 * @param boolean $dashboard Optional. If set to true, redirects to plugin dashboard.
 * @param string|integer $id Optional. The identifier of the object concerned.
 * @param string|integer $xid Optional. The secondary identifier of the object concerned.
 * @return string The full url of the admin page.
 * @since 3.0.0
 */
function live_weather_station_get_admin_page_url($page='lws-dashboard', $action=null, $tab=null, $service=null, $dashboard=false, $id=null, $xid=null) {
    $args = array('page' => $page);
    if (isset($tab)) {
        $args['tab'] = $tab;
    }
    if (isset($action)) {
        $args['action'] = $action;
    }
    if (isset($service)) {
        $args['service'] = $service;
    }
    if (isset($id)) {
        $args['id'] = $id;
    }
    if (isset($xid)) {
        $args['xid'] = $xid;
    }
    $args['dashboard'] = $dashboard;
    $url = add_query_arg($args, admin_url('admin.php'));
    return $url;
}

/**
 * Get the public address of a station feed, working with the permalink setting of the site.
 *
 * With pretty permalinks the address is /get-weather/[station]/[format]/ (or the file form: YoWindow.xml, clientraw.txt, realtime.txt),
 * with plain permalinks it is the query string address /?live_weather_station_station=[station]&live_weather_station_type=[format].
 *
 * @param string $station_id The station id (MAC address).
 * @param string $format The format: stickertags, yowindow, clientraw, realtime, or the file form YoWindow.xml, clientraw.txt, realtime.txt.
 * @return string The full url of the feed.
 * @since 4.0.0
 */
function live_weather_station_get_feed_url($station_id, $format) {
    global $wp_rewrite;
    $station_id = strtolower((string)$station_id);
    $format = (string)$format;
    $files = array('YoWindow.xml' => 'yowindow', 'clientraw.txt' => 'clientraw', 'realtime.txt' => 'realtime');
    $type = strtolower(isset($files[$format]) ? $files[$format] : $format);
    if ((bool)get_option('permalink_structure')) {
        $root = (is_object($wp_rewrite) && $wp_rewrite->using_index_permalinks()) ? 'index.php/' : '';
        $path = array_key_exists($format, $files) ? $format : $type . '/';
        return home_url($root . 'get-weather/' . $station_id . '/' . $path);
    }
    return add_query_arg(array('live_weather_station_station' => $station_id, 'live_weather_station_type' => $type), home_url('/'));
}

/**
 * Get and admin page url based on the current one.
 *
 * @param array $params The params to override.
 * @return string The full url of the admin page.
 * @since 3.4.0
 */
function live_weather_station_re_get_admin_page_url($params) {
    $set = array('page', 'tab', 'action', 'service', 'id');
    $args = array();
    foreach ($set as $arg) {
        if (isset($_POST[$arg]) && is_scalar($_POST[$arg])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only builds a navigation URL (page, tab, action, service, id) from sanitized values, nothing is modified
            $args[$arg] = ($arg == 'id' ? sanitize_text_field(wp_unslash($_POST[$arg])) : sanitize_key(wp_unslash($_POST[$arg]))); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- navigation URL only, values are sanitized and nothing is modified
        }
        if (isset($_GET[$arg]) && is_scalar($_GET[$arg])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only builds a navigation URL (page, tab, action, service, id) from sanitized values, nothing is modified
            $args[$arg] = ($arg == 'id' ? sanitize_text_field(wp_unslash($_GET[$arg])) : sanitize_key(wp_unslash($_GET[$arg]))); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navigation URL only, values are sanitized and nothing is modified
        }
        if (array_key_exists($arg, $params)) {
            $args[$arg] = $params[$arg];
        }
    }
    $url = add_query_arg($args, admin_url('admin.php'));
    return $url;
}

/**
 * Get the proper user locale regarding WP version differences.
 *
 * @param int|WP_User $user_id User's ID or a WP_User object. Defaults to current user.
 * @return string The locale of the user.
 * @since 3.0.8
 */
function live_weather_station_get_display_locale($user_id = 0) {
    global $current_user;
    if (!empty($current_user) && $user_id === 0) {
        if ($current_user instanceof WP_User) {
            $user_id = $current_user->ID;
        }
        if (is_object($current_user) && isset($current_user->ID)) {
            $user_id = $current_user->ID;
        }
    }
    // The live displays ask for the language of their page: see live_weather_station_use_page_locale().
    if (live_weather_station_is_locale_switched()) {
        return get_locale();
    }
    if (function_exists('get_user_locale') && (is_admin() || is_blog_admin())) {
        return get_user_locale($user_id);
    }
    else {
        return get_locale();
    }
}

/**
 * Is the language of the request switched?
 *
 * The update of the plugin runs while WordPress loads its plugins: is_locale_switched() is a fatal error at this
 * moment, because WordPress creates its locale switcher later.
 *
 * @return boolean True if the language is switched, false otherwise.
 * @since 4.0.0
 */
function live_weather_station_is_locale_switched() {
    return isset($GLOBALS['wp_locale_switcher']) && is_locale_switched();
}

/**
 * Answer a live display in the language of the page it is on.
 *
 * Neither admin-ajax.php (language of the profile of a logged-in user, #228) nor the REST API (default language of a
 * multilingual site) knows it: the page sends it.
 *
 * @param string $locale The locale of the page.
 * @since 4.0.0
 */
function live_weather_station_use_page_locale($locale) {
    if (!is_string($locale) || !preg_match('/^[A-Za-z0-9_-]{2,20}$/', $locale)) {
        return;
    }
    // Refuses a language which is not installed.
    if (switch_to_locale($locale)) {
        (new \WeatherStation\System\Plugin\I18n())->load_shipped_translation();
    }
}

/**
 * Make a string's first character lowercase the Weather Station's way.
 * @param string $str The input string.
 * @return string the resulting string.
 * @since 3.7.5
 */
function live_weather_station_lcfirst($str) {
    if (strpos(strtolower(live_weather_station_get_display_locale()), 'de') === 0) {
        return ucfirst($str);
    }
    else {
        return lcfirst($str);
    }
}

/**
 * Cast recursively an object in array of arrays.
 *
 * @param object|array $obj The object to cast.
 * @return array The converted array.
 * @since 3.4.0
 */
function live_weather_station_object_to_array($obj) {
    $arr = array();
    $_arr = is_object($obj) ? get_object_vars($obj) : $obj;
    foreach ($_arr as $key => $val) {
        $val = (is_array($val) || is_object($val)) ? live_weather_station_object_to_array($val) : $val;
        $arr[$key] = $val;
    }
    return $arr;
}

/**
 * Compare the key 1 of two arrays.
 *
 * @return boolean Result of the comparison.
 * @since 3.4.0
 */
function live_weather_station_array_compare_1($a, $b){
    $a = (array)$a;
    $b = (array)$b;
    return strcasecmp($a[1], $b[1]);
}

/**
 * Multi dimensional version of array_unique.
 *
 * @param array $array The array to make unique.
 * @param string|integer $key The key on which comparing.
 * @return array The uniquified array.
 * @since 3.4.0
 */
function live_weather_station_array_super_unique($array, $key){
    $temp_array = array();
    foreach ($array as &$v) {
        if (!isset($temp_array[$v[$key]]))
            $temp_array[$v[$key]] =& $v;
    }
    $array = array_values($temp_array);
    return $array;
}

/**
 * Capability required to manage the plugin, filterable by the site.
 * The former filter name (lws_manage_options_capability) is still honoured so existing customizations keep working.
 *
 * @since 4.0.0
 * @return string The capability.
 */
function live_weather_station_manage_capability() {
    $capability = apply_filters('lws_manage_options_capability', 'manage_options'); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- legacy filter name of release 3.8.13 kept so existing customizations keep working, the prefixed filter is applied right after
    return apply_filters('live_weather_station_manage_options_capability', $capability);
}

/**
 * Registers (but don't enqueues) a style asset of the plugin, always served from the plugin directory.
 *
 * @since 3.5.0
 */
function live_weather_station_register_style($handle, $source, $file, $deps = array()) {
    wp_register_style($handle, $source . $file, $deps, LIVE_WEATHER_STATION_VERSION);
}

/**
 * The @font-face of the LCD displays, for the font chosen in Settings > Display (DSEG, SIL Open Font License 1.1).
 *
 * @since 4.0.0
 */
function live_weather_station_lcd_font_face() {
    $fonts = array('DSEG7Classic-Regular', 'DSEG7Classic-Bold', 'DSEG7ClassicMini-Regular', 'DSEG7Modern-Regular');
    $index = (int)get_option('live_weather_station_lcd_font', 0);
    $file = (isset($fonts[$index]) ? $fonts[$index] : $fonts[0]);
    $base = LIVE_WEATHER_STATION_PUBLIC_URL . 'font/' . $file;
    return "@font-face{font-family:'lws-lcd';font-weight:normal;font-style:normal;font-display:swap;src:url('" . esc_url($base . '.woff2') . "') format('woff2'),url('" . esc_url($base . '.woff') . "') format('woff')}";
}

/**
 * Registers (but don't enqueues) a script asset of the plugin, always served from the plugin directory.
 *
 * @param boolean $defer Optional. Load the script without blocking the page.
 * @since 3.5.0
 */
function live_weather_station_register_script($handle, $source, $file, $deps = array(), $defer = false) {
    $args = (bool)get_option('live_weather_station_footer_scripts', false);
    if ($defer) {
        // Before WordPress 6.3 this argument is a boolean: an array counts as true and the script goes to the footer.
        $args = array('strategy' => 'defer', 'in_footer' => $args);
    }
    wp_register_script($handle, $source . $file, $deps, LIVE_WEATHER_STATION_VERSION, $args);
}


/**
 * Enqueues the right scripts and/or stylesheets regarding the way Font Awesome is loaded.
 *
 * The modes 0 and 3 (Font Awesome 4) were removed in 4.0.0: a site which still has one of them gets the default mode.
 *
 * @param boolean $all Optional. Load the brands too (JS+SVG only).
 * @since 3.5.3
 */
function live_weather_station_font_awesome($all=false) {
    $mode = is_admin() ? 1 : (int)get_option('live_weather_station_fa_mode');
    switch ($mode) {
        case 2:                                             // Font Awesome 7 outputted by Weather Station as JS+SVG
            if ($all) {
                wp_enqueue_script('lws-fa-all');
            }
            else {
                wp_enqueue_script('lws-fa-regular');
                wp_enqueue_script('lws-fa-solid');
            }
            break;
        case 4:                                             // Font Awesome 5 or later outputted by theme or other plugin as CSS
        case 5:                                             // Font Awesome 5 or later outputted by theme or other plugin as JS+SVG
        case 6:                                             // Font Awesome official plugin
            wp_dequeue_style('lws-font-awesome-7');
            wp_dequeue_script('lws-fa-all');
            wp_dequeue_script('lws-fa-brands');
            wp_dequeue_script('lws-fa-regular');
            wp_dequeue_script('lws-fa-solid');
            break;
        default:                                            // Font Awesome 7 outputted by Weather Station as CSS
            wp_enqueue_style('lws-font-awesome-7');
    }
    if (!defined('LIVE_WEATHER_STATION_FAR')) {
        define('LIVE_WEATHER_STATION_FAR', 'far');
    }
    if (!defined('LIVE_WEATHER_STATION_FAB')) {
        define('LIVE_WEATHER_STATION_FAB', 'fab');
    }
    if (!defined('LIVE_WEATHER_STATION_FAS')) {
        define('LIVE_WEATHER_STATION_FAS', 'fas');
    }
    if (!defined('LIVE_WEATHER_STATION_FA_SVG')) {
        define('LIVE_WEATHER_STATION_FA_SVG', in_array($mode, array(2, 5, 6), true));
    }
}

/**
 * Check whether Weather Station is active.
 *
 * Only plugins installed in the plugins/ folder can be active.
 *
 * Plugins in the mu-plugins/ folder can't be "activated," so this function will
 * return false for those plugins.
 *
 * @since 3.5.3
 *
 * @return bool True, if Weather Station is in the active plugins list. False, otherwise.
 */

function live_weather_station_is_active() {
    return in_array( 'live-weather-station/live-weather-station.php', (array) get_option( 'active_plugins', array() ), true ) || live_weather_station_is_active_for_network();
}

/**
 * Check whether Weather Station is active.
 *
 * Only plugins installed in the plugins/ folder can be active.
 *
 * Plugins in the mu-plugins/ folder can't be "activated," so this function will
 * return false for those plugins.
 *
 * @since 3.5.3
 *
 * @return bool True, if Weather Station is in the active plugins list. False, otherwise.
 */
function live_weather_station_is_active_for_network() {
    if ( !is_multisite() )
        return false;

    $plugins = get_site_option( 'active_sitewide_plugins');
    if ( isset($plugins['live-weather-station/live-weather-station.php']) )
        return true;

    return false;
}

/**
 * Returns an appropriately localized display name for region of the input locale
 *
 * @since 3.5.4
 *
 * @param string $locale The locale to return a display region for.
 * @param string $in_locale Optional. Format locale.
 * @return string Display name of the region for the $locale in the format appropriate for $in_locale.
 */
function live_weather_station_get_region_name($locale, $in_locale = null) {
    $result = $locale;
    if (LIVE_WEATHER_STATION_I18N_LOADED) {
        $result = \Locale::getDisplayRegion($locale, $in_locale);
    }
    return $result;
}

/**
 * Try to send an alert email.
 *
 * @since 3.7.0
 */
function live_weather_station_send_alert_message() {
    if (defined('LIVE_WEATHER_STATION_WUG_ALERT_TO') && defined('LIVE_WEATHER_STATION_WUG_ALERT_SUBJECT') && defined('LIVE_WEATHER_STATION_WUG_ALERT_MESSAGE')) {
        if (function_exists('wp_mail')) {
            wp_mail(LIVE_WEATHER_STATION_WUG_ALERT_TO, LIVE_WEATHER_STATION_WUG_ALERT_SUBJECT, LIVE_WEATHER_STATION_WUG_ALERT_MESSAGE);
        }
    }
}

/**
 * Sanitize a free-text value coming from a remote source (vendor API, feed) before storing or displaying it.
 *
 * @param mixed $value The raw value.
 * @param int $max_length Optional. The max length in characters.
 * @return string The sanitized value.
 * @since 4.0.0
 */
function live_weather_station_clean_text($value, $max_length=100) {
    if (!is_scalar($value)) {
        return '';
    }
    return mb_substr(sanitize_text_field((string)$value), 0, $max_length);
}

/**
 * Sanitize a numeric value coming from a remote source (vendor API, feed) before storing it.
 *
 * @param mixed $value The raw value.
 * @param int|float|null $default Optional. The value returned if the raw value is not numeric (null and '' are returned unchanged).
 * @return int|float|string|null The numeric value.
 * @since 4.0.0
 */
function live_weather_station_clean_number($value, $default=null) {
    if ($value === null || $value === '') {
        return $value;
    }
    if (!is_numeric($value)) {
        return $default;
    }
    $number = $value + 0;
    return is_finite((float)$number) ? $number : $default;
}

/**
 * Sanitize an URL coming from a remote source (vendor API, feed) before storing it.
 *
 * @param mixed $value The raw value.
 * @return string The sanitized URL, empty string if not acceptable.
 * @since 4.0.0
 */
function live_weather_station_clean_url($value) {
    if (!is_scalar($value)) {
        return '';
    }
    return esc_url_raw((string)$value, array('http', 'https'));
}

/**
 * The JS helper that runs an inline init once the libraries it uses are available.
 *
 * Optimizers and page builders (Elementor, minifiers, "delay JS" options...) may defer or move jQuery, d3, nvd3 and
 * the other scripts after the inline init blocks. window.lwsReady(fn) is a drop-in replacement for
 * jQuery(document).ready(fn): it waits (bounded) for jQuery and for the libraries referenced in fn, then calls
 * jQuery(fn). When the wait times out, fn is run anyway, as before. The definition is idempotent, so it can be
 * printed in each block (blocks may be cached or reordered independently of each other).
 *
 * The code holds no "&&": WordPress encodes it as "&#038;&" when the script is printed through the_content (shortcodes).
 *
 * @return string The JS code, to print inside a script tag.
 * @since 4.0.0
 */
function live_weather_station_ready_helper() {
    return 'window.lwsReady||(window.lwsReady=function(f){var s=String(f),g=["jQuery"],k=["nv","d3","steelseries","JustGage","CalHeatMap","Spinner","ClipboardJS","RadarChart","Windrose","LCDPanel","colorbrewer","L"],i,t=0,e=Date.now();'
        . 'for(i=0;k.length>i;i++){if(new RegExp("(^|[^\\\\w$.])"+k[i]+"[.(]").test(s)){g.push(k[i]);}}'
        . 'if(/nv\\.models\\.bilineChart/.test(s)){g.push("nv.models.bilineChart");}'
        . 'function ok(){var i,j,o,p;for(i=0;g.length>i;i++){o=window;p=g[i].split(".");for(j=0;p.length>j;j++){if(!o){break;}o=o[p[j]];}if(!o){return false;}}return true;}'
        . 'function go(){if(ok()){jQuery(f);}else if(600000>Date.now()-e){setTimeout(go,10000>Date.now()-e?50:500);}else if(window.jQuery){jQuery(f);}}'
        . 'go();});';
}

/**
 * Get the names of the widgets, as used in their class, their AJAX action and their REST route.
 *
 * @return array The names.
 * @since 4.0.0
 */
function live_weather_station_widget_names() {
    return array('ephemeris', 'fire', 'indoor', 'outdoor', 'psychrometry', 'solar', 'thunderstorm');
}

/**
 * The JS helper that asks the server for the values of a live display.
 *
 * window.lwsQuery(route, action, params, html, done, fail) calls the REST API. When it does not answer (a security plugin
 * closes it to visitors, or the administrator looks at a station which is not public), the display uses admin-ajax.php
 * until the page is left. Too many requests (429) is an answer: no second try. As in the helper above, the code
 * has no ampersand and no "lower than" sign, which the content filters of a theme could change.
 *
 * @return string The JS helper, ready to print in a script tag.
 * @since 4.0.0
 */
function live_weather_station_query_helper() {
    $rest = wp_make_link_relative(rest_url('live-weather-station/v1/live/'));
    return 'window.lwsQuery||(window.lwsQuery=function(r,a,p,h,ok,ko){'
        . 'var R=' . \WeatherStation\System\Output\Guard::js($rest) . ',A=' . \WeatherStation\System\Output\Guard::js(LIVE_WEATHER_STATION_AJAX_URL) . ',L=' . \WeatherStation\System\Output\Guard::js(live_weather_station_get_display_locale()) . ';'
        . 'function q(o){var k,s=["lws_locale="+encodeURIComponent(L)];for(k in o){s.push(encodeURIComponent(k)+"="+encodeURIComponent(o[k]));}return s.join("\x26");}'
        . 'function no(){if(ko){ko();}}'
        . 'function x(m,u,b,f){var t=new XMLHttpRequest();t.open(m,u,true);if(b){t.setRequestHeader("Content-type","application/x-www-form-urlencoded");}'
        . 't.onload=function(){f(t.status,t.responseText);};t.onerror=function(){f(0,"");};t.send(b);}'
        . 'function old(){x("POST",A,"action="+a+"\x26"+q(p),function(s,t){var v=t;if(s!==200){no();return;}if(!h){try{v=JSON.parse(t);}catch(e){no();return;}}ok(v);});}'
        . 'if(window.lwsNoRest){old();return;}'
        . 'x("GET",R+r+(R.indexOf("?")===-1?"?":"\x26")+q(p),null,function(s,t){var v;if(s===200){try{v=JSON.parse(t);}catch(e){s=0;}}'
        . 'if(s===200){ok(v);}else if(s===429){no();}else{window.lwsNoRest=true;old();}});});';
}

/**
 * Give the CSS of an element to WordPress instead of printing a <style> block next to it (#74).
 * While a page is being built, the CSS joins the style queue: a block theme prints it in the <head>, a classic theme
 * at the end of the page with the other late styles. Elsewhere (REST, AJAX, a page already printed, the command line)
 * nothing would print the queue, so the <style> block is returned as before.
 *
 * @param string $css The CSS, already validated by the caller.
 * @return string The <style> block to print, or an empty string when WordPress prints the CSS itself.
 * @since 4.0.0
 */
function live_weather_station_inline_style($css) {
    $css = str_ireplace('</style', '', (string)$css);
    if (trim($css) === '') {
        return '';
    }
    $rest = (defined('REST_REQUEST') && REST_REQUEST) || wp_doing_ajax() || (defined('WP_CLI') && WP_CLI) || wp_is_json_request();
    $building = is_admin() ? did_action('admin_enqueue_scripts') : did_action('template_redirect');
    $printed = did_action('wp_print_footer_scripts') || did_action('admin_print_footer_scripts');
    if ($rest || !$building || $printed) {
        return '<style type="text/css">' . $css . '</style>';
    }
    // One handle for each element: a handle already printed in the <head> would not print a CSS added afterwards.
    $handle = wp_unique_id('live-weather-station-inline-');
    wp_register_style($handle, false, array(), LIVE_WEATHER_STATION_VERSION);
    wp_add_inline_style($handle, $css);
    wp_enqueue_style($handle);
    return '';
}

/**
 * Get what WordPress prints before and after an inline script, for the scripts which are built in several steps.
 *
 * The attributes added to the tag by a security plugin (the nonce of a content security policy) are kept.
 *
 * @return array The beginning and the end of the script tag.
 * @since 4.0.0
 */
function live_weather_station_inline_script_parts() {
    $marker = '/*lws*/';
    $parts = explode($marker, wp_get_inline_script_tag($marker), 2);
    return (count($parts) === 2 ? $parts : array('<script>', '</script>'));
}

/**
 * Give the script tags of a cached HTML the attributes of the current request.
 *
 * @param mixed $html The value read in the cache.
 * @return mixed The value, ready to print.
 * @since 4.0.0
 */
function live_weather_station_refresh_script_tags($html) {
    // Without a filter the attributes are always the same: nothing to refresh.
    if (!is_string($html) || !has_filter('wp_inline_script_attributes')) {
        return $html;
    }
    $parts = live_weather_station_inline_script_parts();
    $tag = substr($parts[0], 0, strpos($parts[0], '>') + 1);
    return preg_replace_callback('/<script\b(?![^>]*\ssrc=)[^>]*>/i', static function () use ($tag) {
        return $tag;
    }, $html);
}

/**
 * Print the beginning of the script tag.
 *
 * @param string $jsInitId Optional. The uid of the init function.
 * @return string The output ready to print.
 * @since 3.7.0
 */
function live_weather_station_print_begin_script($jsInitId='') {
    $jsInitId = preg_replace('/[^A-Za-z0-9_]/', '', (string)$jsInitId);
    $result = live_weather_station_inline_script_parts()[0];
    $result .= live_weather_station_ready_helper();
    if ((bool)get_option('live_weather_station_wait_for_dom', 1) && !is_admin()) {
        if ($jsInitId == '') {
            $result .= 'document.addEventListener("DOMContentLoaded", function(event) {';
        }
        else {
            $result .= 'if (document.readyState !== "loading") {lwsInitDeferred' . $jsInitId . '();} else {document.addEventListener("DOMContentLoaded", function () {lwsInitDeferred' . $jsInitId . '();});}';
            $result .= 'function lwsInitDeferred' . $jsInitId . '() {';
        }
    }
    return $result;
}

/**
 * Print the end of the script tag.
 *
 * @param string $jsInitId Optional. The uid of the init function.
 * @return string The output ready to print.
 * @since 3.7.0
 */
function live_weather_station_print_end_script($jsInitId='') {
    $jsInitId = preg_replace('/[^A-Za-z0-9_]/', '', (string)$jsInitId);
    $result = '';
    if ((bool)get_option('live_weather_station_wait_for_dom', 1) && !is_admin()) {
        if ($jsInitId == '') {
            $result .= '});';
        }
        else {
            $result .= '}';
        }
    }
    $result .= live_weather_station_inline_script_parts()[1];
    return $result;
}

/**
 * @param string $s The size element.
 * @param array $u Optional. The accepted units
 * @return string The sanitized size.
 * @since 3.7.0
 */
function live_weather_station_sanitize_width_height_field($s, $u=array('px')) {
    $s = trim(strtolower(sanitize_text_field($s)));
    switch ($s) {
        case 'auto':
        case 'initial':
        case 'inherit':
            $result = $s;
            break;
        default:
            $i = (int)$s;
            if ($i > 0 && $i < 2000) {
                $t = trim(strtolower(substr($s, strpos($s, (string)$i) + strlen((string)$i))));
                if (!in_array($t, $u)) {
                    $t = 'px';
                }
                $result = $i . $t;
            }
            else {
                $result = '100px';
            }
            break;
    }
    return $result;
}

/**
 * @param string $w The width.
 * @return string The sanitized width.
 * @since 3.7.0
 */
function live_weather_station_sanitize_width_field($w) {
    return live_weather_station_sanitize_width_height_field($w, array('cm', 'mm', 'in', 'px', 'pt', 'pc', 'em', 'ex', 'ch', 'rem', 'vw', 'vh', 'vmin', 'vmax', '%'));
}

/**
 * Sanitize width.
 *
 * @param string $h The width.
 * @return string The sanitized width.
 * @since 3.7.0
 */
function live_weather_station_sanitize_height_field($h) {
    return live_weather_station_sanitize_width_height_field($h, array('cm', 'mm', 'in', 'px', 'pt', 'pc', 'em', 'ex', 'ch', 'rem', 'vw', 'vh', 'vmin', 'vmax'));
}


/**
 * Simulate iconv function but without iconv support.
 *
 * @param string $string The string to convert.
 * @return string The converted string.
 * @since 3.7.5
 */
function live_weather_station_iconv($string) {
    $string = remove_accents($string);
    $string = str_replace('₂', '2', $string);
    $string = str_replace('₃', '3', $string);
    return $string;
}

/**
 * Compute a sunrise or sunset timestamp without the date_sunrise() / date_sunset() functions (deprecated in PHP 8.1).
 *
 * This is a port of the algorithm used by PHP (timelib, astro.c: Paul Schlyter's "sunriset", upper limb
 * correction, altitude = 90 - zenith, result truncated to the second). It returns exactly the same
 * timestamp as date_sunrise/date_sunset(..., SUNFUNCS_RET_TIMESTAMP, ...) and false when the sun never
 * rises or never sets on that day (polar day or night). The day is the one of $time in the default timezone.
 *
 * @param int $time The timestamp of any moment of the day.
 * @param float $lat Latitude in degrees (north positive).
 * @param float $lon Longitude in degrees (east positive).
 * @param float $zenith Zenith in degrees (for ex. 90 + 50/60 for sunrise/sunset, 96 civil, 102 nautical, 108 astronomical).
 * @param boolean $sunset Optional. True to get the sunset, false (default) to get the sunrise.
 * @return int|boolean The timestamp, or false.
 * @since 4.0.0
 */
function live_weather_station_sun_timestamp($time, $lat, $lon, $zenith, $sunset = false) {
    $lat = (float)$lat;
    $lon = (float)$lon;
    $altit = 90 - (float)$zenith;
    if (is_nan($lat) || is_infinite($lat) || is_nan($lon) || is_infinite($lon)) {
        return false;
    }
    $rad = M_PI / 180.0;
    $deg = 180.0 / M_PI;
    $rev = function ($x) {
        return $x - 360.0 * floor($x * (1.0 / 360.0));
    };
    $rev180 = function ($x) {
        return $x - 360.0 * floor($x * (1.0 / 360.0) + 0.5);
    };
    // 00:00 UTC of the current (local, default timezone) day.
    $utc = gmmktime(0, 0, 0, (int)gmdate('n', (int)$time), (int)gmdate('j', (int)$time), (int)gmdate('Y', (int)$time));
    // Days since 2000 Jan 0.0 at 12h local mean solar time.
    $d = ($utc / 86400.0 + 2440587.5) - 2451545 + 2 - $lon / 360.0;
    // Sun position.
    $m = $rev(356.0470 + 0.9856002585 * $d);
    $w = 282.9404 + 4.70935E-5 * $d;
    $e = 0.016709 - 1.151E-9 * $d;
    $ea = $m + $e * $deg * sin($m * $rad) * (1.0 + $e * cos($m * $rad));
    $x = cos($ea * $rad) - $e;
    $y = sqrt(1.0 - $e * $e) * sin($ea * $rad);
    $r = sqrt($x * $x + $y * $y);
    $v = $deg * atan2($y, $x);
    $slon = $v + $w;
    if ($slon >= 360.0) {
        $slon -= 360.0;
    }
    $x = $r * cos($slon * $rad);
    $y = $r * sin($slon * $rad);
    $obl = 23.4393 - 3.563E-7 * $d;
    $z = $y * sin($obl * $rad);
    $y = $y * cos($obl * $rad);
    $ra = $deg * atan2($y, $x);
    $dec = $deg * atan2($z, sqrt($x * $x + $y * $y));
    // Local sidereal time, and time when the sun is at south (hours UT).
    $sid = $rev($rev((180.0 + 356.0470 + 282.9404) + (0.9856002585 + 4.70935E-5) * $d) + 180.0 + $lon);
    $tsouth = 12.0 - $rev180($sid - $ra) / 15.0;
    // Upper limb correction.
    $altit -= 0.2666 / $r;
    $den = cos($lat * $rad) * cos($dec * $rad);
    if ($den == 0) {
        return false;
    }
    $cost = (sin($altit * $rad) - sin($lat * $rad) * sin($dec * $rad)) / $den;
    if ($cost >= 1.0 || $cost <= -1.0) {
        return false; // Polar night or polar day.
    }
    $t = $deg * acos($cost) / 15.0;
    return (int)((($sunset ? $tsouth + $t : $tsouth - $t) * 3600) + $utc);
}


/**
 * Set/update the value of a cache item.
 *
 * @param string $name  Cache name. Expected to not be SQL-escaped. Must be 172 characters or fewer in length.
 * @param mixed $value Cache value. Must be serializable if non-scalar. Expected to not be SQL-escaped.
 * @param int $expiration Optional. Time until expiration in seconds. Default 0 (no expiration).
 * @return bool False if value was not set and true if value was set.
 * @since 3.8.0
 */
function live_weather_station_meta_cache($name, $value, $expiration=0) {
    return set_transient($name, $value, $expiration);
}

/**
 * Read the value of a cache item.
 *
 * @param string $name  Cache name. Expected to not be SQL-escaped. Must be 172 characters or fewer in length.
 * @param int $expiration Optional. Unused (kept for the existing callers).
 * @return bool|mixed False if value was not set and value if it was set.
 * @since 3.8.0
 */
function live_weather_station_meta_uncache($name, $expiration=0) {
    return get_transient($name);
}

/**
 * Remove a cache item.
 *
 * @param string $name  Cache name. Expected to not be SQL-escaped. Must be 172 characters or fewer in length.
 * @return bool True if it was removed, false otherwise.
 * @since 3.8.0
 */
function live_weather_station_meta_rmcache($name) {
    return delete_transient($name);
}

/**
 * Take an exclusive lock, stored as an option which holds its expiry timestamp.
 *
 * add_option() fails if the row exists, so two concurrent requests cannot both get the lock. An expired lock is taken
 * over: it is deleted only if it still holds the expired value that was read (a concurrent request may already have
 * replaced it), then added again, so that only one concurrent request wins.
 *
 * @param string $lock The name of the lock option.
 * @param integer $ttl The duration of the lock, in seconds.
 * @return boolean True if the caller holds the lock.
 * @since 4.0.0
 */
function live_weather_station_acquire_lock($lock, $ttl) {
    if (add_option($lock, time() + $ttl, '', 'no')) {
        return true;
    }
    $expiry = (int)get_option($lock);
    if ($expiry > time()) {
        return false;
    }
    global $wpdb;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- compare-and-delete of this plugin's own lock row: it must hit the database, not a cache.
    if (!$wpdb->delete($wpdb->options, array('option_name' => $lock, 'option_value' => (string)$expiry))) {
        return false;
    }
    wp_cache_delete($lock, 'options');
    wp_cache_delete('notoptions', 'options');
    // The row is gone: add it again. A concurrent request may add it first, in which case the lock is theirs; a failure
    // which is not that (database busy, stale cache) is retried once.
    if (add_option($lock, time() + $ttl, '', 'no')) {
        return true;
    }
    wp_cache_delete($lock, 'options');
    wp_cache_delete('alloptions', 'options');
    return (bool)add_option($lock, time() + $ttl, '', 'no');
}

/**
 * Push back the expiry of a lock held by the caller, so that a long job does not lose it.
 *
 * @param string $lock The name of the lock option.
 * @param integer $ttl The new duration of the lock, in seconds.
 * @since 4.0.0
 */
function live_weather_station_renew_lock($lock, $ttl) {
    update_option($lock, time() + $ttl, 'no');
}

/**
 * Is the station readable by the visitors of the site?
 *
 * A station is public when its box "Public" is ticked (Publishing tab of the station). An unknown station is not public:
 * data can be left over from a station that an import removed (an unknown and a private station give the same, empty, result).
 *
 * @param string $station_id The id of the station (the device_id of its measurements).
 * @return bool True if the visitors may read it.
 * @since 4.0.0
 */
function live_weather_station_station_is_public($station_id) {
    static $cache = array();
    if (!is_string($station_id) || $station_id === '') {
        return true;
    }
    if (!isset($cache[$station_id])) {
        global $wpdb;
        $table = $wpdb->prefix . 'live_weather_station_stations';
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table, the name comes from the plugin itself; cached for the request just above.
        $value = $wpdb->get_var($wpdb->prepare("SELECT public_access FROM " . $table . " WHERE station_id=%s LIMIT 1", $station_id));
        // A station without a row is not public: its data may be left over from a station removed by an import.
        $cache[$station_id] = ($value !== null) && ((int)$value === 1);
    }
    return $cache[$station_id];
}

/**
 * May the current user see the stations and the modules which a shortcode, a widget or an AJAX request refers to?
 *
 * An administrator (who can manage the plugin), WP-Cron and WP-CLI see everything: the previews and the background jobs keep
 * working. A visitor sees nothing of a station which is not public, nor of a module which is marked as hidden.
 *
 * @param mixed $attributes The attributes of the request: device_id, device_id_1 to device_id_8, module_id, module_id_1 to module_id_8.
 * @return bool True if everything it refers to may be shown.
 * @since 4.0.0
 */
function live_weather_station_visitor_may_see($attributes) {
    if (!is_array($attributes)) {
        return true;
    }
    if (live_weather_station_sees_everything()) {
        if ((function_exists('wp_doing_cron') && wp_doing_cron()) || (defined('WP_CLI') && WP_CLI)) {
            return true;
        }
        // The administrator sees a station or a module that the visitors may not see: the page must not be cached and
        // then served to them by a page cache.
        if (!live_weather_station_attributes_are_public($attributes)) {
            live_weather_station_do_not_cache();
        }
        return true;
    }
    return live_weather_station_attributes_are_public($attributes);
}

/**
 * Does the current request see everything, the stations which are not public and the hidden modules included?
 *
 * @return bool True for an administrator (who can manage the plugin), WP-Cron and WP-CLI.
 * @since 4.0.0
 */
function live_weather_station_sees_everything() {
    if ((function_exists('wp_doing_cron') && wp_doing_cron()) || (defined('WP_CLI') && WP_CLI)) {
        return true;
    }
    return current_user_can(live_weather_station_manage_capability());
}

/**
 * Removes the rows of the modules that the current request may not see.
 *
 * A station-wide request (aggregated, outdoor, radial...) names no module: the visibility check of its attributes cannot see
 * the hidden modules, so their rows are removed here, before they are formatted.
 *
 * @param array $rows The rows, each one with a module_id key.
 * @return array The rows that may be shown.
 * @since 4.0.0
 */
function live_weather_station_filter_hidden_modules($rows) {
    if (!is_array($rows) || live_weather_station_sees_everything()) {
        return $rows;
    }
    $result = array();
    foreach ($rows as $key => $row) {
        if (is_array($row) && array_key_exists('module_id', $row) && is_scalar($row['module_id'])) {
            if (!live_weather_station_attributes_are_public(array('module_id' => (string)$row['module_id']))) {
                continue;
            }
        }
        $result[$key] = $row;
    }
    return $result;
}

/**
 * Asks the page caches not to keep the page being built.
 *
 * @since 4.0.0
 */
function live_weather_station_do_not_cache() {
    if (!defined('DONOTCACHEPAGE')) {
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- constant shared by the cache plugins.
        define('DONOTCACHEPAGE', true);
    }
    if (!headers_sent()) {
        nocache_headers();
    }
}

/**
 * Are all the stations and modules a request refers to visible to the visitors?
 *
 * @param array $attributes The attributes of the request (see live_weather_station_visitor_may_see()).
 * @return bool True if everything it refers to is public.
 * @since 4.0.0
 */
function live_weather_station_attributes_are_public($attributes) {
    $devices = array();
    $modules = array();
    foreach ($attributes as $key => $value) {
        if (!is_string($key) || !is_scalar($value)) {
            continue;
        }
        if (preg_match('/^device_id(_[1-8])?$/', $key)) {
            $devices[] = (string)$value;
        }
        elseif (preg_match('/^module_id(_[1-8])?$/', $key)) {
            $modules[] = (string)$value;
        }
    }
    foreach ($devices as $device) {
        if (!live_weather_station_station_is_public($device)) {
            return false;
        }
    }
    // Per-request cache of the module lookups: a page with several controls asks about the same modules again and again.
    static $module_rows = array();
    foreach ($modules as $module) {
        if ($module === '' || $module === 'aggregated') {
            continue;
        }
        if (!array_key_exists($module, $module_rows)) {
            global $wpdb;
            $table = $wpdb->prefix . 'live_weather_station_module_detail';
            // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table, the name comes from the plugin itself.
            $module_rows[$module] = $wpdb->get_row($wpdb->prepare("SELECT device_id, hidden FROM " . $table . " WHERE module_id=%s LIMIT 1", $module), ARRAY_A);
            // A module not yet listed in the details (they are synchronized once a day) still belongs to a station.
            if (!is_array($module_rows[$module])) {
                $measurements = $wpdb->prefix . 'live_weather_station_measurements';
                // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin table, the name comes from the plugin itself.
                $device = $wpdb->get_var($wpdb->prepare("SELECT device_id FROM " . $measurements . " WHERE module_id=%s LIMIT 1", $module));
                if (is_string($device) && $device !== '') {
                    $module_rows[$module] = array('device_id' => $device, 'hidden' => 0);
                }
            }
        }
        $row = $module_rows[$module];
        if (is_array($row) && ((int)$row['hidden'] === 1 || !live_weather_station_station_is_public((string)$row['device_id']))) {
            return false;
        }
    }
    return true;
}

/**
 * Count a request of a public endpoint, and tell if its author sends too many of them.
 *
 * @param string $action The endpoint identifier.
 * @return int The number of seconds to wait, 0 if the request may be answered.
 * @since 4.0.0
 */
function live_weather_station_public_rate_exceeded($action) {
    if (current_user_can(live_weather_station_manage_capability()) || current_user_can('edit_posts')) {
        return 0;
    }
    // The limits are set in the system options (0 means no limit): the live controls and charts, and the /get-weather/ feeds.
    $limit = ($action === 'feed') ? (int)get_option('live_weather_station_rate_limit_feed', 60) : (int)get_option('live_weather_station_rate_limit_public', 120);
    $limit = (int)apply_filters('live_weather_station_public_rate_limit', $limit, $action);
    if ($limit <= 0) {
        return 0;
    }
    $window = max(1, (int)apply_filters('live_weather_station_public_rate_window', 60, $action));
    $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
    $ip = (string)apply_filters('live_weather_station_public_rate_limit_ip', $ip, $action);
    // IPv6: one counter per /64, since a single subscriber controls a whole /64 and can change address at will.
    // An IPv4-mapped address (::ffff:a.b.c.d, seen on dual-stack sockets) is counted as the IPv4 address it carries.
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        $packed = inet_pton($ip);
        if (is_string($packed) && strlen($packed) === 16) {
            if (strncmp($packed, "\0\0\0\0\0\0\0\0\0\0\xff\xff", 12) === 0) {
                $ip = (string)inet_ntop(substr($packed, 12));
            }
            else {
                $ip = bin2hex(substr($packed, 0, 8));
            }
        }
    }
    $key = 'lws_rl_' . md5($ip . '|' . $action . '|' . (int)floor(time() / $window));
    if (function_exists('wp_using_ext_object_cache') && wp_using_ext_object_cache()) {
        wp_cache_add($key, 0, 'lws_rl', $window * 2);
        $count = wp_cache_incr($key, 1, 'lws_rl');
        $count = ($count === false) ? 1 : (int)$count;
    }
    else {
        // Transient fallback: probabilistic coarse counter. One read per hit, and a write (of count + $step) on
        // average every $step hits, so the options table is not written on every request. Precision ~ +/- $step.
        $step = max(1, (int)floor($limit / 10));
        $count = (int)get_transient($key);
        // Each new client creates rows in the options table: their number is capped per hour, so that a pool of addresses
        // cannot make the table grow. Past the cap, a new client uses one of 256 shared counters per endpoint until the next hour.
        if ($count === 0 && !live_weather_station_rate_limit_new_counter_allowed()) {
            return live_weather_station_shared_rate_count($ip, $action, $window, $step) > $limit ? $window : 0;
        }
        if ($count === 0 || wp_rand(1, $step) === 1) {
            set_transient($key, $count + ($count === 0 ? 1 : $step), $window * 2);
        }
    }
    return $count > $limit ? $window : 0;
}

/**
 * Count a request in a counter shared by several clients, when the limiter may not create a new one.
 *
 * The key does not change with the time: there are never more than 256 rows per endpoint, used again at each window.
 *
 * @param string $ip The client, as counted by the limiter.
 * @param string $action The endpoint identifier.
 * @param int $window The length of the window, in seconds.
 * @param int $step The average number of requests between two writes.
 * @return int The number of requests counted in the current window.
 * @since 4.0.0
 */
function live_weather_station_shared_rate_count($ip, $action, $window, $step) {
    $key = 'lws_rl_s_' . md5($action) . '_' . substr(md5($ip), 0, 2);
    $slot = (int)floor(time() / $window);
    $state = get_transient($key);
    $count = (is_array($state) && isset($state['s'], $state['c']) && (int)$state['s'] === $slot) ? (int)$state['c'] : 0;
    if ($count === 0 || wp_rand(1, $step) === 1) {
        set_transient($key, array('s' => $slot, 'c' => $count + ($count === 0 ? 1 : $step)), $window * 2);
    }
    return $count;
}

/**
 * Cheap per-IP rate limit for public AJAX endpoints. Sends an HTTP 429 JSON response and stops when exceeded.
 *
 * Defaults: 120 requests per 60 seconds, per client IP and per endpoint. A page with many live controls makes
 * roughly 20-30 calls per endpoint, so this is comfortable for one visitor.
 * Exempt: logged-in users able to manage options or edit posts (administrators, editors, authors, contributors).
 *
 * IMPORTANT for sites behind a reverse proxy / CDN / load balancer: REMOTE_ADDR is then the proxy address, so all
 * visitors share the same counter. Supply the real client IP with the 'live_weather_station_public_rate_limit_ip' filter
 * (e.g. return $_SERVER['HTTP_CF_CONNECTING_IP'] when you trust that header), or raise/disable the limit.
 *
 * Filters:
 * - 'live_weather_station_public_rate_limit' (int $limit, string $action): max requests per window; 0 disables the limit.
 * - 'live_weather_station_public_rate_window' (int $seconds, string $action): window length, default 60.
 * - 'live_weather_station_public_rate_limit_ip' (string $ip, string $action): client IP used as the key; default REMOTE_ADDR
 *   (forwarded headers are never trusted by default since they can be forged).
 *
 * Storage: object cache (atomic increment) when a persistent one is in use; otherwise a transient which is only
 * written every few hits (coarse steps), so the options table is not hit on every request.
 *
 * @param string $action The endpoint identifier.
 * @since 4.0.0
 */
function live_weather_station_public_rate_limit($action) {
    $window = live_weather_station_public_rate_exceeded($action);
    if ($window > 0) {
        status_header(429);
        header('Retry-After: ' . $window);
        if ($action === 'feed') {
            header('Content-Type: text/plain; charset=utf-8');
            exit ('Too Many Requests');
        }
        header('Content-Type: application/json; charset=' . get_option('blog_charset'));
        exit (wp_json_encode(array('error' => 'too_many_requests')));
    }
}

/**
 * May the request limiter create the counter of a new client (without a persistent object cache)?
 *
 * At most 3000 counters an hour, all endpoints together (filter 'live_weather_station_public_rate_counters'): far above the
 * visitors of a site, and the expired rows are removed every day by WordPress.
 *
 * @return bool True if a new counter may be created.
 * @since 4.0.0
 */
function live_weather_station_rate_limit_new_counter_allowed() {
    $max = (int)apply_filters('live_weather_station_public_rate_counters', 3000);
    if ($max <= 0) {
        return true;
    }
    $now = time();
    $state = get_transient('lws_rl_counters');
    if (!is_array($state) || !isset($state['s'], $state['c']) || ($now - (int)$state['s']) >= HOUR_IN_SECONDS) {
        $state = array('s' => $now, 'c' => 0);
    }
    if ((int)$state['c'] >= $max) {
        return false;
    }
    $state['c'] = (int)$state['c'] + 1;
    set_transient('lws_rl_counters', $state, 2 * HOUR_IN_SECONDS);
    return true;
}

/**
 * Service credentials that a site can define in wp-config.php instead of storing them in the database.
 *
 * Each option is read from the constant named after it in upper case: live_weather_station_owm_apikey is read
 * from LIVE_WEATHER_STATION_OWM_APIKEY. The tokens of Netatmo are not listed: Netatmo renews them on its own.
 *
 * @return array The names of the options.
 * @since 4.0.0
 */
function live_weather_station_config_credentials() {
    return array(
        'live_weather_station_netatmo_client_id', 'live_weather_station_netatmo_client_secret',
        'live_weather_station_netatmohc_client_id', 'live_weather_station_netatmohc_client_secret',
        'live_weather_station_ambient_key', 'live_weather_station_ambient_application_key',
        'live_weather_station_owm_apikey', 'live_weather_station_owm_tiles_apikey', 'live_weather_station_windy_apikey', 'live_weather_station_thunderforest_apikey',
        'live_weather_station_mapbox_apikey', 'live_weather_station_maptiler_apikey', 'live_weather_station_stadia_apikey',
    );
}

/**
 * The value of a service credential defined in wp-config.php.
 *
 * @param string $option The name of the option.
 * @return string|null The value of the constant, null if the option is not listed or the constant is not defined or empty.
 * @since 4.0.0
 */
function live_weather_station_credential_from_config($option) {
    if (!in_array($option, live_weather_station_config_credentials(), true)) {
        return null;
    }
    $constant = strtoupper($option);
    if (!defined($constant)) {
        return null;
    }
    $value = constant($constant);
    if (!is_string($value) || trim($value) === '') {
        return null;
    }
    return trim($value);
}

/**
 * Read the service credentials defined in wp-config.php in place of the stored options, and never write them.
 *
 * @since 4.0.0
 */
function live_weather_station_register_config_credentials() {
    foreach (live_weather_station_config_credentials() as $option) {
        $value = live_weather_station_credential_from_config($option);
        if ($value === null) {
            continue;
        }
        add_filter('pre_option_' . $option, function() use ($value) { return $value; });
        // An update from the settings or an import keeps the constant: the value from wp-config.php always wins.
        add_filter('pre_update_option_' . $option, function($new, $old) { return $old; }, 10, 2);
    }
    foreach (array('netatmo', 'netatmohc') as $prefix) {
        if (live_weather_station_credential_from_config('live_weather_station_' . $prefix . '_client_id') !== null
            && live_weather_station_credential_from_config('live_weather_station_' . $prefix . '_client_secret') !== null) {
            add_filter('pre_option_live_weather_station_' . $prefix . '_own_keys', function() { return '1'; });
        }
    }
    add_action('admin_init', 'live_weather_station_purge_config_credentials');
    // The credentials are not loaded on every page of the site: they are only read by the plugin when it needs them.
    add_action('added_option', function($option) {
        if (in_array($option, live_weather_station_config_credentials(), true)) {
            live_weather_station_credentials_no_autoload(array($option));
        }
    });
    add_action('admin_init', function() {
        if (get_option('live_weather_station_credentials_autoload', '') !== 'off') {
            live_weather_station_credentials_no_autoload(live_weather_station_config_credentials());
            update_option('live_weather_station_credentials_autoload', 'off', false);
        }
    });
}

/**
 * Stop the autoload of some options.
 *
 * @param array $options The names of the options.
 * @since 4.0.0
 */
function live_weather_station_credentials_no_autoload($options) {
    if (function_exists('wp_set_options_autoload')) {
        wp_set_options_autoload($options, false);
        return;
    }
    global $wpdb;
    foreach ($options as $option) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WordPress before 6.4 has no function to change the autoload of an option; the cache is emptied just below.
        $wpdb->update($wpdb->options, array('autoload' => 'no'), array('option_name' => $option));
    }
    wp_cache_delete('alloptions', 'options');
}

/**
 * Delete from the database the copies of the credentials which are now defined in wp-config.php.
 *
 * @since 4.0.0
 */
function live_weather_station_purge_config_credentials() {
    global $wpdb;
    $defined = array();
    foreach (live_weather_station_config_credentials() as $option) {
        if (live_weather_station_credential_from_config($option) !== null) {
            $defined[] = $option;
        }
    }
    // Done once for each set of constants, not on every admin page.
    $signature = md5(implode(',', $defined));
    if (get_option('live_weather_station_config_purged', '') === $signature) {
        return;
    }
    if (count($defined) > 0) {
        // Read in the table itself: get_option() returns the constant, and a copy may not be autoloaded.
        $placeholders = implode(',', array_fill(0, count($defined), '%s'));
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- one %s per option name, all bound in prepare(); a direct read is needed because pre_option_ filters hide the stored copy.
        $stored = $wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name IN ($placeholders) AND option_value <> ''", $defined));
        foreach ((array)$stored as $option) {
            delete_option($option);
        }
    }
    update_option('live_weather_station_config_purged', $signature, false);
}

/**
 * A table row saying that a credential comes from wp-config.php, for the connection boxes of the settings.
 *
 * @param string $option The name of the option.
 * @return string The row, empty if the credential is not defined in wp-config.php.
 * @since 4.0.0
 */
function live_weather_station_config_credential_row($option) {
    if (live_weather_station_credential_from_config($option) === null) {
        return '';
    }
    /* translators: %s: name of the PHP constant */
    $text = sprintf(__('Defined in wp-config.php (%s): change it in that file.', 'live-weather-station'), '<code>' . esc_html(strtoupper($option)) . '</code>');
    return '<tr><td colspan="3"><p class="description">' . wp_kses($text, array('code' => array())) . '</p></td></tr>';
}

/**
 * Prints the end of the header of a plugin screen, and the notices of the plugin under it.
 *
 * To call right after the title of the page, so that notices are not moved by WordPress once the page is loaded.
 *
 * @since 4.0.0
 */
function live_weather_station_admin_header_end() {
    \WeatherStation\System\Plugin\Admin::print_header_end();
}
