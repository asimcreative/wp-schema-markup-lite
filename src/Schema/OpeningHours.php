<?php
/**
 * Opening hours parser.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Turns human-friendly lines into OpeningHoursSpecification nodes.
 *
 * One rule per line, days first, then a time range:
 *
 *     Mon-Thu 09:00-18:00
 *     Fri 09:00-12:30
 *     Fri 14:30-18:00
 *     Sat, Sun 10am-4pm
 *     Daily 24h
 *
 * Day names may be short (Mo, Mon) or long (Monday); ranges wrap around the
 * week (Fri-Mon). Closing earlier than opening means "after midnight".
 */
final class OpeningHours {

	/**
	 * Days in schema.org order.
	 *
	 * @var string[]
	 */
	const DAYS = array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' );

	/**
	 * Parse a block of text (or a list of lines) into specifications.
	 * Invalid lines are skipped; use parse_line() to report them.
	 *
	 * @param string|string[] $input Lines.
	 * @return array<int, array<string, mixed>>
	 */
	public static function parse( $input ) {
		$specs = array();
		foreach ( self::lines( $input ) as $line ) {
			$spec = self::parse_line( $line );
			if ( null !== $spec ) {
				$specs[] = $spec;
			}
		}
		return $specs;
	}

	/**
	 * Split input into trimmed, non-empty lines.
	 *
	 * @param mixed $input Text or array of lines.
	 * @return string[]
	 */
	public static function lines( $input ) {
		if ( is_string( $input ) ) {
			$input = preg_split( '/\r\n|\r|\n/', $input );
		}
		if ( ! is_array( $input ) ) {
			return array();
		}
		$lines = array();
		foreach ( $input as $line ) {
			if ( is_string( $line ) && '' !== trim( $line ) ) {
				$lines[] = trim( preg_replace( '/\s+/', ' ', $line ) );
			}
		}
		return $lines;
	}

	/**
	 * Parse one line.
	 *
	 * @param string $line For example "Mon-Fri 09:00-18:00".
	 * @return array<string, mixed>|null Null when the line is not understood.
	 */
	public static function parse_line( $line ) {
		// En dash, em dash and minus sign, as word processors and many websites write ranges.
		$line = trim( str_replace( array( "\u{2013}", "\u{2014}", "\u{2212}" ), '-', (string) $line ) );
		if ( ! preg_match( '/^(?<days>[A-Za-z][A-Za-z ,\-]*?)\s+(?<hours>(?:\d|noon|midnight).*)$/i', $line, $m ) ) {
			return null;
		}

		$days = self::parse_days( $m['days'] );
		if ( ! $days ) {
			return null;
		}

		if ( preg_match( '/^24\s*h(ours)?$/i', trim( $m['hours'] ) ) ) {
			$opens  = '00:00';
			$closes = '23:59';
		} else {
			$parts = preg_split( '/\s*(?:-|–|to)\s*/u', trim( $m['hours'] ) );
			if ( 2 !== count( $parts ) ) {
				return null;
			}
			$opens  = self::parse_time( $parts[0] );
			$closes = self::parse_time( $parts[1] );
			if ( null === $opens || null === $closes || $opens === $closes ) {
				return null;
			}
		}

		return array(
			'@type'     => 'OpeningHoursSpecification',
			'dayOfWeek' => $days,
			'opens'     => $opens,
			'closes'    => $closes,
		);
	}

	/**
	 * Parse the day part: "Mon-Fri", "Sat, Sun", "Daily", "Weekdays".
	 *
	 * @param string $text Day text.
	 * @return string[] Full day names in week order, empty when invalid.
	 */
	public static function parse_days( $text ) {
		$text = strtolower( trim( $text ) );
		$keys = array(
			'daily'    => self::DAYS,
			'everyday' => self::DAYS,
			'weekdays' => array_slice( self::DAYS, 0, 5 ),
			'weekends' => array_slice( self::DAYS, 5 ),
			'weekend'  => array_slice( self::DAYS, 5 ),
		);
		if ( isset( $keys[ str_replace( ' ', '', $text ) ] ) ) {
			return $keys[ str_replace( ' ', '', $text ) ];
		}

		$selected = array();
		foreach ( preg_split( '/\s*,\s*/', $text ) as $chunk ) {
			$range = array_map( 'trim', explode( '-', $chunk ) );
			if ( 1 === count( $range ) ) {
				$day = self::day_index( $range[0] );
				if ( null === $day ) {
					return array();
				}
				$selected[ $day ] = true;
				continue;
			}
			if ( 2 !== count( $range ) ) {
				return array();
			}
			$from = self::day_index( $range[0] );
			$to   = self::day_index( $range[1] );
			if ( null === $from || null === $to ) {
				return array();
			}
			// Walk forward, wrapping from Sunday to Monday.
			$span = ( $to - $from + 7 ) % 7;
			for ( $step = 0; $step <= $span; $step++ ) {
				$selected[ ( $from + $step ) % 7 ] = true;
			}
		}

		ksort( $selected );
		$days = array();
		foreach ( array_keys( $selected ) as $index ) {
			$days[] = self::DAYS[ $index ];
		}
		return $days;
	}

	/**
	 * Index (0 = Monday) of a day name or abbreviation.
	 *
	 * @param string $name Day name.
	 * @return int|null
	 */
	public static function day_index( $name ) {
		$name = strtolower( trim( $name ) );
		if ( strlen( $name ) < 2 ) {
			return null;
		}
		foreach ( self::DAYS as $index => $day ) {
			if ( 0 === strpos( strtolower( $day ), $name ) ) {
				return $index;
			}
		}
		// Common short forms that are not plain prefixes.
		$aliases = array(
			'tues'  => 1,
			'thur'  => 3,
			'thurs' => 3,
		);
		return isset( $aliases[ $name ] ) ? $aliases[ $name ] : null;
	}

	/**
	 * Parse a time: "9", "09:00", "9:30am", "6 pm", "18.30", "noon".
	 *
	 * @param string $text Time text.
	 * @return string|null "HH:MM" in 24-hour format.
	 */
	public static function parse_time( $text ) {
		$text = strtolower( trim( $text ) );
		if ( 'noon' === $text ) {
			return '12:00';
		}
		if ( 'midnight' === $text ) {
			return '00:00';
		}
		if ( ! preg_match( '/^(\d{1,2})(?:[:.](\d{2}))?\s*(am|pm|a\.m\.|p\.m\.)?$/', $text, $m ) ) {
			return null;
		}
		$hour   = (int) $m[1];
		$minute = isset( $m[2] ) && '' !== $m[2] ? (int) $m[2] : 0;
		$suffix = isset( $m[3] ) ? str_replace( '.', '', $m[3] ) : '';

		if ( '' !== $suffix ) {
			if ( $hour < 1 || $hour > 12 ) {
				return null;
			}
			$hour = $hour % 12 + ( 'pm' === $suffix ? 12 : 0 );
		}
		if ( 24 === $hour && 0 === $minute ) {
			return '23:59';
		}
		if ( $hour > 23 || $minute > 59 ) {
			return null;
		}
		return sprintf( '%02d:%02d', $hour, $minute );
	}
}
