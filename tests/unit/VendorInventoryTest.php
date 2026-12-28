<?php
/**
 * VENDOR.md lists the bundled libraries (#107): every file it names exists, and every library it says is tracked
 * is declared at the same version in the manifest that Dependabot reads.
 */
class VendorInventoryTest extends WP_UnitTestCase {

	private function rows() {
		$root = dirname( __DIR__, 2 );
		$rows = array();
		foreach ( file( $root . '/VENDOR.md' ) as $line ) {
			$cells = array_map( 'trim', explode( '|', trim( $line ) ) );
			if ( count( $cells ) < 8 || '' === $cells[2] || 'Version' === $cells[2] || 0 === strpos( $cells[2], '-' ) ) {
				continue;
			}
			preg_match( '/^\[?([^\]]+)\]?/', $cells[1], $name );
			$rows[] = array( 'name' => $name[1], 'version' => $cells[2], 'files' => $cells[3], 'tracked' => $cells[4] );
		}
		return $rows;
	}

	public function test_every_listed_file_exists() {
		$root = dirname( __DIR__, 2 );
		$rows = $this->rows();
		$this->assertGreaterThan( 10, count( $rows ) );
		foreach ( $rows as $row ) {
			preg_match_all( '/`([^`]+)`/', $row['files'], $paths );
			$this->assertNotEmpty( $paths[1], 'No file listed for ' . $row['name'] );
			foreach ( $paths[1] as $path ) {
				$this->assertNotEmpty( glob( $root . '/' . rtrim( $path, '/' ) ), $path . ' is listed in VENDOR.md but missing' );
			}
		}
	}

	public function test_tracked_libraries_match_their_manifest() {
		$root = dirname( __DIR__, 2 );
		$packages = array(
			'Leaflet'           => 'leaflet',
			'd3'                => 'd3',
			'NVD3'              => 'nvd3',
			'Cal-Heatmap'       => 'cal-heatmap',
			'Raphaël'           => 'raphael',
			'spin.js'           => 'spin.js',
			'Font Awesome'      => 'font-awesome',
			'Font Awesome Free' => '@fortawesome/fontawesome-free',
		);
		$declared = 0;
		foreach ( $this->rows() as $row ) {
			if ( ! in_array( $row['tracked'], array( 'current', 'pinned' ), true ) ) {
				continue;
			}
			$this->assertArrayHasKey( $row['name'], $packages, 'No npm package known for ' . $row['name'] );
			$manifest = json_decode( file_get_contents( $root . '/tools/libraries/' . $row['tracked'] . '/package.json' ), true );
			$this->assertSame( $row['version'], $manifest['dependencies'][ $packages[ $row['name'] ] ] ?? null, $row['name'] . ' ' . $row['version'] . ' is not declared in tools/libraries/' . $row['tracked'] );
			++$declared;
		}
		$this->assertSame( 10, $declared );
	}
}
