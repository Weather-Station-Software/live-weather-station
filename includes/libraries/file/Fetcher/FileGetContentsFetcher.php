<?php

namespace WeatherStation\SDK\Generic\Fetcher;

/**
 * @package Includes\Libraries
 * @author Originally written by Christian Flach <https://github.com/cmfcmf>.
 * @author Modified by Jason Rouet <https://jasonrouet.com/>.
 * @since 3.0.0
 * @license MIT
 */
class FileGetContentsFetcher implements FetcherInterface
{
    /**
     * Maximum size of a fetched resource, in bytes.
     */
    const MAX_SIZE = 2097152;

    /**
     * Validates a resource locator.
     *
     * Only three kinds of locators are accepted: plain local paths (no scheme), ftp:// / ftps:// urls and
     * http:// / https:// urls. Every other stream wrapper (php://, phar://, data:, file://, glob://, expect://...)
     * is rejected, as well as NUL bytes and '..' path segments in a url. A local path must be inside an allowed folder.
     *
     * @param string $url The locator to check.
     * @return string 'local', 'ftp' or 'http'.
     * @throws \Exception If the locator is not acceptable.
     */
    public static function validate($url){
        if (!is_string($url) || $url === '' || strlen($url) > 2048 || strpos($url, "\0") !== false) {
            throw new \Exception('Invalid resource', 12);
        }
        if (preg_match('/[\x00-\x1f\x7f]/', $url)) {
            throw new \Exception('Invalid resource', 12);
        }
        $has_dots = (preg_match('#(^|[\\\\/])\.\.([\\\\/]|$)#', $url) === 1);
        if (preg_match('#^([a-z][a-z0-9+.\-]+):#i', $url, $m)) {
            if ($has_dots) {
                throw new \Exception('Invalid resource', 12);
            }
            // A single letter is a Windows drive, more is a scheme.
            switch (strtolower($m[1])) {
                case 'http':
                case 'https':
                    if (!preg_match('#^https?://[^/\s]+#i', $url)) {
                        throw new \Exception('Invalid resource', 12);
                    }
                    self::reject_link_local($url);
                    return 'http';
                case 'ftp':
                case 'ftps':
                    if (!preg_match('#^ftps?://[^/\s]+#i', $url)) {
                        throw new \Exception('Invalid resource', 12);
                    }
                    self::reject_link_local($url);
                    return 'ftp';
                default:
                    throw new \Exception('Unsupported resource type', 12);
            }
        }
        if ($has_dots && @realpath($url) === false) {
            throw new \Exception('Invalid resource', 12);
        }
        self::check_local_path($url);
        return 'local';
    }

    /**
     * The folders a local file may be read from.
     *
     * @return array The real paths of the folders.
     */
    public static function allowed_folders(){
        $folders = array(ABSPATH, WP_CONTENT_DIR);
        if (function_exists('wp_upload_dir')) {
            $upload = wp_upload_dir(null, false);
            if (is_array($upload) && !empty($upload['basedir'])) {
                $folders[] = $upload['basedir'];
            }
        }
        /**
         * Filters the folders where the plugin may read the file of a station.
         *
         * @since 4.0.0
         * @param array $folders Absolute paths of the folders.
         */
        $folders = (array)apply_filters('live_weather_station_file_allowed_folders', $folders);
        $result = array();
        foreach ($folders as $folder) {
            $real = is_string($folder) ? @realpath($folder) : false;
            if ($real !== false) {
                $result[] = rtrim($real, '\\/') . DIRECTORY_SEPARATOR;
            }
        }
        return array_unique($result);
    }

    /**
     * Must the files and the network of the server be kept out of reach? In a network, they belong to the network
     * administrator: a site administrator may not reach them, neither while logged in nor through the collection of
     * the stations of their site, which runs without a user (an address may also resolve to another host later).
     * A network may give them to every site with the filter 'live_weather_station_sites_reach_server_network'.
     *
     * @return bool True for a site administrator of a network, or for the collection of a site which is not the main site.
     */
    private static function restricted_user(){
        if (!function_exists('is_multisite') || !is_multisite()) {
            return false;
        }
        if (function_exists('is_user_logged_in') && is_user_logged_in()) {
            return !is_super_admin();
        }
        if (function_exists('is_main_site') && is_main_site()) {
            return false;
        }
        return !(bool)apply_filters('live_weather_station_sites_reach_server_network', false);
    }

