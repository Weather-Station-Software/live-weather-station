<?php

namespace WeatherStation\Process;
use WeatherStation\System\Notifications\Notifier;
use WeatherStation\System\Cache\Cache;
use WeatherStation\System\Quota\Quota;
use WeatherStation\System\Schedules\Watchdog;
use WeatherStation\System\Logs\Logger;
use WeatherStation\DB\Storage;
use WeatherStation\System\Schedules\Handling as Schedules;
use WeatherStation\System\Data\Data;

/**
 * The base class of process.
 *
 * @package Includes\Process
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.6.0
 */
abstract class Process {

    use Schedules, Storage;

    protected $class = 'WeatherStation\Process';
    protected $state = 'init';
    protected $params = array();
    protected $timestamp = '0000-00-00 00:00:00';
    protected $exectime = 0;
    protected $pass = 0;
    protected $progress = 0;
    protected $silent = false;

    private $chrono = 0.0;
    protected $uuid = null;
    protected $bp_facility = 'Background Process';
    protected $bp_service = null;

    protected $state_init = 'init';
    protected $state_pause = 'pause';
    protected $state_schedule = 'schedule';
    protected $state_running = 'running';
    protected $state_unneeded = 'unneeded';
    protected $state_end = 'end';



    /**
     * Initialize the class and set its properties.
     *
     * @param string $class The class of the process.
     * @param array $params The parameters of the process.
     * @param string $state The state of the process.
     * @param string $timestamp The timestamp of the last state change of the process.
     * @param int $exectime The execution time of the process so far.
     * @since 3.6.0
     */
    protected function init($class='WeatherStation\Process', $params=array(), $state='init', $timestamp='0000-00-00 00:00:00', $exectime=0) {
        $this->class = $class;
        $this->state = $state;
        $this->params = $params;
        $this->timestamp = $timestamp;
        $this->exectime = $exectime;
    }

    /**
     * Change the state of the process.
     *
     * @param string $new_state The new state to set.
     * @since 3.6.0
     */
    protected function change_state($new_state='init') {
        $this->state = $new_state;
        $this->timestamp = gmdate('Y-m-d H:i:s');
        if ($new_state === $this->state_end) {
            $this->set_progress(100);
            Cache::reset();
        }
    }

    /**
     * Change the state of the process.
     *
     * @param integer $value The new progress value.
     * @since 3.6.0
     */
    protected function set_progress($value) {
        $this->progress = (int)round($value);
    }

    /**
     * Generates a v4 UUID.
     *
     * @return string A v4 UUID.
     * @since 3.7.0
     */
    protected function generate_v4_uuid() {
        return wp_generate_uuid4();
    }

    /**
     * Get the meta UUID of the process.
     *
     * @return string The meta UUID of the process.
     * @since 3.6.0
     */
    protected function meta_uuid() {
        if (!isset($this->uuid)) {
            $this->uuid = $this->uuid();
        }
        return $this->uuid;
    }

    /**
     * Get the UUID of the process.
     *
     * @return string The UUID of the process.
     * @since 3.6.0
     */
    protected abstract function uuid();

    /**
     * Get the execution mode of the process.
     * Can be :
     *   - pause: can be restarted in the same cycle
     *   - schedule: must wait next cycle to be restarted
     *
     * @return string The execution mode of the process.
     * @since 3.6.0
     */
    protected abstract function execution_mode();

    /**
     * Get the name of the process.
     *
     * @param boolean $translated Optional. Indicates if the name must be translated.
     * @return string The name of the process.
     * @since 3.6.0
     */
    protected abstract function name($translated=true);

    /**
     * Get the description of the process.
     *
     * @return string The description of the process.
     * @since 3.6.0
     */
    protected abstract function description();

    /**
     * Get the message for end of process.
     *
     * @return string The message to send.
     * @since 3.6.0
     */
    protected abstract function message();

    /**
     * Get the url of the process doc.
     *
     * @return string The url of the process doc.
     * @since 3.6.0
     */
    protected function url() {
        return 'https://weather.station.software/handbook/background-processes/' . sanitize_title($this->name(false)) . '/';
    }

    /**
     * Get the full url of the process doc as html A tag.
     *
     * @return string The full url of the process doc as html A tag.
     * @since 3.6.0
     */
    protected function full_url() {
        $target = '';
        if ((bool)get_option('live_weather_station_redirect_external_links')) {
            $target = ' target="_blank" rel="noopener noreferrer" ';
        }
        return '<a href="' . esc_url($this->url()) . '"' . $target . '>' . __('see details', 'live-weather-station') . '</a>';
    }

    /**
     * Set the notification for init.
     *
     * @since 3.6.0
     */
    protected function init_notification() {
        /* translators: %s: name of the background process */
        $s = sprintf(__('A background process named <em>%s</em> has been launched.', 'live-weather-station'), $this->name());
        $s .= ' ' . __('This process may take from minutes to days.', 'live-weather-station');
        $s .= ' ' . __('It will not interfere with the operation of your server and you will be notified by email of the end of treatment.', 'live-weather-station');
        Notifier::warning($this->name(), $this->url(), $s);
    }

