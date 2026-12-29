<?php

namespace WeatherStation\SDK\Netatmo\Clients;

use WeatherStation\SDK\Netatmo\Exceptions\NASDKException;
use WeatherStation\SDK\Netatmo\Exceptions\NAClientException;
use WeatherStation\SDK\Netatmo\Exceptions\NAApiErrorType;
use WeatherStation\SDK\Netatmo\Exceptions\NAJsonErrorType;
use WeatherStation\SDK\Netatmo\Exceptions\NAInternalErrorType;
use WeatherStation\SDK\Netatmo\Exceptions\NANotLoggedErrorType;
use WeatherStation\SDK\Netatmo\Common\NARestErrorCode;
use WeatherStation\System\Logs\Logger;
use WeatherStation\System\Quota\Quota;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// Plugin Check: constants prefixed with LIVE_WEATHER_STATION_NETATMO_ (global constant prefix rule)
define('LIVE_WEATHER_STATION_NETATMO_BACKEND_BASE_URI', "https://api.netatmo.com/");
define('LIVE_WEATHER_STATION_NETATMO_BACKEND_SERVICES_URI', "https://api.netatmo.com/api");
define('LIVE_WEATHER_STATION_NETATMO_BACKEND_ACCESS_TOKEN_URI', "https://api.netatmo.com/oauth2/token");
define('LIVE_WEATHER_STATION_NETATMO_BACKEND_AUTHORIZE_URI', "https://api.netatmo.com/oauth2/authorize");


/**
 * OAuth2.0 Netatmo client-side implementation.
 *
 * @package Includes\Libraries
 * @author Originally written by Thomas Rosenblatt <thomas.rosenblatt@netatmo.com>.
 * @author Modified by Jason Rouet <https://jasonrouet.com/>.
 * @since 3.0.0
 */
class NAApiClient
{
    /**
     * Default pause, in seconds, when Netatmo answers that the rate limit is reached without saying when to retry.
     *
     * @since 4.0.0
     */
    const RATE_LIMIT_PAUSE = 3600;

    /**
     * Longest pause, in seconds, accepted from a Retry-After header.
     *
     * @since 4.0.0
     */
    const RATE_LIMIT_MAX_PAUSE = 86400;

    /**
   * Array of persistent variables stored.
   */
    protected $conf = array();
    protected $refresh_token;
    protected $access_token;
    /**
   * Returns a persistent variable.
   *
   * To avoid problems, always use lower case for persistent variable names.
   *
   * @param $name
   *   The name of the variable to return.
   * @param $default
   *   The default value to use if this variable has never been set.
   *
   * @return
   *   The value of the variable.
   */
    public function getVariable($name, $default = NULL)
    {
        return isset($this->conf[$name]) ? $this->conf[$name] : $default;
    }
    /**
    * Returns the current refresh token
    */
    public function getRefreshToken()
    {
        return $this->refresh_token;
    }

    /**
    * Sets a persistent variable.
    *
    * To avoid problems, always use lower case for persistent variable names.
    *
    * @param $name
    *   The name of the variable to set.
    * @param $value
    *   The value to set.
    */
    public function setVariable($name, $value)
    {
        $this->conf[$name] = $value;
        return $this;
    }

    private function updateSession()
    {
        $cb = $this->getVariable("func_cb");
        $object = $this->getVariable("object_cb");
        if($object && $cb)
        {
            if(method_exists($object, $cb))
            {
                call_user_func_array(array($object, $cb), array(array("access_token"=> $this->access_token, "refresh_token" => $this->refresh_token)));
            }
        }
        else if($cb && is_callable($cb))
        {
            call_user_func_array($cb, array(array("access_token" => $this->access_token, "refresh_token" => $this->refresh_token)));
        }
    }

