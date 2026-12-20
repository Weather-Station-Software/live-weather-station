<?php

namespace WeatherStation\UI\ListTable;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only display filters of the exported files list (sorting and limit): nothing is modified.

use WeatherStation\System\Logs\Logger;
use WeatherStation\Data\Output;
use WeatherStation\System\Storage\Manager as FS;

/**
 * Files list table for Weather Station plugin.
 *
 * @package Includes\Classes
 * @author WordPress
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.7.0
 */
class File extends Base {

    use Output;

    private $limit = 25;

    public function __construct(){
        parent::__construct(array('singular' => 'file', 'plural' => 'files', 'ajax' => true));
    }

    protected function column_default($item, $column_name){
        return esc_html($item[$column_name]);
    }

    protected function column_station($item){
        $result = $this->output_iconic_filetype($item['ext'], 'style="color:#999"', 'fa-lg fa-fw') . '&nbsp;&nbsp;';
        $result .= esc_html($item['station']) . ' - ' . esc_html($item['std_size']);
        $result .= '<br /><span style="color:silver">' . esc_html($this->get_extension_description($item['ext'])) . '</span>';
        return $result;
    }

    protected function column_state($item){
        $actions = array();
        if ($item['state'] === 'none') {
            if ($item['ext'] !== 'ukn') {
                $result = esc_html__('Ready', 'live-weather-station');
                $actions[] = '<a href="' . esc_url(add_query_arg('inline', '1', $item['url'])) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('View file', 'live-weather-station').'</a>';
                $actions[] = '<a href="' . esc_url($item['url']) . '" download>' . esc_html__('Download file', 'live-weather-station').'</a>';
                if ($item['ext'] == 'wsconf.json') {
                    $actions[] = '<a href="' . esc_url(live_weather_station_get_admin_page_url('lws-files', 'form', 'import', 'configuration', false, null, $item['uuid'])) . '">' . esc_html__('Import configuration', 'live-weather-station').'</a>';
                }
            }
            else {
                $result = esc_html__('Ready', 'live-weather-station');
            }
        }
        else {
            $result = esc_html__('In progress…', 'live-weather-station') . ' ' . esc_html($item['progress']) . '%';
        }
        return sprintf('%1$s %2$s', $result, $this->row_actions($actions));
    }

    /*protected function column_from($item){
        return $item['from'];
    }*/

    protected function column_to($item){
        if ($item['ext'] !== 'ukn' && $item['ext'] !== 'wsconf.json') {
            $result = esc_html($item['to']);
        }
        else {
            $result = '';
        }
        return $result;
    }

    protected function column_date($item){
        $result = wp_date(get_option('date_format'), (int)$item['date']);
        $result .='<br /><span style="color:silver">' . $this->get_time_diff_from_utc($item['date']) . '</span>';
        return $result;
    }

    public function get_columns(){
        $columns = array(
            'station' => __('Element', 'live-weather-station'),
            'state' => __('State', 'live-weather-station'),
            'from' => __('From', 'live-weather-station'),
            'to' => __('To', 'live-weather-station'),
            'date' => __('Freshness', 'live-weather-station'));
        return $columns;
    }

    protected function get_hidden_columns() {
        return array();
    }

    public function usort_reorder($a,$b){
        $orderby = (!empty($_REQUEST['orderby'])) ? sanitize_key(wp_unslash($_REQUEST['orderby'])) : 'date';
        if (!array_key_exists($orderby, $a)) {
            $orderby = 'date';
        }
        $order = (!empty($_REQUEST['order']) && strtolower(sanitize_key(wp_unslash($_REQUEST['order']))) === 'asc') ? 'asc' : 'desc';
        if ($orderby === 'date') {
            $result = (int)$a[$orderby] <=> (int)$b[$orderby];
        }
        else {
            $result = strnatcasecmp((string)$a[$orderby], (string)$b[$orderby]);
        }
        return ($order==='asc') ? $result : -$result;
    }

    protected function get_sortable_columns() {
        $sortable_columns = array('station' => array('station',false), 'date' => array('date',true), 'from' => array('from',false), 'to' => array('to',false));
        return $sortable_columns;
    }

    public function get_bulk_actions() {
        return array();
    }

    protected function init_values() {
        if (isset($_GET['limit'])) {
            $this->limit = intval(sanitize_text_field(wp_unslash($_GET['limit'])));
            if (!in_array($this->limit, [25, 50, 100, 250, 500], true)) {
                $this->limit = 25;
            }
        }
    }

    public function prepare_items() {
        $this->init_values();
        $columns = $this->get_columns();
        $hidden = $this->get_hidden_columns();
        $sortable = $this->get_sortable_columns();
        $this->_column_headers = array($columns, $hidden, $sortable);
        $data = $this->add_status(FS::extended_list_dir((bool)get_option('live_weather_station_only_valid_files')));
        usort($data, array($this, 'usort_reorder'));
        $current_page = $this->get_pagenum();
        $total_items = count($data);
        $data = array_slice($data,(($current_page-1)*$this->limit),$this->limit);
        $this->items = $data;
        $this->set_pagination_args(array('total_items' => $total_items, 'per_page' => $this->limit, 'total_pages' => ceil($total_items/$this->limit)));
    }

    public function get_views() {
        return array();
    }

    public function extra_tablenav($which) {
        $list = $this;
        $args = compact('list');
        if ($which == 'bottom'){
            include(LIVE_WEATHER_STATION_ADMIN_DIR.'partials/ListTableFilesBottom.php');
        }
    }

    public function get_line_number_select() {
        $_disp = [25, 50, 100, 250, 500];
        $result = array();
        foreach ($_disp as $d) {
            $l = array();
            $l['value'] = $d;
            $l['text'] = sprintf(/* translators: %d: Number of lines displayed per page. */ __('Show %d lines per page', 'live-weather-station'), $d);
            $l['selected'] = ($d == $this->limit ? 'selected="selected" ' : '');
            $result[] = $l;
        }
        return $result;
    }

    // SPECIFIC METHODS FOR RENDERING

    private function add_status($data) {
        $processes = self::get_status_for_active_background_processes();
        foreach ($data as &$file) {
            if (array_key_exists($file['uuid'], $processes)) {
                $file['state'] = $processes[$file['uuid']]['state'];
                $file['progress'] = $processes[$file['uuid']]['progress'];
            }
        }
        return $data;
    }



}