    /**
     * Set the notification for end.
     *
     * @since 3.6.0
     */
    protected function end_notification() {
        /* translators: %s: name of the background process */
        $s = sprintf(__('The background process named <em>%s</em> has completed successfully.', 'live-weather-station'), $this->name());
        Notifier::info($this->name(), $this->url(), $s, true);
    }

    /**
     * Set the notification on error.
     *
     * @since 3.7.0
     */
    protected function error_notification() {
        /* translators: %s: name of the background process */
        $s = sprintf(__('The background process named <em>%s</em> has NOT completed successfully.', 'live-weather-station'), $this->name());
        Notifier::error($this->name(), $this->url(), $s, true);
    }

    /**
     * Get the priority of the process.
     *
     * @return int The priority of the process.
     * @since 3.6.0
     */
    protected abstract function priority();

    /**
     * Verify if process is needed.
     *
     * @return boolean True if the process is needed. False otherwise.
     * @since 3.6.0
     */
    protected abstract function is_needed();

    /**
     * Verify if process is terminated.
     *
     * @return boolean True if the process is terminated. False otherwise.
     * @since 3.6.0
     */
    protected abstract function is_terminated();

    /**
     * Verify if process is in error.
     *
     * @return boolean True if the process is is in error. False otherwise.
     * @since 3.7.0
     */
    protected abstract function is_in_error();