    private function setTokens($value)
    {
        if(isset($value["access_token"]))
        {
            $this->access_token = $value["access_token"];
            $update = true;
        }
        if(isset($value["refresh_token"]))
        {
            $this->refresh_token = $value["refresh_token"];
            $update = true;
        }
        if(isset($update)) $this->updateSession();
    }

    /**
     * Set token stored by application (in session generally) into this object
    **/
    /**
    * The tokens held by the client, without any call to Netatmo (getAccessToken() may renew them).
    *
    * @return array The access token and the refresh token, null when not set.
    */
    public function getStoredTokens()
    {
        return array('access_token' => $this->access_token, 'refresh_token' => $this->refresh_token);
    }

    public function setTokensFromStore($value)
    {
         if(isset($value["access_token"]))
            $this->access_token = $value["access_token"];
        if(isset($value["refresh_token"]))
            $this->refresh_token = $value["refresh_token"];
    }
    public function unsetTokens()
    {
        $this->access_token = null;
        $this->refresh_token = null;
    }
    /**
    * Initialize a NA OAuth2.0 Client.
    *
    * @param $config
    *   An associative array as below:
    *   - code: (optional) The authorization code.
    *   - client_id: (optional) The application ID.
    *   - client_secret: (optional) The application secret.
    *   - refresh_token: (optional) A stored refresh_token to use
    *   - access_token: (optional) A stored access_token to use
    *   - object_cb : (optionale) An object for which func_cb method will be applied if object_cb exists
    *   - func_cb : (optional) A method called back to store tokens in its context (session for instance)
    *   - stored_tokens : (optional) A callable which reads the tokens currently stored, as they may have been renewed by another process
    *   - renew_lock : (optional) The name of the lock held while the tokens are renewed
    *   - renew_lock_tries : (optional) The number of tries to take this lock, every half second (20 by default)
    */
    public function __construct($config = array())
    {
        // If tokens are provided let's store it
        if(isset($config["access_token"]))
        {
            $this->access_token = $config["access_token"];
            unset($access_token);
        }
        if(isset($config["refresh_token"]))
        {
            $this->refresh_token = $config["refresh_token"];
        }
        // We must set uri first.
        $uri = array("base_uri" => LIVE_WEATHER_STATION_NETATMO_BACKEND_BASE_URI, "services_uri" => LIVE_WEATHER_STATION_NETATMO_BACKEND_SERVICES_URI, "access_token_uri" => LIVE_WEATHER_STATION_NETATMO_BACKEND_ACCESS_TOKEN_URI, "authorize_uri" => LIVE_WEATHER_STATION_NETATMO_BACKEND_AUTHORIZE_URI);
        foreach($uri as $key => $val)
        {
            if(isset($config[$key]))
            {
                $this->setVariable($key, $config[$key]);
                unset($config[$key]);
            }
            else
            {
                $this->setVariable($key, $val);
            }
        }

        if(isset($config['scope']) && is_array($config['scope']))
        {
            foreach($config['scope'] as $scope)
            {
                trim($scope);
            }

            $scope = implode(' ', $config['scope']);
            $this->setVariable('scope', $scope);
            unset($config['scope']);
        }

        // Other else configurations.
        foreach ($config as $name => $value)
        {
            $this->setVariable($name, $value);
        }

        // The authorization code is never read from $_GET here: the plugin only uses the refresh token
        // grants, and taking an unverified code from any request would allow the grant type to be forced.
        // A caller implementing the authorization code flow must pass 'code' in $config, after having checked
        // the 'state' with verifyState().
  }


    /**
     * Converts a Retry-After header (delay in seconds or HTTP date) into a delay in seconds.
     *
     * @param mixed $value The raw header value.
     * @return int The delay in seconds, 0 if absent or unusable.
     * @since 4.0.0
     */
    private static function parseRetryAfter($value) {
        if (is_array($value)) {
            $value = reset($value);
        }
        $value = trim((string)$value);
        if ($value === '') {
            return 0;
        }
        if (ctype_digit($value)) {
            return (int)$value;
        }
        $date = strtotime($value);
        return $date === false ? 0 : max(0, $date - time());
    }

