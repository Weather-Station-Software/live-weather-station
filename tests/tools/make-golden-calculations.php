<?php
/**
 * Records what the 3.8.13 calculations returned, as the reference for CalculationsTest.
 *
 * Run from the plugin root (needs git and the 3.8.13 tag):
 *   lerd php tests/tools/make-golden-calculations.php
 * Writes tests/fixtures/calculations-3.8.13.json.
 */
require __DIR__ . '/calculations-grid.php';
$src = shell_exec( 'git show 3.8.13:includes/traits/CommonUtilities.php' );
if ( ! $src ) {
	fwrite( STDERR, "Cannot read 3.8.13 from git.\n" );
	exit( 1 );
}
$src = preg_replace( '/^namespace [^;]+;/m', 'namespace LwsGolden;', $src, 1 );
$tmp = tempnam( sys_get_temp_dir(), 'lws' );
file_put_contents( $tmp, $src );
if ( ! function_exists( '__' ) ) {
	function __( $s ) {
		return $s;
	}
}
require $tmp;
unlink( $tmp );
$calc = new class() {
	use \LwsGolden\Utilities;
	public function call( $fn, $args ) {
		return $this->$fn( ...$args );
	}
};
set_error_handler( static function ( $no, $str ) { throw new ErrorException( $str, 0, $no ); } );
$out = lws_calculations_run( $calc );
file_put_contents( dirname( __DIR__ ) . '/fixtures/calculations-3.8.13.json', json_encode( $out, JSON_PRETTY_PRINT | JSON_PRESERVE_ZERO_FRACTION ) . "\n" );
echo count( $out ) . " functions recorded\n";
