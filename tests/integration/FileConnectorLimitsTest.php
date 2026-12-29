<?php
/**
 * Limits of the file connector: local paths in allowed folders only, cloud metadata addresses refused
 * (also as IPv4-mapped IPv6), redirections validated at each hop, no file content quoted in messages.
 */
use WeatherStation\SDK\Generic\Fetcher\FileGetContentsFetcher;
use WeatherStation\SDK\Generic\FileClient;

class FileConnectorLimitsTest extends WP_UnitTestCase {

	public static function set_up_before_class() {
		parent::set_up_before_class();
		class_exists( FileClient::class ); // Registers the autoloader of the fetchers, so this file runs alone.
	}

	public function test_local_path_outside_the_allowed_folders_is_refused() {
		$this->expectExceptionMessage( 'the file must be in the WordPress folder' );
		FileGetContentsFetcher::validate( '/etc/hostname' );
	}

	public function test_local_path_in_uploads_is_accepted_even_if_missing() {
		$upload = wp_upload_dir();
		$this->assertSame( 'local', FileGetContentsFetcher::validate( $upload['basedir'] . '/realtime.txt' ) );
	}

	public function test_dots_cannot_leave_the_allowed_folders() {
		$this->expectException( Exception::class );
		FileGetContentsFetcher::validate( WP_CONTENT_DIR . '/../../../../../../etc/hostname' );
	}

	#[PHPUnit\Framework\Attributes\DataProvider( 'addresses' )]
	public function test_forbidden_addresses( $ip, $forbidden ) {
		$this->assertSame( $forbidden, FileGetContentsFetcher::is_forbidden_ip( $ip ) );
	}

	public static function addresses() {
		return array(
			'metadata'              => array( '169.254.169.254', true ),
			'alibaba metadata'      => array( '100.100.100.200', true ),
			'aws ipv6 metadata'     => array( 'fd00:ec2::254', true ),
			'mapped ipv4'           => array( '::ffff:169.254.169.254', true ),
			'ipv6 link-local'       => array( 'fe80::1', true ),
			'lan'                   => array( '192.168.1.20', false ),
			'loopback'              => array( '127.0.0.1', false ),
			'mapped lan'            => array( '::ffff:192.168.1.20', false ),
			'public ipv6'           => array( '2001:db8::1', false ),
		);
	}

	#[PHPUnit\Framework\Attributes\DataProvider( 'rewritten_hosts' )]
	public function test_a_host_the_transports_would_rewrite_is_refused( $url ) {
		$this->expectExceptionMessage( 'Invalid resource' );
		FileGetContentsFetcher::validate( $url );
	}

	public static function rewritten_hosts() {
		return array(
			'percent-encoded digit'      => array( 'http://127.0.0.%31/realtime.txt' ),
			'percent-encoded letter'     => array( 'http://local%68ost/realtime.txt' ),
			'percent-encoded metadata'   => array( 'http://169.254.169.25%34/latest/meta-data/' ),
			'percent-encoded subdomain'  => array( 'https://10.0.0.%31.example.invalid/realtime.txt' ),
			'percent-encoded over ftp'   => array( 'ftp://127.0.0.%31/realtime.txt' ),
			'percent-encoded over ftps'  => array( 'ftps://local%68ost/realtime.txt' ),
			'non-ascii name'             => array( "http://ex\u{e4}mple.invalid/realtime.txt" ),
			'fullwidth digits'           => array( "http://\u{ff11}\u{ff12}\u{ff17}.0.0.1/realtime.txt" ),
			'ideographic full stops'     => array( "ftp://127\u{3002}0\u{3002}0\u{3002}1/realtime.txt" ),
			'number with a final dot'    => array( 'http://127.0.0.1./realtime.txt' ),
			'leading hyphen'             => array( 'http://-station.example.invalid/realtime.txt' ),
		);
	}

	public function test_usual_host_names_are_kept() {
		$this->assertSame( 'my_station.example.org', FileGetContentsFetcher::host_of( 'http://My_Station.Example.ORG:8080/a' ) );
		$this->assertSame( 'xn--exmple-cua.org.', FileGetContentsFetcher::host_of( 'ftp://user:p%40ss@xn--exmple-cua.org./a' ) );
	}

	public function test_site_administrator_does_not_reach_the_shared_address_space() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'The rule applies to the sites of a network.' );
		}
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->assertSame( 'http', FileGetContentsFetcher::validate( 'http://8.8.8.8:8081/realtime.txt' ) );
		$this->expectExceptionMessage( 'can only be set by the network administrator' );
		FileGetContentsFetcher::validate( 'http://100.64.0.1/realtime.txt' );
	}

	public function test_mapped_metadata_url_is_refused() {
		$this->expectException( Exception::class );
		FileGetContentsFetcher::validate( 'http://[::ffff:169.254.169.254]/latest/meta-data/' );
	}

	public function test_redirection_to_metadata_is_not_followed() {
		$calls = 0;
		$filter = function ( $pre, $args, $url ) use ( &$calls ) {
			$calls++;
			$this->assertSame( 0, $args['redirection'] );
			return array( 'headers' => array( 'location' => 'http://169.254.169.254/latest/meta-data/' ), 'body' => '', 'response' => array( 'code' => 302, 'message' => 'Found' ), 'cookies' => array(), 'filename' => null );
		};
		add_filter( 'pre_http_request', $filter, 10, 3 );
		$result = FileGetContentsFetcher::http_get( 'http://192.168.1.20/realtime.txt', array() );
		remove_filter( 'pre_http_request', $filter, 10 );
		$this->assertWPError( $result );
		$this->assertSame( 1, $calls );
	}

	public function test_ftp_read_is_refused_when_the_host_does_not_resolve() {
		if ( ! function_exists( 'curl_init' ) ) {
			$this->markTestSkipped( 'cURL is not available.' );
		}
		$fetcher = new FileGetContentsFetcher();
		$this->expectExceptionMessage( 'Unable to resolve host' );
		$fetcher->fetch( 'ftp://lws-does-not-exist.invalid/realtime.txt' );
	}

	public function test_ftp_read_needs_curl() {
		$fetcher = new class() extends FileGetContentsFetcher {
			protected static function ftp_available() {
				return false;
			}
		};
		$this->expectExceptionMessage( 'cURL is required' );
		$fetcher->fetch( 'ftp://192.0.2.10/realtime.txt' );
	}

	public function test_file_content_is_not_quoted() {
		$this->assertSame( '"12.5"', FileClient::quote_value( '12.5' ) );
		$this->assertStringNotContainsString( 'root', FileClient::quote_value( 'root:x:0:0:root' ) );
	}
}