    /**
    * Makes an HTTP request.
    *
    * @param string $path The target path, relative to base_path/service_uri or an absolute URI.
    * @param string $method Optional. The HTTP method.
    * @param string $params Optional. The GET/POST parameters.
    *
    * @return string The json_decoded...
    */
    public function makeRequest($path, $method = 'GET', $params = array()) {
        $response = null;
        $args = array(
            'user-agent' => LIVE_WEATHER_STATION_PLUGIN_AGENT,
            'timeout' => ((int)get_option('live_weather_station_collection_http_timeout') > 0 ? max(5, min(120, (int)get_option('live_weather_station_collection_http_timeout'))) : 10),
            'blocking'    => true,
            'redirection' => 0,
        );
        if ($params) {
            if (isset($params['access_token'])) {
                $args['headers']['Authorization'] = 'Bearer ' . $params['access_token'];
                unset($params['access_token']);
            }

            switch ($method) {
                case 'GET':
                    $path .= '?' . http_build_query($params, '', '&');
                    $response = wp_remote_get($path, $args);
                    break;
                case 'POST':
                    $args['body'] = $params;
                    $response = wp_remote_post($path, $args);
                    break;
                default:
                    Logger::critical('API / SDK', 'Netatmo', null, null, null, null, 800, 'Unsupported method: ' . $method . '.');
                    if ($this->getVariable('file_upload_support')) {
                        // NOT SUPPORTED FOR NOW
                    }
                    else {
                        //$postFields = http_build_query($params, '', '&');
                        // NOT SUPPORTED FOR NOW
                    }
                    break;
            }
        }
        if (is_wp_error($response)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Plugin Check: exception messages are never echoed (they are caught and logged by the plugin), and they are either fixed strings or already sanitized.
            throw new  NAApiErrorType(490, 'No HTTP access.', LIVE_WEATHER_STATION_NETATMO_WP_ERROR_TYPE);
        }
        if (isset($response)) {
            $http_code = wp_remote_retrieve_response_code($response);
            $body = wp_remote_retrieve_body($response);
            $decode = json_decode($body, true);
            if ($http_code === 200) {
                return $decode;
            }
            elseif (isset($http_code)){
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Plugin Check: exception messages are never echoed (they are caught and logged by the plugin), and they are either fixed strings or already sanitized.
                throw new  NAApiErrorType($http_code, 'HTTP error.', $decode, self::parseRetryAfter(wp_remote_retrieve_header($response, 'retry-after')));
            }
            else {
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Plugin Check: exception messages are never echoed (they are caught and logged by the plugin), and they are either fixed strings or already sanitized.
                throw new  NAApiErrorType(490, 'No HTTP access.', $decode);
            }
        }
        else {
            Logger::warning('API / SDK', 'Netatmo', null, null, null, null, 9, 'Empty response.');
        }
    }

    /**
    * Retrieve an access token following the best grant to recover it (order id : code, refresh_token)
    *
    * @return
    * A valid array containing at least an access_token as an index
    *  @throw
    * A NAClientException if unable to retrieve an access_token
    */
    public function getAccessToken()
    {
        //find best way to retrieve access_token
        if($this->access_token) return array("access_token" => $this->access_token);
        if($this->getVariable('code'))// grant_type == authorization_code.
        {
            return $this->getAccessTokenFromAuthorizationCode($this->getVariable('code'));
        }
        else if($this->refresh_token)// grant_type == refresh_token
        {
            return $this->getAccessTokenFromRefreshToken();
        }
        else throw new NAInternalErrorType("No access token stored");
    }


