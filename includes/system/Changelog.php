<?php

namespace WeatherStation\System\Help;

use WeatherStation\Utilities\Markdown;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads changelog.txt and shows it on the Changelog screen of the plugin, one label per line.
 *
 * @since 4.0.0
 */
class Changelog {

	/**
	 * Line prefixes of changelog.txt and the label each one gets. "New language" comes before "New".
	 */
	private const TYPES = array(
		'New language:' => 'new',
		'New:'          => 'new',
		'Improvement:'  => 'improved',
		'Bug fix:'      => 'fix',
		'Changed:'      => 'changed',
		'Removed:'      => 'removed',
		'Security:'     => 'security',
	);

	/**
	 * Splits the text of changelog.txt into versions, theme groups and typed lines.
	 *
	 * @param string $text Content of changelog.txt.
	 * @return array Versions, newest first: version, date, groups (title, items (type, text)), note.
	 * @since 4.0.0
	 */
	public static function parse( $text ) {
		$versions = array();
		foreach ( preg_split( '/\R/', (string) $text ) as $line ) {
			if ( preg_match( '/^#(\d[\d.]*)\s*\/\s*(.*)$/', $line, $m ) ) {
				$versions[] = array(
					'version' => $m[1],
					'date'    => trim( $m[2] ),
					'groups'  => array(),
					'note'    => '',
				);
				continue;
			}
			if ( empty( $versions ) ) {
				continue;
			}
			$v = count( $versions ) - 1;
			if ( preg_match( '/^#{2,4}\s*(.+)$/', $line, $m ) ) {
				$versions[ $v ]['groups'][] = array(
					'title' => trim( $m[1] ),
					'items' => array(),
				);
				continue;
			}
			if ( strpos( $line, '* ' ) === 0 ) {
				$item = trim( substr( $line, 2 ) );
				$type = 'other';
				foreach ( self::TYPES as $prefix => $key ) {
					if ( stripos( $item, $prefix ) === 0 ) {
						$type = $key;
						// "New language: Breton" keeps its words: the label alone would not say what is new.
						if ( 'New language:' !== $prefix ) {
							$item = trim( substr( $item, strlen( $prefix ) ) );
						}
						break;
					}
				}
				if ( empty( $versions[ $v ]['groups'] ) ) {
					$versions[ $v ]['groups'][] = array(
						'title' => '',
						'items' => array(),
					);
				}
				$g = count( $versions[ $v ]['groups'] ) - 1;
				$versions[ $v ]['groups'][ $g ]['items'][] = array(
					'type' => $type,
					'text' => ucfirst( $item ),
				);
				continue;
			}
			if ( trim( $line ) !== '' ) {
				// A wrapped line continues the item above it; text before any item is a note of the version.
				$g = count( $versions[ $v ]['groups'] ) - 1;
				if ( $g >= 0 && ! empty( $versions[ $v ]['groups'][ $g ]['items'] ) ) {
					$i = count( $versions[ $v ]['groups'][ $g ]['items'] ) - 1;
					$versions[ $v ]['groups'][ $g ]['items'][ $i ]['text'] .= ' ' . trim( $line );
				} else {
					$versions[ $v ]['note'] = trim( $versions[ $v ]['note'] . ' ' . trim( $line ) );
				}
			}
		}
		return $versions;
	}

	/**
	 * The label shown before a line, translated.
	 *
	 * @param string $type Type key from parse().
	 * @return string The label.
	 * @since 4.0.0
	 */
	public static function label( $type ) {
		switch ( $type ) {
			case 'new':
				return __( 'New', 'live-weather-station' );
			case 'improved':
				return __( 'Improved', 'live-weather-station' );
			case 'fix':
				return __( 'Fix', 'live-weather-station' );
			case 'changed':
				return __( 'Changed', 'live-weather-station' );
			case 'removed':
				return __( 'Removed', 'live-weather-station' );
			case 'security':
				return __( 'Security', 'live-weather-station' );
		}
		return __( 'Other', 'live-weather-station' );
	}

	/**
	 * HTML of the changelog of the plugin: the newest version open, the others folded.
	 *
	 * @return string The HTML, or a message when the file can not be read.
	 * @since 4.0.0
	 */
	public static function html() {
		$file = LIVE_WEATHER_STATION_PLUGIN_DIR . 'changelog.txt';
		$text = is_readable( $file ) ? file_get_contents( $file ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file of the plugin, not a remote address.
		if ( false === $text || '' === $text ) {
			return '<p>' . esc_html__( 'Unable to find or read the changelog file.', 'live-weather-station' ) . '</p>';
		}
		$markdown = new Markdown();
		$markdown->setMarkupEscaped( true );
		$result = '';
		foreach ( self::parse( $text ) as $n => $version ) {
			$id      = 'lws-changelog-' . str_replace( '.', '-', $version['version'] );
			$result .= '<details class="lws-changelog-version" id="' . esc_attr( $id ) . '"' . ( 0 === $n ? ' open' : '' ) . '>';
			$result .= '<summary><span class="lws-changelog-number">' . esc_html( $version['version'] ) . '</span> <span class="lws-changelog-date">' . esc_html( $version['date'] ) . '</span></summary>';
			foreach ( $version['groups'] as $g => $group ) {
				if ( '' !== $group['title'] ) {
					$result .= '<h3' . ( 0 === $g && 0 === $n ? ' class="lws-changelog-first"' : '' ) . '>' . esc_html( $group['title'] ) . '</h3>';
				}
				$result .= '<ul>';
				foreach ( $group['items'] as $item ) {
					$result .= '<li><span class="lws-changelog-label lws-changelog-' . esc_attr( $item['type'] ) . '">' . esc_html( self::label( $item['type'] ) ) . '</span> <span>' . wp_kses_post( $markdown->line( $item['text'] ) ) . '</span></li>';
				}
				$result .= '</ul>';
			}
			if ( '' !== $version['note'] ) {
				$result .= '<p>' . wp_kses_post( $markdown->line( $version['note'] ) ) . '</p>';
			}
			$result .= '</details>';
		}
		return $result;
	}
}
