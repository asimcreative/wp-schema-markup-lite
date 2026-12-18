<?php
/**
 * Opening hours parser tests.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Tests\Unit;

use AsimSaleem\SchemaMarkupLite\Schema\OpeningHours;
use PHPUnit\Framework\TestCase;

final class OpeningHoursTest extends TestCase {

	public function test_parses_a_weekday_range() {
		$this->assertSame(
			array(
				'@type'     => 'OpeningHoursSpecification',
				'dayOfWeek' => array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday' ),
				'opens'     => '09:00',
				'closes'    => '18:00',
			),
			OpeningHours::parse_line( 'Mon-Fri 09:00-18:00' )
		);
	}

	public function test_parses_lists_long_names_and_twelve_hour_times() {
		$spec = OpeningHours::parse_line( 'Saturday, sun 10am - 4:30 pm' );
		$this->assertSame( array( 'Saturday', 'Sunday' ), $spec['dayOfWeek'] );
		$this->assertSame( '10:00', $spec['opens'] );
		$this->assertSame( '16:30', $spec['closes'] );
	}

	public function test_ranges_wrap_around_the_week() {
		$spec = OpeningHours::parse_line( 'Fri-Mon 12:00-23:00' );
		$this->assertSame( array( 'Monday', 'Friday', 'Saturday', 'Sunday' ), $spec['dayOfWeek'] );
	}

	public function test_keywords_and_24_hours() {
		$spec = OpeningHours::parse_line( 'Daily 24h' );
		$this->assertCount( 7, $spec['dayOfWeek'] );
		$this->assertSame( '00:00', $spec['opens'] );
		$this->assertSame( '23:59', $spec['closes'] );

		$this->assertSame( array( 'Saturday', 'Sunday' ), OpeningHours::parse_line( 'Weekends 11-15' )['dayOfWeek'] );
	}

	public function test_closing_after_midnight_is_allowed() {
		$spec = OpeningHours::parse_line( 'Fri 18:00-02:00' );
		$this->assertSame( '02:00', $spec['closes'] );
	}

	public function test_en_and_em_dashes_work_in_days_and_hours() {
		$expected = array(
			'@type'     => 'OpeningHoursSpecification',
			'dayOfWeek' => array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday' ),
			'opens'     => '09:00',
			'closes'    => '17:00',
		);
		$this->assertSame( $expected, OpeningHours::parse_line( "Mon\u{2013}Fri 09:00\u{2013}17:00" ) );
		$this->assertSame( $expected, OpeningHours::parse_line( "Monday \u{2013} Friday 9 am \u{2013} 5 pm" ) );
		$this->assertSame( $expected, OpeningHours::parse_line( "Mon\u{2014}Fri 9\u{2014}5pm" ) );
		$this->assertSame( $expected, OpeningHours::parse_line( "Mon\u{2212}Fri 9am\u{2212}5pm" ) );
	}

	public function test_split_shifts_become_separate_rules() {
		$specs = OpeningHours::parse( "Fri 09:00-12:30\nFri 14:30-18:00\n\n" );
		$this->assertCount( 2, $specs );
	}

	/**
	 * @dataProvider invalid_lines
	 */
	public function test_rejects_invalid_lines( $line ) {
		$this->assertNull( OpeningHours::parse_line( $line ) );
	}

	public function invalid_lines() {
		return array(
			'no hours'       => array( 'Monday' ),
			'unknown day'    => array( 'Funday 09:00-17:00' ),
			'bad time'       => array( 'Mon 25:00-26:00' ),
			'same times'     => array( 'Mon 09:00-09:00' ),
			'13pm'           => array( 'Mon 13pm-5pm' ),
			'single letter'  => array( 'M 09:00-17:00' ),
			'three in range' => array( 'Mon-Wed-Fri 09:00-17:00' ),
		);
	}

	public function test_parse_skips_invalid_lines_and_accepts_arrays() {
		$this->assertCount( 1, OpeningHours::parse( array( 'Mon 9-5pm', 'nonsense', 42 ) ) );
		$this->assertSame( array(), OpeningHours::parse( null ) );
	}

	public function test_parse_time_variants() {
		$this->assertSame( '12:00', OpeningHours::parse_time( 'noon' ) );
		$this->assertSame( '00:00', OpeningHours::parse_time( '12am' ) );
		$this->assertSame( '12:15', OpeningHours::parse_time( '12:15 p.m.' ) );
		$this->assertSame( '18:30', OpeningHours::parse_time( '18.30' ) );
		$this->assertSame( '23:59', OpeningHours::parse_time( '24:00' ) );
	}
}