    /**
     * Refuses a local path outside the allowed folders, and a local path set by a user who is not a network admin.
     *
     * A path that does not exist yet is checked through its folder, so that the test of a station still says the file is missing.
     *
     * @param string $path The local path.
     * @throws \Exception If the path is not allowed.
     */
    private static function check_local_path($path){
        if (self::restricted_user()) {
            throw new \Exception('Unable to access file (a local file can only be set by the network administrator)', 12);
        }
        $real = @realpath($path);
        if ($real === false) {
            $dir = @realpath(dirname($path));
            $real = ($dir === false) ? false : rtrim($dir, '\\/') . DIRECTORY_SEPARATOR . basename($path);
        }
        if ($real !== false) {
            foreach (self::allowed_folders() as $base) {
                if (strpos($real, $base) === 0) {
                    return;
                }
            }
        }
        throw new \Exception('Unable to access file (the file must be in the WordPress folder, for example in wp-content/uploads)', 12);
    }

    /**
     * Tells if an IP address is one of the cloud metadata services or link-local (169.254.0.0/16, fe80::/10).
     *
     * Private and loopback addresses are deliberately accepted: stations are often on a LAN or on the same server.
     *
     * @param string $ip The address.
     * @return bool True if the address must be refused.
     */
    public static function is_forbidden_ip($ip){
        $packed = @inet_pton(trim((string)$ip, '[]'));
        if ($packed === false) {
            return true;
        }
        // An IPv6 address that maps or embeds an IPv4 address (::ffff:a.b.c.d, ::a.b.c.d) is checked as IPv4.
        if (strlen($packed) === 16 && (substr($packed, 0, 12) === str_repeat("\0", 10) . "\xff\xff" || substr($packed, 0, 12) === str_repeat("\0", 12))) {
            $packed = substr($packed, 12);
        }
        if (strlen($packed) === 4) {
            $ip4 = inet_ntop($packed);
            return (strpos($ip4, '169.254.') === 0 || $ip4 === '100.100.100.200' || $ip4 === '0.0.0.0');
        }
        $first = ord($packed[0]);
        $second = ord($packed[1]);
        if ($first === 0xfe && ($second & 0xc0) === 0x80) {
            return true;
        }
        return (inet_ntop($packed) === 'fd00:ec2::254');
    }