    /**
    * Get url to redirect to oauth2.0 netatmo authorize endpoint
    * This is the url where app server needing netatmo access need to route their user (via redirect)
    *
    *
    * @param scope
    *   scope used here
    * @param state
    *   state returned in redirect_uri
    */
    public function getAuthorizeUrl($state = null)
    {
        $redirect_uri = $this->getRedirectUri();
        if($state == null)
        {
            $state = bin2hex(random_bytes(16));
        }
        // The state is remembered for 10 minutes, see verifyState().
        set_transient('lws_netatmo_oauth_state_' . hash('sha256', (string)$state), 1, 600);
        $scope = $this->getVariable('scope');
        $params = array("scope" => $scope, "state" => $state, "client_id" => $this->getVariable("client_id"), "response_type" => "code", "redirect_uri" => $redirect_uri);
        return $this->getUri($this->getVariable("authorize_uri"), $params);
    }

    /**
    * Verify (and consume) a state previously generated by getAuthorizeUrl().
    *
    * @param string $state The state returned in the redirect.
    * @return boolean True if the state is valid.
    */
    public function verifyState($state)
    {
        if (!is_string($state) || $state === '') {
            return false;
        }
        $key = 'lws_netatmo_oauth_state_' . hash('sha256', $state);
        if (get_transient($key)) {
            delete_transient($key);
            return true;
        }
        return false;
    }

    /**
    * Get access token from OAuth2.0 token endpoint with authorization code.
    *
    * This function will only be activated if both access token URI, client
    * identifier and client secret are setup correctly.
    *
    * @param $code
    *   Authorization code issued by authorization server's authorization
    *   endpoint.
    *
    * @return
    *   A valid OAuth2.0 JSON decoded access token in associative array
    * @thrown
    *  A NAClientException if unable to retrieve an access_token
    */
    private function getAccessTokenFromAuthorizationCode($code)
    {
        $redirect_uri = $this->getRedirectUri();
        $scope = $this->getVariable('scope');
        if($this->getVariable('access_token_uri') && ($client_id = $this->getVariable('client_id')) != NULL && ($client_secret = $this->getVariable('client_secret')) != NULL && $redirect_uri != NULL)
        {
            $ret = $this->makeRequest($this->getVariable('access_token_uri'),
                'POST',
                array(
                    'grant_type' => 'authorization_code',
                    'client_id' => $client_id,
                    'client_secret' => $client_secret,
                    'code' => $code,
                    'redirect_uri' => $redirect_uri,
                    'scope' => $scope,
                )
            );
            $this->setTokens($ret);
            return $ret;
        }
        else
            throw new NAInternalErrorType("missing args for getting authorization code grant");
    }

    /**
    * Get access token from OAuth2.0 token endpoint with the stored refresh token.
    *
    * @return
    *   A valid OAuth2.0 JSON decoded access token in associative array
    * @thrown
    *  A NAClientException if unable to retrieve an access_token
    */
    public function getAccessTokenFromRefreshToken()
    {
        if ($this->getVariable('access_token_uri') && ($client_id = $this->getVariable('client_id')) != NULL && ($client_secret = $this->getVariable('client_secret')) != NULL && ($refresh_token = $this->refresh_token) != NULL)
        {
            if($this->getVariable('scope') != null)
            {
                $ret = $this->makeRequest(
                    $this->getVariable('access_token_uri'),
                    'POST',
                    array(
                        'grant_type' => 'refresh_token',
                        'client_id' => $this->getVariable('client_id'),
                        'client_secret' => $this->getVariable('client_secret'),
                        'refresh_token' => $refresh_token,
                        'scope' => $this->getVariable('scope'),
                        )
                    );
            }
            else
            {
                $ret = $this->makeRequest(
                    $this->getVariable('access_token_uri'),
                    'POST',
                    array(
                        'grant_type' => 'refresh_token',
                        'client_id' => $this->getVariable('client_id'),
                        'client_secret' => $this->getVariable('client_secret'),
                        'refresh_token' => $refresh_token,
                        )
                    );
            }
            $this->setTokens($ret);
            return $ret;
        }
        else
            throw new NAInternalErrorType("missing args for getting refresh token grant");
    }

