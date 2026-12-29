<?php

namespace WeatherStation\UI\ListTable;

if (!defined('ABSPATH')) {
    exit;
}

use WeatherStation\Data\Output;
use WeatherStation\System\Schedules\Handling as Schedule;
use WeatherStation\System\Analytics\Performance;

if (!class_exists('WP_List_Table')) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Scheduled tasks list table for Weather Station plugin.
 *
 * @author WordPress
 * @since 3.2.0
 */
class Tasks extends \WP_List_Table {

    use RowActions;
    use Schedule;

    private $schedules_description = array();
    private $schedules_performance = array();
    private $ts_none = 999999999999;

    public function __construct(){
        parent::__construct(array('singular' => 'scheduled task', 'plural' => 'scheduled tasks', 'ajax' => true));
    }

    protected function column_default($item, $column_name){
        return esc_html($item[$column_name]);
    }

    private function get_icon($pool, $cron) {
        $result = '';
        switch ($pool) {
            case 'system' :
                $result = '<i style="color:#999" class="' . LIVE_WEATHER_STATION_FAS . ' fa-lg fa-fw fa-cog"></i>&nbsp;';
                break;
            case 'pull' :
                $result = '<i style="color:#999" class="' . LIVE_WEATHER_STATION_FAS . ' fa-lg fa-fw fa-cloud-download-alt"></i>&nbsp;';
                break;
            case 'push' :
                $result = '<i style="color:#999" class="' . LIVE_WEATHER_STATION_FAS . ' fa-lg fa-fw fa-share-alt"></i>&nbsp;';
                break;
            case 'history' :
                $result = '<i style="color:#999" class="' . LIVE_WEATHER_STATION_FAS . ' fa-lg fa-fw fa-history"></i>&nbsp;';
                break;
            default :
                $result = '<i style="color:#999" class="' . LIVE_WEATHER_STATION_FAS . ' fa-lg fa-fw fa-random"></i>&nbsp;';
                break;
        }
        if ($cron == self::$watchdog_name) {
            $result = '<i style="color:#999" class="' . LIVE_WEATHER_STATION_FAS . ' fa-lg fa-fw fa-cogs"></i>&nbsp;';
        }
        return $result;
    }

    protected function column_task($item){

        $s = $this->get_icon($item['pool'], $item['hook']) . esc_html($item['task']);
        $s .= '<br/><span style="color:silver">' . esc_html(ucfirst(sprintf(/* translators: %s: name of the pool of tasks */ __('%s pool', 'live-weather-station'), self::get_pool_name($item['pool'])) )). '</span>';
        return $s;
    }

    protected function column_frequency($item){
        $result = '<i>- ' . esc_html__('disabled task', 'live-weather-station') . ' -</i>';
        if ($item['frequency']) {
            if (array_key_exists($item['frequency'], $this->schedules_description)) {
                $result = esc_html($this->schedules_description[$item['frequency']]['display']);
            }
        }
        return $result;
    }

    protected function column_avr($item){
        $result = esc_html__('unknown', 'live-weather-station');
        if ($item['avr'] >= 0) {
            $result = (int)$item['avr'] . '&nbsp;' . esc_html__('ms', 'live-weather-station');
        }
        if (!$item['frequency'] || $item['count'] == 0) {
            $result = '-';
        }

        return $result;
    }

