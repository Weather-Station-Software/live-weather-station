<?php
/**
 * Limits of the file connector: local paths in allowed folders only, cloud metadata addresses refused
 * (also as IPv4-mapped IPv6), redirections validated at each hop, no file content quoted in messages.
 */
use WeatherStation\SDK\Generic\Fetcher\FileGetContentsFetcher;
use WeatherStation\SDK\Generic\FileClient;

class FileConnectorLimitsTest extends WP_UnitTestCase {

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

	public function test_file_content_is_not_quoted() {
		$this->assertSame( '"12.5"', FileClient::quote_value( '12.5' ) );
		$this->assertStringNotContainsString( 'root', FileClient::quote_value( 'root:x:0:0:root' ) );
	}
}
