<?php

namespace WeatherStation\UI\ListTable;

if (!defined('ABSPATH')) {
    exit;
}

use WeatherStation\System\Plugin\Core as Options;

if (!class_exists('WP_List_Table')) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Color schemes list table for Weather Station plugin.
 *
 * @author WordPress
 * @since 3.6.0
 */
class ColorSchemes extends \WP_List_Table {

    public function __construct(){
        parent::__construct(array('singular' => 'palette', 'plural' => 'palettes', 'ajax' => true));
    }

    protected function column_default($item, $column_name){
        return esc_html($item[$column_name]);
    }

    protected function column_colors($item){
        $s = '';
        foreach ($item['colors'] as $color) {
            $s .= '<i aria-hidden="true" class="' . LIVE_WEATHER_STATION_FAS . ' fa-lg fa-fw fa-circle" style="color:#' . preg_replace('/[^0-9A-Fa-f]/', '', $color) . '"></i>';
        }
        return $s;
    }

    protected function column_name($item){
        $actions['edit'] = sprintf('<a href="%s">'.esc_html__('Modify', 'live-weather-station').'</a>', esc_url(add_query_arg(array('page' => 'lws-settings', 'action' => 'form', 'tab' => 'edit', 'service' => 'palette', 'id' => $item['id']), admin_url('admin.php'))));
        $actions['reset'] = sprintf('<a href="%s">'.esc_html__('Reset', 'live-weather-station').'</a>', esc_url(wp_nonce_url(add_query_arg(array('page' => 'lws-settings', 'action' => 'reset-cschemes', 'tab' => 'styles', 'id' => $item['id']), admin_url('admin.php')), 'reset-cschemes')));
        return '<i aria-hidden="true" style="color:#999" class="' . LIVE_WEATHER_STATION_FAS . ' fa-lg fa-fw fa-palette"></i>&nbsp;' . esc_html($item['name']) . $this->row_actions($actions);
    }

    public function get_columns(){
        $columns = array('name' => __('Name', 'live-weather-station'), 'colors' => __('Colors', 'live-weather-station'));
        return $columns;
    }

    protected function get_hidden_columns() {
        return array();
    }

    protected function get_sortable_columns() {
        return array();
    }

    public function get_bulk_actions() {
        return array();
    }

    public function prepare_items(){
        $columns = $this->get_columns();
        $hidden = $this->get_hidden_columns();
        $sortable = $this->get_sortable_columns();
        $this->_column_headers = array($columns, $hidden, $sortable);
        $data = array();
        foreach (Options::get_cschemes() as $key=>$palette) {
            $a = array();
            $a['id'] = $key;
            $a['name'] = $palette['name'];
            $a['colors'] = $palette['colors'];
            $data[] = $a;
        }
        $this->items = $data;
        $this->set_pagination_args(array('total_items' => count($this->items), 'per_page' => max(1, count($this->items))));
    }
}