    protected function column_next($item){
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only sort parameter of a list table, whitelisted below (task, avr, next), no state change
        $orderby = (!empty($_REQUEST['orderby'])) ? sanitize_key($_REQUEST['orderby']) : 'next';
        if (!in_array($orderby, array('task', 'avr', 'next'), true)) {
            $orderby = 'next';
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only sort parameter of a list table, reduced to 'desc' or 'asc', no state change
        $order = (!empty($_REQUEST['order']) && strtolower(sanitize_text_field(wp_unslash($_REQUEST['order']))) === 'desc') ? 'desc' : 'asc';
        $sort = '&orderby=' . $orderby . '&order=' . $order;
        $actions = array();
        if ($item['next'] != $this->ts_none) {
            $actions['force'] = sprintf('<a href="%s">' . esc_html__('Force execution now', 'live-weather-station') . '</a>', esc_url(wp_nonce_url('?page=lws-scheduler&tab=tasks&action=cron-force&hook=' . rawurlencode($item['hook']) . $sort, 'cron-force')));
        }
        if ($item['next'] != $this->ts_none) {
            $schedules = wp_get_schedules();
            $schedule = wp_get_schedule($item['hook']);
            if ($schedule !== false && isset($schedules[$schedule]['interval']) && wp_next_scheduled($item['hook']) < $schedules[$schedule]['interval'] + time()) {
                $actions['reschedule'] = sprintf('<a href="%s">' . esc_html__('Reschedule', 'live-weather-station') . '</a>', esc_url(wp_nonce_url('?page=lws-scheduler&tab=tasks&action=cron-reschedule&hook=' . rawurlencode($item['hook']) . $sort, 'cron-reschedule')));
            }
        }
        $result = '-';
        if ($item['hook'] == self::$watchdog_name) {
            $actions = array();
            $actions['relaunch'] = '<a href="' . esc_url(wp_nonce_url('?page=lws-scheduler&tab=tasks&action=relaunch-watchdog' . $sort, 'relaunch-watchdog')) . '">' . esc_html__('Restart', 'live-weather-station') . '</a>';
        }
        if ($item['next'] != $this->ts_none) {
            $result = esc_html(ucfirst(sprintf(/* translators: %s: time left before the next run (for example 5 minutes) */ __('in %s', 'live-weather-station'), human_time_diff(time(), $item['next']))));
            $result .= $this->row_actions($actions);
        }
        return $result;
    }

    public function get_columns(){
        $columns = array('task' => __('Task', 'live-weather-station'),
                        'frequency' => __('Frequency', 'live-weather-station'),
                        'avr' => __('Average duration', 'live-weather-station'),
                        'next' => __('Next execution', 'live-weather-station'));
        return $columns;
    }

    protected function get_hidden_columns() {
        return array();
    }

    protected function get_sortable_columns() {
        $sortable_columns = array();
        $sortable_columns['task'] = array('task',false);
        $sortable_columns['avr'] = array('avr',false);
        $sortable_columns['next'] = array('next',false);
        return $sortable_columns;
    }

    public function get_bulk_actions() {
        return array();
    }

    public function usort_reorder($a,$b){
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only sort parameter of a list table, whitelisted below (task, avr, next), no state change
        $orderby = (!empty($_REQUEST['orderby'])) ? sanitize_key($_REQUEST['orderby']) : 'next';
        if (!in_array($orderby, array('task', 'avr', 'next'), true)) {
            $orderby = 'next';
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only sort parameter of a list table, reduced to 'desc' or 'asc', no state change
        $order = (!empty($_REQUEST['order']) && strtolower(sanitize_text_field(wp_unslash($_REQUEST['order']))) === 'desc') ? 'desc' : 'asc';
        if ($orderby === 'avr') {
            $result = $a[$orderby] - $b[$orderby];
        }
        else {
            $result = strcmp(strtolower($a[$orderby]), strtolower($b[$orderby]));
        }
        return ($order==='asc') ? $result : -$result;
    }

    public function prepare_items()
    {
        $this->schedules_description = wp_get_schedules();
        $perf = Performance::get_cron_values();
        if (array_key_exists('raw', $perf)) {
            $this->schedules_performance = $perf['raw'];
        }
        $columns = $this->get_columns();
        $hidden = $this->get_hidden_columns();
        $sortable = $this->get_sortable_columns();
        $this->_column_headers = array($columns, $hidden, $sortable);
        $data = array();
        foreach (self::get_active_crons() as $cron) {
            $a = array();
            $a['hook'] = $cron;
            $a['task'] = self::get_cron_name($cron);
            $a['pool'] = self::get_cron_pool($cron);
            $a['frequency'] = wp_get_schedule($cron);
            $a['time'] = -1;
            $a['count'] = 0;
            if (array_key_exists($cron, $this->schedules_performance)) {
                $a['time'] = $this->schedules_performance[$cron]['time'];
                $a['count'] = $this->schedules_performance[$cron]['count'];
            }
            if ($a['count'] > 0) {
                $a['avr'] = round($a['time']/$a['count'], 0);
            }
            else {
                $a['avr'] = -1;
            }
            $a['next'] = wp_next_scheduled($cron);
            if (!$a['next']) {
                $a['next'] = $this->ts_none;
            }
            $data[] = $a;
        }
        usort($data, array($this, 'usort_reorder'));
        $this->items = $data;
        $this->set_pagination_args(array('total_items' => count($this->items), 'per_page' => max(1, count($this->items))));
    }
}