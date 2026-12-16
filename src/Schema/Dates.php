<?php
/**
 * Date helpers.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Schema;

use DateTimeImmutable;
use DateTimeZone;
use Exception;

defined( 'ABSPATH' ) || exit;

/**
 * ISO 8601 formatting for datePublished, dateModified and priceValidUntil.
 */
final class Dates {

	/**
	 * Format a date as ISO 8601 with a time zone offset, e.g.
	 * 2026-12-16T10:30:00+05:00.
	 *
	 * @param mixed  $value    Unix timestamp, DateTimeInterface or a date string.
	 * @param string $timezone Time zone for strings without one, default UTC.
	 * @return string Empty string when the value cannot be parsed.
	 */
	public static function iso8601( $value, $timezone = 'UTC' ) {
		try {
			$zone = new DateTimeZone( $timezone ? $timezone : 'UTC' );
		} catch ( Exception $e ) {
			$zone = new DateTimeZone( 'UTC' );
		}

		try {
			if ( $value instanceof \DateTimeInterface ) {
				$date = DateTimeImmutable::createFromFormat( 'U', (string) $value->getTimestamp() )->setTimezone( $value->getTimezone() );
			} elseif ( is_int( $value ) || ( is_string( $value ) && ctype_digit( $value ) ) ) {
				$date = ( new DateTimeImmutable( '@' . $value ) )->setTimezone( $zone );
			} elseif ( is_string( $value ) && '' !== trim( $value ) && '0000-00-00 00:00:00' !== $value ) {
				$date = new DateTimeImmutable( trim( $value ), $zone );
			} else {
				return '';
			}
		} catch ( Exception $e ) {
			return '';
		}

		return $date->format( DATE_ATOM );
	}

	/**
	 * Date only (Y-m-d), as used by priceValidUntil.
	 *
	 * @param mixed $value Date value.
	 * @return string
	 */
	public static function date( $value ) {
		$iso = self::iso8601( $value );
		return '' === $iso ? '' : substr( $iso, 0, 10 );
	}
}