    /**
    * Renew the tokens, unless another process has just done it.
    *
    * Netatmo gives a new refresh token at each renewal and the old one stops working: two renewals at the same time, or
    * one made with an outdated refresh token, would disconnect the site.
    *
    * @param string $refused The access token refused by Netatmo.
    * @return boolean True if the client holds other tokens than the refused one.
    * @throws \Exception If Netatmo refuses the renewal.
    * @since 4.0.0
    */
    private function renewTokens($refused)
    {
        $lock = $this->getVariable('renew_lock');
        $stored = $this->getVariable('stored_tokens');
        if($lock && !$this->waitForLock($lock)) return false;
        try
        {
            if(is_callable($stored))
            {
                $tokens = call_user_func($stored);
                // The service has been disconnected meanwhile.
                if(empty($tokens['access_token']) || empty($tokens['refresh_token'])) return false;
                $this->setTokensFromStore($tokens);
                if($tokens['access_token'] !== $refused) return true;
            }
            Quota::record('Netatmo', 'POST');
            $this->getAccessTokenFromRefreshToken();
            return true;
        }
        finally
        {
            if($lock) delete_option($lock);
        }
    }

    /**
    * Take the renewal lock, waiting for a while if another process holds it.
    *
    * @param string $lock The name of the lock.
    * @return boolean True if the lock is held.
    * @since 4.0.0
    */
    private function waitForLock($lock)
    {
        $tries = (int)$this->getVariable('renew_lock_tries', 20);
        for($i = 0; $i < $tries; $i++)
        {
            if($i > 0) usleep(500000);
            // The lock may have been released by another process since it was last read.
            wp_cache_delete($lock, 'options');
            wp_cache_delete('notoptions', 'options');
            // Longer than the longest HTTP timeout of makeRequest().
            if(live_weather_station_acquire_lock($lock, 180)) return true;
        }
        return false;
    }

    /**
    * Make an OAuth2.0 Request.
    *
    * Automatically append "access_token" in query parameters
    *
    * @param $path
    *   The target path, relative to base_path/service_uri
    * @param $method
    *   (optional) The HTTP method (default 'GET').
    * @param $params
    *   (optional The GET/POST parameters.
    *
    * @return
    *   The JSON decoded response object.
    *
    * @throws OAuth2Exception
    */
    protected function makeOAuth2Request($path, $method = 'GET', $params = array(), $reget_token = true)
    {
        try
        {
            $res = $this->getAccessToken();
        }
        catch(NAApiErrorType $ex)
        {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Plugin Check: exception messages are never echoed (they are caught and logged by the plugin), and they are either fixed strings or already sanitized.
            throw new NANotLoggedErrorType($ex->getCode(), $ex->getMessage());
        }
        $params["access_token"] = $res["access_token"];
        try
        {
            $res = $this->makeRequest($path, $method, $params);
            return $res;
        }
        catch(NAApiErrorType $ex)
        {
            //Logger::notice('Authentication', 'Netatmo', null, null, null, null, $ex->getCode(), $ex->getMessage());

            if($reget_token == true)
            {
                switch($ex->getCode())
                {
                    case NARestErrorCode::INVALID_ACCESS_TOKEN:
                    case NARestErrorCode::ACCESS_TOKEN_EXPIRED:
                    case NARestErrorCode::BAD_REQUEST:
                        //Ok token has expired let's retry once
                        if($this->refresh_token)
                        {
                            try
                            {
                                $renewed = $this->renewTokens($params["access_token"]);
                            }
                            catch(\Exception $ex2)
                            {
                                // The caller pauses the collection on a rate limit: it must see it, not the expired token.
                                $limited = in_array((int)$ex2->getCode(), array(NARestErrorCode::MAX_USAGE_REACHED, 429), true);
                                throw $limited ? $ex2 : $ex;
                            }
                            if(!$renewed) throw $ex;
                            // Netatmo counts the replayed call too.
                            Quota::record('Netatmo', $method);
                        }
                        else throw $ex;

                        return $this->makeOAuth2Request($path, $method, $params, false);
                    break;
                    default:
                        throw $ex;
                }
            }
            else throw $ex;
        }
        //return $res;
    }
    /**
     * Make an API call.
     *
     * Support both OAuth2.0 or normal GET/POST API call, with relative
     * or absolute URI.
     *
     * If no valid OAuth2.0 access token found in session object, this function
     * will automatically switch as normal remote API call without "access_token"
     * parameter.
     *
     * Assume server reply in JSON object and always decode during return. If
     * you hope to issue a raw query, please use makeRequest().
     *
     * @param $path
     *   The target path, relative to base_path/service_uri or an absolute URI.
     * @param $method
     *   (optional) The HTTP method (default 'GET').
     * @param $params
     *   (optional The GET/POST parameters.
     *
     * @return
     *   The JSON decoded body response object.
     *
     * @throws NAClientException
    */
    public function api($path, $method = 'GET', $params = array(), $secure = false)
    {
        if (is_array($method) && empty($params))
        {
            $params = $method;
            $method = 'GET';
        }

        // json_encode all params values that are not strings.
        foreach ($params as $key => $value)
        {
            if (!is_string($value))
            {
                $params[$key] = json_encode($value);
            }
        }
        $res = $this->makeOAuth2Request($this->getUri($path, array(), $secure), $method, $params);
        if(isset($res["time_server"])) {
            if(isset($res["body"]) && is_array($res["body"])) {
                $res["body"]["time_server"] = $res["time_server"];
            }
        }
        if(isset($res["body"])) return $res["body"];
        else return $res;
    }