    /**
     * Refuses a url whose host is, or resolves to, a forbidden address (see is_forbidden_ip()).
     *
     * @param string $url The url to check.
     * @return array The addresses of the host, all of them allowed.
     * @throws \Exception If the host is forbidden.
     */
    private static function reject_link_local($url){
        $host = self::host_of($url);
        $ips = array();
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips[] = $host;
        }
        else {
            if (function_exists('gethostbynamel')) {
                $list = @gethostbynamel($host);
                if (is_array($list)) {
                    $ips = $list;
                }
            }
            if (function_exists('dns_get_record')) {
                $records = @dns_get_record($host, DNS_AAAA);
                if (is_array($records)) {
                    foreach ($records as $record) {
                        if (isset($record['ipv6'])) {
                            $ips[] = $record['ipv6'];
                        }
                    }
                }
            }
        }
        $restricted = self::restricted_user();
        foreach ($ips as $ip) {
            if (self::is_forbidden_ip($ip)) {
                throw new \Exception('Invalid resource', 12);
            }
            // The network of the server belongs to the network administrator: a site administrator reaches public addresses only.
            // For IPv4, the list of WordPress is applied too: it also has the shared address space (100.64.0.0/10) and multicast.
            if ($restricted && (!filter_var(trim($ip, '[]'), FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)
                || (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && !wp_http_validate_url('http://' . $ip . '/')))) {
                throw new \Exception('Unable to access file (a local or private address can only be set by the network administrator)', 12);
            }
        }
        return $ips;
    }

    /**
     * The host of a url, read the way the transports read it.
     *
     * The authority ends at the first '/'. A '?', '#' or '\' before it is refused: the transports do not agree on where such
     * an authority ends, so the host checked could differ from the host connected to. The user part ends at the last '@'.
     *
     * @param string $url The url, with a scheme.
     * @return string The host, without the brackets of an IPv6 address.
     * @throws \Exception If the url has no host, an ambiguous authority or a name the transports would rewrite.
     */
    public static function host_of($url){
        if (!preg_match('#^[a-z][a-z0-9+.\-]*://([^/]*)#i', (string)$url, $m)) {
            throw new \Exception('Invalid resource', 12);
        }
        $authority = $m[1];
        if (strpbrk($authority, "?#\\ \t") !== false) {
            throw new \Exception('Invalid resource', 12);
        }
        $at = strrpos($authority, '@');
        if ($at !== false) {
            $authority = substr($authority, $at + 1);
        }
        if (preg_match('#^\[([0-9a-f:.]+)\](:\d{1,5})?$#i', $authority, $m)) {
            return $m[1];
        }
        if (!preg_match('#^([^:\[\]]+)(:\d{1,5})?$#', $authority, $m) || $m[1] === '') {
            throw new \Exception('Invalid resource', 12);
        }
        $host = strtolower($m[1]);
        if (!preg_match('#^[a-z0-9._][a-z0-9._\-]*$#D', $host) || preg_match('#(^|\.)(\d+|0x[0-9a-f]*)\.$#D', $host)) {
            throw new \Exception('Invalid resource', 12);
        }
        return $host;
    }

    /**
     * Get an http(s) url, following at most 3 redirections, each one validated again.
     *
     * @param string $url The url, already validated.
     * @param array $args The arguments of wp_remote_get().
     * @return array|\WP_Error The response.
     */
    public static function http_get($url, $args){
        $args['redirection'] = 0;
        for ($hop = 0; $hop <= 3; $hop++) {
            try {
                $pin = self::pin($url);
            }
            catch (\Exception $e) {
                return new \WP_Error('http_request_failed', 'forbidden or unknown address');
            }
            $response = wp_remote_get($url, $args);
            self::unpin($pin);
            if (is_wp_error($response)) {
                return $response;
            }
            $code = (int)wp_remote_retrieve_response_code($response);
            $location = wp_remote_retrieve_header($response, 'location');
            if ($code < 300 || $code > 399 || !is_string($location) || $location === '') {
                return $response;
            }
            if ($hop === 3) {
                break;
            }
            $next = \WP_Http::make_absolute_url($location, $url);
            try {
                if (self::validate($next) !== 'http') {
                    throw new \Exception('Invalid resource', 12);
                }
            }
            catch (\Exception $e) {
                return new \WP_Error('http_request_failed', 'redirection to a forbidden address');
            }
            // The credentials are sent again only to the same scheme, host and port: never to another host, nor in clear text.
            if (self::origin_of($next) !== self::origin_of($url)) {
                unset($args['headers']['Authorization']);
            }
            $url = $next;
        }
        return new \WP_Error('http_request_failed', 'too many redirections');
    }

    /**
     * The scheme, host and port of an http(s) url.
     *
     * @param string $url The url.
     * @return string The origin, empty if the url has none.
     */
    private static function origin_of($url){
        try {
            $host = self::host_of($url);
        }
        catch (\Exception $e) {
            return '';
        }
        $scheme = strtolower((string)wp_parse_url($url, PHP_URL_SCHEME));
        $port = (int)wp_parse_url($url, PHP_URL_PORT);
        if ($port === 0) {
            $port = ($scheme === 'https') ? 443 : 80;
        }
        return $scheme . '://' . $host . ':' . $port;
    }

    /**
     * Makes the HTTP transport connect to the address that was checked, not to a new answer of the DNS (DNS rebinding).
     *
     * The host is resolved once, every address is checked, and the transport is told to use the first one: curl through
     * CURLOPT_RESOLVE, the socket transport through its remote socket (plain http only: with https it would lose the name of
     * the certificate). An address literal needs no pin.
     *
     * @param string $url The url about to be fetched.
     * @return array The hooks to remove after the request.
     * @throws \Exception If the host is forbidden or cannot be resolved.
     */
    private static function pin($url){
        $host = self::host_of($url);
        $ips = self::reject_link_local($url);
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return array();
        }
        if (count($ips) === 0) {
            throw new \Exception('Unable to resolve host', 12);
        }
        $ip = (string)reset($ips);
        $origin = self::origin_of($url);
        $port = (int)substr($origin, strrpos($origin, ':') + 1);
        $literal = (strpos($ip, ':') !== false) ? '[' . $ip . ']' : $ip;
        $curl = function ($handle) use ($host, $port, $literal) {
            if (defined('CURLOPT_RESOLVE')) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_setopt -- keeps the WordPress HTTP request on the address which was checked.
                curl_setopt($handle, CURLOPT_RESOLVE, array($host . ':' . $port . ':' . $literal));
            }
        };
        $socket = function (&$remote_socket) use ($host, $port, $literal) {
            if ($remote_socket === 'tcp://' . $host . ':' . $port) {
                $remote_socket = 'tcp://' . $literal . ':' . $port;
            }
        };
        add_action('http_api_curl', $curl, 10, 1);
        add_action('requests-fsockopen.remote_socket', $socket, 10, 1);
        return array('http_api_curl' => $curl, 'requests-fsockopen.remote_socket' => $socket);
    }

    /**
     * Removes the hooks set by pin().
     *
     * @param array $pin The hooks.
     */
    private static function unpin($pin){
        foreach ($pin as $hook => $callback) {
            remove_action($hook, $callback, 10);
        }
    }

    /**
     * Split the 'user:pass@' part of an http(s) url into an explicit Basic authorization header.
     *
     * @param string $url The url.
     * @return array array(url without credentials, array of headers).
     */
    public static function prepare_http($url){
        $headers = array();
        if (preg_match('#^(https?://)([^/\s@]*)@([^/\s]+)(.*)$#is', $url, $m) && $m[2] !== '') {
            $headers['Authorization'] = 'Basic ' . base64_encode(rawurldecode($m[2]));
            $url = $m[1] . $m[3] . $m[4];
        }
        return array($url, $headers);
    }

    /**
     * Reads a file by FTP with cURL, which connects the data channel to the checked address of the server.
     *
     * The FTP wrapper of PHP connects the data channel to the address that the server gives in its reply to PASV: a
     * hostile server could send the plugin to an address that the checks refuse. cURL ignores that address
     * (CURLOPT_FTP_SKIP_PASV_IP), and the connection is pinned to the addresses checked by validate().
     *
     * @param string $url The ftp:// or ftps:// address.
     * @return string The content.
     * @throws \Exception If the file cannot be read.
     */
    private static function ftp_get($url){
        $ips = self::reject_link_local($url);
        $explicit_tls = (stripos($url, 'ftps://') === 0);
        // ftps:// of PHP is explicit TLS (AUTH TLS) on port 21: cURL does it with ftp:// and CURLOPT_USE_SSL.
        $curl_url = $explicit_tls ? 'ftp://' . substr($url, 6) : $url;
        $host = trim(self::host_of($url), '[]');
        if (!filter_var($host, FILTER_VALIDATE_IP) && (!is_array($ips) || count($ips) === 0)) {
            // Without a checked address, cURL would resolve the name again and could reach an address that the checks
            // refuse (DNS rebinding): the read is refused, like in pin() for http.
            throw new \Exception('Unable to resolve host', 12);
        }
        $port = (int)wp_parse_url($url, PHP_URL_PORT);
        $port = ($port > 0 ? $port : 21);
        $result = '';
        $too_big = false;
        // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_init -- FTP, which the WordPress HTTP API does not read.
        $ch = curl_init();
        $options = array(
            CURLOPT_URL => $curl_url,
            CURLOPT_PROTOCOLS => CURLPROTO_FTP | CURLPROTO_FTPS,
            CURLOPT_FTP_SKIP_PASV_IP => true,
            CURLOPT_FTP_USE_EPRT => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_PROXY => '',
            CURLOPT_WRITEFUNCTION => function ($handle, $chunk) use (&$result, &$too_big) {
                if (strlen($result) + strlen($chunk) > self::MAX_SIZE) {
                    $too_big = true;
                    return 0;
                }
                $result .= $chunk;
                return strlen($chunk);
            },
        );
        if ($explicit_tls) {
            $options[CURLOPT_USE_SSL] = CURLUSESSL_ALL;
        }
        if (!filter_var($host, FILTER_VALIDATE_IP)) {
            $options[CURLOPT_RESOLVE] = array($host . ':' . $port . ':' . implode(',', array_map(function ($ip) {
                return (strpos($ip, ':') !== false && $ip[0] !== '[') ? '[' . $ip . ']' : $ip;
            }, $ips)));
        }
        // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_setopt_array -- FTP, which the WordPress HTTP API does not read.
        curl_setopt_array($ch, $options);
        // phpcs:ignore WordPress.WP.AlternativeFunctions.curl_curl_exec -- FTP, which the WordPress HTTP API does not read.
        $ok = curl_exec($ch);
        if ($too_big) {
            throw new \Exception('Unable to access file (the file is too large)', 12);
        }
        if ($ok === false) {
            throw new \Exception('Unable to access file (the FTP server refused the connection or the file)', 12);
        }
        return $result;
    }

    /**
     * Can the files be read by FTP? The FTP functions of PHP connect to the address given by the server, so cURL is needed.
     *
     * @return bool True if cURL is available.
     */
    protected static function ftp_available(){
        return function_exists('curl_init');
    }

    /**
     * {@inheritdoc}
     */
    public function fetch($url){
        $kind = self::validate($url);
        if ($kind === 'http') {
            // The stations are often on a LAN, so private addresses must stay reachable: wp_safe_remote_get() is
            // deliberately not used here.
            $timeout = (int)get_option('live_weather_station_collection_http_timeout');
            $prepared = self::prepare_http($url);
            $url = $prepared[0];
            $response = self::http_get($url, array(
                'headers' => $prepared[1],
                'user-agent' => defined('LIVE_WEATHER_STATION_PLUGIN_AGENT') ? LIVE_WEATHER_STATION_PLUGIN_AGENT : 'WeatherStation',
                'timeout' => ($timeout > 0 ? max(5, min(120, $timeout)) : 10),
                'limit_response_size' => self::MAX_SIZE,
            ));
            if (is_wp_error($response)) {
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Plugin Check: exception messages are never echoed (they are caught and logged by the plugin), and they are fixed strings or sanitized.
                throw new \Exception('Unable to access file (' . substr(sanitize_text_field($response->get_error_message()), 0, 120) . ')', 12);
            }
            if ((int)wp_remote_retrieve_response_code($response) !== 200) {
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Plugin Check: exception messages are never echoed (they are caught and logged by the plugin), and they are fixed strings or sanitized.
                throw new \Exception('Unable to access file (HTTP ' . (int)wp_remote_retrieve_response_code($response) . ')', 12);
            }
            $result = wp_remote_retrieve_body($response);
        }
        elseif ($kind === 'ftp') {
            if (!static::ftp_available()) {
                throw new \Exception('Unable to access file (the PHP extension cURL is required to read a file by FTP)', 12);
            }
            $result = self::ftp_get($url);
        }
        else {
            $result = is_dir($url) ? false : @file_get_contents($url, false, null, 0, self::MAX_SIZE);
            if ($result === false) {
                if (is_dir($url)) {
                    $reason = 'the path is a folder, not a file';
                }
                elseif (!file_exists($url)) {
                    $reason = 'the file does not exist at this path';
                }
                else {
                    $reason = 'the file is not readable, check its permissions';
                }
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Plugin Check: exception messages are never echoed (they are caught and logged by the plugin), and they are fixed strings or sanitized.
                throw new \Exception('Unable to access file (' . $reason . ')', 12);
            }
        }
        if (!$result) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Plugin Check: exception messages are never echoed (they are caught and logged by the plugin), and they are fixed strings or sanitized.
            throw new \Exception('Unable to access file (the file is empty)', 12);
        }
        return $result;
    }
}
