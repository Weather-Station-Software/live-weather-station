<?php
/**
 * The picture and the videos of a hidden camera are not read by a visitor, even when the request names its station only.
 */
class HiddenCameraMediaTest extends WP_UnitTestCase {

	const STATION = 'zz:00:00:00:00:07';
	const DATE    = '2026-01-01 12:00:00';

	public function set_up() {
		parent::set_up();
		global $wpdb;
		WeatherStation\System\Plugin\Activator::activate( false );
		$wpdb->insert( $wpdb->prefix . 'live_weather_station_stations', array( 'station_id' => self::STATION, 'station_name' => 'Public', 'public_access' => 1 ) );
		foreach ( array( 'NAModuleP' => 'zz:00:00:00:00:71', 'NAModuleV' => 'zz:00:00:00:00:72' ) as $type => $module ) {
			$wpdb->insert( $wpdb->prefix . 'live_weather_station_module_detail', array( 'device_id' => self::STATION, 'module_id' => $module, 'module_type' => $type, 'module_name' => 'Camera', 'hidden' => 1 ) );
			$wpdb->insert( $wpdb->prefix . 'live_weather_station_medias', array( 'timestamp' => self::DATE, 'device_id' => self::STATION, 'module_id' => $module, 'module_type' => $type, 'item_type' => 'NAModuleV' === $type ? 'metric' : 'none', 'item_url' => 'https://example.org/' . $type ) );
		}
		wp_cache_flush();
	}

	public function tear_down() {
		wp_set_current_user( 0 );
		parent::tear_down();
	}

	private function medias() {
		$result = array();
		foreach ( array(
			'get_picture'       => array( self::STATION ),
			'get_video'         => array( self::STATION, 'metric' ),
			'get_video_by_date' => array( self::STATION, self::DATE, 'metric' ),
		) as $name => $args ) {
			$method          = new ReflectionMethod( \WeatherStation\System\Device\Manager::class, $name );
			$result[ $name ] = $method->invokeArgs( null, $args );
		}
		return $result;
	}

	public function test_medias_of_a_hidden_camera_are_for_the_administrator_only() {
		update_option( 'live_weather_station_query_cache', 1 );
		// The administrator first: what they read must not be served to the visitor by the query cache.
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		if ( is_multisite() ) {
			grant_super_admin( get_current_user_id() );
		}
		foreach ( $this->medias() as $name => $media ) {
			$this->assertNotEmpty( $media, $name );
		}
		wp_set_current_user( 0 );
		foreach ( $this->medias() as $name => $media ) {
			$this->assertSame( array(), $media, $name );
		}
	}

	public function test_medias_of_a_visible_camera_are_still_read() {
		global $wpdb;
		$wpdb->query( "UPDATE {$wpdb->prefix}live_weather_station_module_detail SET hidden=0" );
		foreach ( $this->medias() as $name => $media ) {
			$this->assertNotEmpty( $media, $name );
		}
	}
	public function test_the_frontend_cache_does_not_hand_a_hidden_media_to_a_visitor() {
		update_option( 'live_weather_station_frontend_cache', 1 );
		do_action( 'init' );
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		if ( is_multisite() ) {
			grant_super_admin( $admin );
		}
		foreach ( array( 'picture' => 'NAModuleP', 'video_metric' => 'NAModuleV' ) as $measure => $type ) {
			$shortcode = '[live-weather-station-textual device_id="' . self::STATION . '" measure_type="' . $measure . '" element="measure_value" format="medias:item_url"]';
			wp_set_current_user( 0 );
			$this->assertSame( '', do_shortcode( $shortcode ), $measure );
			wp_set_current_user( $admin );
			$this->assertSame( 'https://example.org/' . $type, do_shortcode( $shortcode ), $measure );
			wp_set_current_user( 0 );
			$this->assertSame( '', do_shortcode( $shortcode ), $measure );
		}
	}

}
