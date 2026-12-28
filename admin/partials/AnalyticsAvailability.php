<?php
/**
 * The availability of the remote services (calls, failures and their origin) over the last 24 hours and 7 days.
 *
 * @package Admin\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 4.0.0
 */

use WeatherStation\System\Availability\Availability;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included from a function scope: its variables are local.
if ( ! current_user_can( live_weather_station_manage_capability() ) ) {
	wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'live-weather-station' ), '', array( 'response' => 403 ) );
}

$services = Availability::get_summary();
$origins  = array(
	Availability::KIND_REMOTE => __( 'The failures come from the remote service or the network (server errors, timeouts, DNS).', 'live-weather-station' ),
	Availability::KIND_CONFIG => __( 'The failures come from the site configuration (credentials, rights or quota).', 'live-weather-station' ),
	Availability::KIND_OTHER  => __( 'The remote service rejects the requests (client errors): check the station settings.', 'live-weather-station' ),
);
$format_time = static function ( $utc ) {
	if ( empty( $utc ) ) {
		return esc_html__( 'none', 'live-weather-station' );
	}
	$ts = strtotime( $utc . ' UTC' );
	return esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $ts ) );
};
$format_rate = static function ( $counters ) {
	$rate = Availability::get_success_rate( $counters );
	return ( null === $rate ) ? esc_html__( 'n/a', 'live-weather-station' ) : esc_html( $rate . ' %' );
};
?>

<div style="padding:20px;">
	<h2><?php esc_html_e( 'Remote services availability', 'live-weather-station' ); ?></h2>
	<p><?php esc_html_e( 'Every request sent by the plugin to a remote weather service is counted here, to help you tell whether a problem comes from the plugin, the remote service or the configuration of your site. Counters are kept for seven days.', 'live-weather-station' ); ?></p>
	<?php if ( 0 === count( $services ) ) { ?>
		<p><em><?php esc_html_e( 'No request to a remote service has been recorded yet.', 'live-weather-station' ); ?></em></p>
	<?php } else { ?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Service', 'live-weather-station' ); ?></th>
					<th><?php esc_html_e( 'Calls', 'live-weather-station' ); ?> (<?php esc_html_e( '24 hours', 'live-weather-station' ); ?>)</th>
					<th><?php esc_html_e( 'Failures', 'live-weather-station' ); ?> (<?php esc_html_e( '24 hours', 'live-weather-station' ); ?>)</th>
					<th><?php esc_html_e( 'Success', 'live-weather-station' ); ?> (<?php esc_html_e( '24 hours', 'live-weather-station' ); ?>)</th>
					<th><?php esc_html_e( 'Calls', 'live-weather-station' ); ?> (<?php esc_html_e( '7 days', 'live-weather-station' ); ?>)</th>
					<th><?php esc_html_e( 'Failures', 'live-weather-station' ); ?> (<?php esc_html_e( '7 days', 'live-weather-station' ); ?>)</th>
					<th><?php esc_html_e( 'Success', 'live-weather-station' ); ?> (<?php esc_html_e( '7 days', 'live-weather-station' ); ?>)</th>
					<th><?php esc_html_e( 'Last success', 'live-weather-station' ); ?></th>
					<th><?php esc_html_e( 'Last error', 'live-weather-station' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( $services as $name => $data ) { ?>
				<tr>
					<td><strong><?php echo esc_html( $name ); ?></strong></td>
					<td><?php echo esc_html( (string) $data['24h']['calls'] ); ?></td>
					<td><?php echo esc_html( (string) $data['24h']['failures'] ); ?></td>
					<td><?php echo $format_rate( $data['24h'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure ?></td>
					<td><?php echo esc_html( (string) $data['7d']['calls'] ); ?></td>
					<td><?php echo esc_html( (string) $data['7d']['failures'] ); ?></td>
					<td><?php echo $format_rate( $data['7d'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure ?></td>
					<td><?php echo $format_time( $data['last_success'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure ?></td>
					<td>
						<?php if ( null === $data['last_error'] ) { ?>
							<?php esc_html_e( 'none', 'live-weather-station' ); ?>
						<?php } else { ?>
							<?php echo $format_time( $data['last_error']['time'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the closure ?><br/>
							<code><?php echo esc_html( $data['last_error']['code'] ); ?></code> <?php echo esc_html( $data['last_error']['message'] ); ?>
						<?php } ?>
					</td>
				</tr>
				<tr>
					<td colspan="9">
						<em>
						<?php
						if ( '' === $data['origin'] ) {
							esc_html_e( 'No failure in the last 7 days.', 'live-weather-station' );
						} else {
							echo esc_html( $origins[ $data['origin'] ] );
						}
						?>
						</em>
					</td>
				</tr>
			<?php } ?>
			</tbody>
		</table>
		<p><em><?php esc_html_e( 'An answer received with an error message inside a successful HTTP response is counted as a success.', 'live-weather-station' ); ?></em></p>
	<?php } ?>
</div>