    /**
     * Make a REST call to a Netatmo server that do not need access_token
     *
     * @param $path
     *   The target path, relative to base_path/service_uri or an absolute URI.
     * @param $method
     *   (optional) The HTTP method (default 'GET').
     * @param $params
     *   (optional The GET/POST parameters.
     *
     * @return
     *   The JSON decoded response object.
     *
     * @throws NAClientException
    */
    public function noTokenApi($path, $method = 'GET', $params = array())
    {
        if (is_array($method) && empty($params))
        {
            $params = $method;
            $method = 'GET';
        }

        // json_encode all params values that are not strings.
        foreach ($params as $key => $value)
        {
            if (!is_string($value))
            {
                $params[$key] = json_encode($value);
            }
        }

        return $this->makeRequest($path, $method, $params);
    }

    static public function str_replace_once($str_pattern, $str_replacement, $string)
    {
        if (strpos($string, $str_pattern) !== false)
        {
            $occurrence = strpos($string, $str_pattern);
            return substr_replace($string, $str_replacement, strpos($string, $str_pattern), strlen($str_pattern));
        }
        return $string;
    }

    /**
    * Since $_SERVER['REQUEST_URI'] is only available on Apache, we
    * generate an equivalent using other environment variables.
    */
    function getRequestUri()
    {
        if (isset($_SERVER['REQUEST_URI'])) {
            // Plugin Check: the server value is now sanitized.
            $uri = esc_url_raw(wp_unslash($_SERVER['REQUEST_URI']));
        }
        else {
            // Plugin Check: every server value is now unslashed and sanitized, and checked with isset().
            $script_name = isset($_SERVER['SCRIPT_NAME']) ? sanitize_text_field(wp_unslash($_SERVER['SCRIPT_NAME'])) : '';
            if (isset($_SERVER['argv'][0])) {
                $uri = $script_name . '?' . sanitize_text_field(wp_unslash($_SERVER['argv'][0]));
            }
            elseif (isset($_SERVER['QUERY_STRING'])) {
                $uri = $script_name . '?' . sanitize_text_field(wp_unslash($_SERVER['QUERY_STRING']));
            }
            else {
                $uri = $script_name;
            }
        }
        // Prevent multiple slashes to avoid cross site requests via the Form API.
        $uri = '/' . ltrim($uri, '/');

        return $uri;
    }

