<?php
/**
 * @since 3.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div style="padding:20px;">
    <h2><?php echo esc_html__('Task durations: hourly average by pool', 'live-weather-station'); ?></h2>
    <?php echo do_shortcode('[live-weather-station-admin-analytics item="task" metric="time_by_pool"]'); ?>
</div>

<div style="padding:20px;">
    <h2><?php echo esc_html__('Executed tasks: hourly distribution by pool', 'live-weather-station'); ?></h2>
    <?php echo do_shortcode('[live-weather-station-admin-analytics item="task" metric="count_by_pool"]'); ?>
</div>

<div style="padding:20px;">
    <h2><?php echo esc_html__('Task durations: hourly average for the "collection" pool', 'live-weather-station'); ?></h2>
    <?php echo do_shortcode('[live-weather-station-admin-analytics item="task" metric="time_for_pull"]'); ?>
</div>

<div style="padding:20px;">
    <h2><?php echo esc_html__('Task durations: hourly average for the "sharing" pool', 'live-weather-station'); ?></h2>
    <?php echo do_shortcode('[live-weather-station-admin-analytics item="task" metric="time_for_push"]'); ?>
</div>

<div style="padding:20px;">
    <h2><?php echo esc_html__('Task durations: hourly average for the "system" pool', 'live-weather-station'); ?></h2>
    <?php echo do_shortcode('[live-weather-station-admin-analytics item="task" metric="time_for_system"]'); ?>
</div>

<div style="padding:20px;">
    <h2><?php echo esc_html__('Task durations: hourly average for the "history" pool', 'live-weather-station'); ?></h2>
    <?php echo do_shortcode('[live-weather-station-admin-analytics item="task" metric="time_for_history"]'); ?>
</div>