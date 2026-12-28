<?php
/**
 * Every field that a user fills in the admin screens has a name for screen readers (#56): a <label for> that
 * targets its id, or an aria-label / aria-labelledby. Checked in the source of the partials, so that a new field
 * without a label fails here before it reaches a screen.
 */
class AdminFormLabelsTest extends WP_UnitTestCase {

	public static function partials() {
		$files = array_merge(
			glob( dirname( __DIR__, 2 ) . '/admin/partials/Connect*.php' ),
			array(
				dirname( __DIR__, 2 ) . '/admin/partials/StationPages.php',
				dirname( __DIR__, 2 ) . '/admin/partials/StationModule.php',
				dirname( __DIR__, 2 ) . '/admin/partials/ChooseFileToAdd.php',
			)
		);
		$data = array();
		foreach ( $files as $file ) {
			$data[ basename( $file ) ] = array( $file );
		}
		return $data;
	}

	/**
	 * The services screen shows every connection form on one page, so an id used by two forms would send the label
	 * of the second one to the field of the first one.
	 */
	public function test_connection_forms_do_not_share_an_id() {
		$seen = array();
		foreach ( glob( dirname( __DIR__, 2 ) . '/admin/partials/Connect*.php' ) as $file ) {
			preg_match_all( '/<(?:input|select|textarea)\b[^>]*\sid="([^"<]+)"/', file_get_contents( $file ), $ids );
			foreach ( array_unique( $ids[1] ) as $id ) {
				$this->assertArrayNotHasKey( $id, $seen, '#' . $id . ' is used by ' . basename( $file ) . ' and ' . ( $seen[ $id ] ?? '' ) );
				$seen[ $id ] = basename( $file );
			}
		}
		$this->assertNotEmpty( $seen );
	}

	#[PHPUnit\Framework\Attributes\DataProvider( 'partials' )]
	public function test_each_field_has_a_label( $file ) {
		$source = file_get_contents( $file );
		preg_match_all( '/<label\s[^>]*for="([^"]+)"/', $source, $labels );
		$targets = array_flip( $labels[1] );
		preg_match_all( '/<(input|select|textarea)\b((?:[^>"]|"[^"]*")*)>/s', $source, $fields, PREG_SET_ORDER );
		$this->assertNotEmpty( $fields, 'No field found in ' . basename( $file ) );
		foreach ( $fields as $field ) {
			$attributes = $field[2];
			if ( preg_match( '/type="(hidden|submit|button)"/', $attributes ) ) {
				continue;
			}
			if ( preg_match( '/aria-label(ledby)?="/', $attributes ) ) {
				continue;
			}
			$this->assertMatchesRegularExpression( '/\sid="([^"]+)"/', $attributes, 'A field has no id in ' . basename( $file ) . ': ' . trim( $field[0] ) );
			preg_match( '/\sid="([^"]+)"/', $attributes, $id );
			$this->assertArrayHasKey( $id[1], $targets, 'No label for #' . $id[1] . ' in ' . basename( $file ) );
		}
	}
}