  /**
   * Returns the Current URL.
   *
   * @return
   *   The current URL.
   */
    protected function getCurrentUri()
    {
        // The host comes from the site configuration, never from the (spoofable) Host header.
        $home = wp_parse_url(home_url());
        $protocol = (isset($home['scheme']) && $home['scheme'] === 'https') ? 'https://' : 'http://';
        $host = isset($home['host']) ? $home['host'] : '';
        if (isset($home['port'])) {
            $host .= ':' . $home['port'];
        }
        $current_uri = $protocol . $host . $this->getRequestUri();
        $parts = wp_parse_url($current_uri); // Plugin Check: wp_parse_url() instead of parse_url().

        $query = '';
        if (!empty($parts['query'])) {
          $params = array();
          parse_str($parts['query'], $params);
          $params = array_filter($params);
          if (!empty($params)) {
            $query = '?' . http_build_query($params, '', '&');
          }
        }

        // Use port if non default.
        $port = isset($parts['port']) && !isset($home['port']) &&
          (($protocol === 'http://' && $parts['port'] !== 80) || ($protocol === 'https://' && $parts['port'] !== 443))
          ? ':' . $parts['port'] : '';

        // Rebuild.
        return $protocol . $parts['host'] . $port . $parts['path'] . $query;
    }

    /**
     * Returns the Current URL.
     *
     * @return
     *   The current URL.
    */
    protected function getRedirectUri()
    {
        $redirect_uri = $this->getVariable("redirect_uri");
        if(!empty($redirect_uri)) return $redirect_uri;
        else return $this->getCurrentUri();
    }

    /**
    * Build the URL for given path and parameters.
    *
    * @param $path
    *   (optional) The path.
    * @param $params
    *   (optional) The query parameters in associative array.
    *
    * @return
    *   The URL for the given parameters.
    */
    protected function getUri($path = '', $params = array(), $secure = false)
    {
        $url = $this->getVariable('services_uri') ? $this->getVariable('services_uri') : $this->getVariable('base_uri');
        if($secure == true)
        {
            $url = self::str_replace_once("http", "https", $url);
        }
        if(!empty($path))
            if (substr($path, 0, 4) == "http")
            {
                // An absolute url is only accepted on the Netatmo backend: the bearer token must not go elsewhere.
                $host = wp_parse_url($path, PHP_URL_HOST);
                if (!is_string($host) || ($host !== 'api.netatmo.com' && substr($host, -12) !== '.netatmo.com') || substr($path, 0, 8) !== 'https://')
                    throw new NAInternalErrorType('Invalid endpoint');
                $url = $path;
            }
            else
                $url = rtrim($url, '/') . '/' . ltrim($path, '/');

        if (!empty($params))
            $url .= '?' . http_build_query($params, '', '&');

        return $url;
    }

    public function getPartnerDevices()
    {
        return $this->api("partnerdevices", "POST");
    }

    /**
    * @param string url : webhook url
    * @param string app_type : type of webhook
    * @brief register a webhook notification sent to your app for the current user
    */
    protected function addWebhook($url, $app_type)
    {
        $params = array('url' => $url, 'app_type' => $app_type);
        $this->api('addwebhook', $params);
    }

    /**
    * @param string $app_type: type of webhook
    * @brief drop webhook notification for the current user
    */
    protected function dropWebhook($app_type)
    {
        $params = array('app_type' => $app_type);
        $this->api('dropwebhook', $params);
    }
}
/**
 * API Helpers.
 *
 * @package Includes\Libraries
 * @author Originally written by Fred Potter <fred.potter@netatmo.com>.
 * @author Modified by Jason Rouet <https://jasonrouet.com/>.
 * @since 3.0.0
 */