    /**
     * Get the process row.
     *
     * @return array The process row.
     * @since 3.6.0
     */
    private function _get() {
        global $wpdb;
        $table = $wpdb->prefix . self::live_weather_station_background_process_table();
        $sql = $wpdb->prepare("SELECT * FROM " . $table . " WHERE `uuid`=%s;", $this->meta_uuid()); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- table name is $wpdb->prefix plus the constant name returned by live_weather_station_background_process_table(), the uuid value is prepared
        return $wpdb->get_results($sql, ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- query prepared above, custom plugin table live_weather_station_background_process: the process state must be read live
    }

    /**
     * Verify if process is already registered.
     *
     * @return boolean True if the process is already registered. False otherwise.
     * @since 3.6.0
     */
    private function is_already_registered() {
        return count($this->_get()) === 1;
    }

    /**
     * Register the process.
     *
     * @param array $args The args to pass to the instance.
     * @since 3.6.0
     */
    public function register($args=array()) {
        $class = new \ReflectionClass(get_class($this));
        $this->init($class->getShortName(), $args);
        if (!$this->is_already_registered()) {
            $is_needed = $this->is_needed();
            $this->change_state($is_needed?$this->state_init:$this->state_unneeded);
            if ($is_needed) {
                $this->init_core();
                if (!$this->silent) {
                    $this->init_notification();
                }
                if ($this->is_terminated()) {
                    $this->change_state($this->state_end);
                    if ($this->is_in_error()) {
                        $this->send_error_on_process();
                    }
                    else {
                        $this->send_end_of_process();
                    }
                }
            }
            $this->save();
        }
    }

    /**
     * Send a message and a notification when process is successfully finished.
     *
     * @since 3.6.0
     */
    public function send_end_of_process() {
        $detail = $this->message();
        $to = get_bloginfo('admin_email');
        $subject = __('End of the background process:', 'live-weather-station') . ' ' . $this->name();
        $message = __('Hello!', 'live-weather-station') . "\r\n" . "\r\n";
        /* translators: 1: name of this plugin, 2: name of the background process */
        $message .= sprintf(__('%1$s informs you that the background process named "%2$s" has completed successfully.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME, $this->name()) . "\r\n" . "\r\n";
        if ($detail !== '') {
            $message .= $detail . "\r\n" . "\r\n";
        }
        $message .= __('Have a nice day.', 'live-weather-station') . "\r\n" . "\r\n";
        $message .= '- - - - - - - - - - - - - - - - - - - - - - -' . "\r\n";
        $message .= __('Name:', 'live-weather-station') . ' ' . $this->name() . "\r\n" ;
        $message .= __('Description:', 'live-weather-station') . ' ' . $this->description() . "\r\n" ;
        $message .= __('More information:', 'live-weather-station') . ' ' . $this->url() . "\r\n" ;
        $this->send_mail($to, $subject, $message);
        if (!$this->silent) {
            $this->end_notification();
        }
    }

    /**
     * Send a mail from the process, unless it is silent, and log the real outcome.
     *
     * @param string $to The recipient.
     * @param string $subject The subject.
     * @param string $message The body.
     * @since 4.0.0
     */
    private function send_mail($to, $subject, $message) {
        if ($this->silent || !function_exists('wp_mail')) {
            return;
        }
        try {
            if (wp_mail($to, $subject, $message)) {
                Logger::debug($this->bp_facility, $this->bp_service, null, null, null, null, 0, 'Mail sent from background process {' . $this->meta_uuid() . '}.');
            }
            else {
                Logger::warning($this->bp_facility, $this->bp_service, null, null, null, null, 999, 'Unable to send mail from background process {' . $this->meta_uuid() . '}.');
            }
        }
        catch (\Throwable $ex) {
            Logger::error($this->bp_facility, $this->bp_service, null, null, null, null, 999, 'Unable to send mail from background process {' . $this->meta_uuid() . '}. Message: ' . $ex->getMessage());
        }
    }

    /**
     * Send a message and a notification when process is not successfully finished.
     *
     * @since 3.7.0
     */
    public function send_error_on_process() {
        $detail = $this->message();
        $to = get_bloginfo('admin_email');
        $subject = __('Error of the background process:', 'live-weather-station') . ' ' . $this->name();
        $message = __('Hello!', 'live-weather-station') . "\r\n" . "\r\n";
        /* translators: 1: name of this plugin, 2: name of the background process */
        $message .= sprintf(__('%1$s informs you that the background process named "%2$s" has NOT completed successfully.', 'live-weather-station'), LIVE_WEATHER_STATION_PLUGIN_NAME, $this->name()) . "\r\n" . "\r\n";
        if ($detail !== '') {
            $message .= $detail . "\r\n" . "\r\n";
        }
        $message .= __('Have a nice day.', 'live-weather-station') . "\r\n" . "\r\n";
        $message .= '- - - - - - - - - - - - - - - - - - - - - - -' . "\r\n";
        $message .= __('Name:', 'live-weather-station') . ' ' . $this->name() . "\r\n" ;
        $message .= __('Description:', 'live-weather-station') . ' ' . $this->description() . "\r\n" ;
        $message .= __('More information:', 'live-weather-station') . ' ' . $this->url() . "\r\n" ;
        $this->send_mail($to, $subject, $message);
        if (!$this->silent) {
            $this->error_notification();
        }
    }

    /**
     * Init the process core.
     *
     * @since 3.6.0
     */
    protected abstract function init_core();

    /**
     * Run the process core.
     *
     * @since 3.6.0
     */
    protected abstract function run_core();

    /**
     * Load the process details.
     *
     * @throws \Exception
     * @since 3.6.0
     */
    protected function load() {
        $row = $this->_get();
        if (count($row) !== 1) {
            throw new \Exception('Database contains inconsistent data');
        }
        else {
            $this->class = $row[0]['class'];
            $this->state = $row[0]['state'];
            $this->timestamp = $row[0]['timestamp'];
            $this->params = unserialize($row[0]['params'], ['allowed_classes' => false]);
            $this->exectime = $row[0]['exec_time'];
            $this->pass = $row[0]['pass'];
            $this->progress = $row[0]['progress'];
        }
    }

    /**
     * Save the process details.
     *
     * @since 3.6.0
     */
    protected function save() {
        $row = array();
        $row['uuid'] = $this->meta_uuid();
        $row['priority'] = $this->priority();
        $row['class'] = $this->class;
        $row['name'] = $this->name();
        $row['description'] = $this->description();
        $row['state'] = $this->state;
        $row['timestamp'] = $this->timestamp;
        $row['params'] = serialize($this->params);
        $row['exec_time'] = $this->exectime;
        $row['pass'] = $this->pass;
        $row['progress'] = $this->progress;
        self::insert_update_table(self::live_weather_station_background_process_table(), $row);
        Cache::invalidate_backend(Cache::$db_bg_processes);
    }

    /**
     * Run the process wrapper.
     *
     * @param boolean $count_as_pass Optional. It's a full pass!
     * @param string $uuid Optional. The UUID (in case it is a self generated uuid).
     * @since 3.6.0
     */
    public function run($count_as_pass=true, $uuid=null) {
        $this->uuid = $uuid;
        try {
            $this->chrono = microtime(true);
            $this->load();
            $this->change_state($this->state_running);
            $this->save();
            $this->run_core();
            if ($this->is_terminated()) {
                $this->change_state($this->state_end);
                if ($this->is_in_error()) {
                    $this->send_error_on_process();
                }
                else {
                    $this->send_end_of_process();
                }
            }
            else {
                $this->change_state($this->execution_mode());
            }
            $this->chrono = microtime(true) - $this->chrono;
            $this->exectime += (int)round($this->chrono, 0);
            if ($count_as_pass) {
                $this->pass += 1;
            }
            $this->save();
            Logger::notice($this->bp_facility, $this->bp_service, null, null, null, null, 0, 'Background process {' . $this->meta_uuid() . '} properly executed.');
        }
        catch (\Throwable $ex) {
            // An Error (TypeError, DivisionByZeroError...) must not leave the process "running" forever.
            $this->change_state($this->execution_mode());
            try {
                $this->save();
            }
            catch (\Throwable $ex2) {
                // The state could not be saved: it is rewritten at the next run, the original error is logged below.
            }
            Logger::error($this->bp_facility, $this->bp_service, null, null, null, null, 999, 'Unable to run background process {' . $this->meta_uuid() . '}. Message: ' . $ex->getMessage());
        }
    }

}