class NAApiHelper
{
    public $client;
    public $devices = array();
    public function __construct($client)
    {
        $this->client = $client;
    }
    public function api($method, $action, $params = array())
    {
        if(isset($this->client))
            return $this->client->api($method, $action, $params);
        else return NULL;
    }
    public function simplifyDeviceList($app_type = "app_station")
    {
        $this->devices = $this->client->api("devicelist", "POST", array("app_type" => $app_type));
        foreach($this->devices["devices"] as $d => $device)
        {
            $moduledetails = array();
            foreach($device["modules"] as $module)
            {
                foreach($this->devices["modules"] as $moduledetail)
                {
                    if($module == $moduledetail['_id'])
                    {
                        $moduledetails[] = $moduledetail;
                    }
                }
            }
            unset($this->devices["devices"][$d]["modules"]);
            $this->devices["devices"][$d]["modules"]=$moduledetails;
        }
        unset($this->devices["modules"]);
        return($this->devices);
    }
    public function getMeasure($device, $device_type, $date_begin, $module=null, $module_type = null)
    {
        $params = array("scale" => "max", "date_begin" => $date_begin, "date_end" => $date_begin+5*60, "device_id" => $device);
        $result = array();
        if(!is_null($module))
        {
            switch($module_type)
            {
                case "NAModule1":
                    $params["type"] = "Temperature,Humidity";
                break;
                case "NAModule4":
                    $params["type"] = "Temperature,CO2,Humidity";
                break;
                case "NAModule3":
                    $params["type"] = "Rain";
                break;
            }

            $params["module_id"] = $module;
        }
        else
        {
            switch($device_type)
            {
                case "NAMain":
                    $params["type"] = "Temperature,CO2,Humidity,Pressure,Noise";
                break;
                case "NAPlug":
                    $params["type"] = "Temperature,Sp_Temperature,BoilerOn,BoilerOff";
            }
        }
        $types = explode(",", $params["type"]);
        if($types === FALSE)
        {
            $types = array($params["type"]);
        }
        $meas = $this->client->api("getmeasure", "POST", $params);
        if(isset($meas[0]))
        {
            $result['time'] = $meas[0]['beg_time'];
            foreach($meas[0]['value'][0] as $key => $val)
            {
                $result[$types[$key]] = $val;
            }
        }
        return($result);

    }
    public function getLastMeasures()
    {
        $results = array();
        foreach ($this->devices["devices"] as $device)
        {
            $result = array();
            if(isset($device["station_name"])) $result["station_name"] = $device["station_name"];
            if(isset($device["modules"][0])) $result["modules"][0]["module_name"] = $device["module_name"];
            $result["modules"][0] = array_merge($result["modules"][0], $device["dashboard_data"]);
            foreach ($device["modules"] as $module)
            {
                $addmodule = array();
                if(isset($module["module_name"])) $addmodule["module_name"] = $module["module_name"];
                $addmodule = array_merge($addmodule, $module["dashboard_data"]);
                $result["modules"][] = $addmodule;
            }
            $results[] = $result;
        }
        return($results);
    }
    public function getAllMeasures($date_begin)
    {
        $results = array();
        foreach ($this->devices["devices"] as $device)
        {
            $result = array();
            if(isset($device["station_name"])) $result["station_name"] = $device["station_name"];
            if(isset($device["modules"][0])) $result["modules"][0]["module_name"] = $device["module_name"];
            $result["modules"][0] = array_merge($result["modules"][0], $this->getMeasure($device["_id"], $device["type"], $date_begin));
            foreach ($device["modules"] as $module)
            {
                $addmodule = array();
                if(isset($module["module_name"])) $addmodule["module_name"] = $module["module_name"];
                $addmodule = array_merge($addmodule, $this->getMeasure($device["_id"], $device["type"], $date_begin, $module["_id"], $module["type"]));
                $result["modules"][] = $addmodule;
            }
            $results[] = $result;
        }
        return($results);
    }
}
?>
