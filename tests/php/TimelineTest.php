<?php

declare( strict_types=1 );

namespace StorefrontHours\Tests;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use StorefrontHours\Schedule\Period;
use StorefrontHours\Schedule\Schedule;
use StorefrontHours\Schedule\Timeline;

final class TimelineTest extends TestCase {
	private const WEEKDAYS = [ 'mon', 'tue', 'wed', 'thu', 'fri' ];
	private const ALL_DAYS = [ 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ];

	/**
	 * @param list<string> $days
	 */
	#[DataProvider( 'moments' )]
	public function test_status_at_a_given_moment( array $days, string $hours, string $now, bool $is_open, ?string $until ): void {
		$period = $this->first_period( $this->schedule( $days, $hours ), $now );

		self::assertSame( $is_open, $period->is_open );
		self::assertSame( $until, $period->until?->format( 'D Y-m-d H:i' ) );
	}

	/**
	 * @return array<string, array{list<string>, string, string, bool, ?string}>
	 */
	public static function moments(): array {
		return [
			'before opening'             => [ self::WEEKDAYS, '09:00-17:00', '2026-06-01 08:59', false, 'Mon 2026-06-01 09:00' ],
			'the minute it opens'        => [ self::WEEKDAYS, '09:00-17:00', '2026-06-01 09:00', true, 'Mon 2026-06-01 17:00' ],
			'the minute it closes'       => [ self::WEEKDAYS, '09:00-17:00', '2026-06-01 17:00', false, 'Tue 2026-06-02 09:00' ],
			'weekend'                    => [ self::WEEKDAYS, '09:00-17:00', '2026-06-05 18:00', false, 'Mon 2026-06-08 09:00' ],
			'lunch break'                => [ self::WEEKDAYS, '09:00-12:00,13:00-17:00', '2026-06-01 12:30', false, 'Mon 2026-06-01 13:00' ],
			'after midnight, late night' => [ [ 'fri' ], '18:00-02:00', '2026-06-06 01:30', true, 'Sat 2026-06-06 02:00' ],
			'late night has ended'       => [ [ 'fri' ], '18:00-02:00', '2026-06-06 02:00', false, 'Fri 2026-06-12 18:00' ],
			'touching ranges are joined' => [ [ 'mon' ], '09:00-12:00,12:00-17:00', '2026-06-01 10:00', true, 'Mon 2026-06-01 17:00' ],
			'overlaps are joined'        => [ [ 'mon' ], '09:00-15:00,12:00-14:00', '2026-06-01 10:00', true, 'Mon 2026-06-01 15:00' ],
			'open around the clock'      => [ self::ALL_DAYS, '00:00-00:00', '2026-06-01 10:00', true, null ],
			'never open'                 => [ [], '', '2026-06-01 10:00', false, null ],
		];
	}

	public function test_visitor_timezone_does_not_matter(): void {
		$schedule = $this->schedule( self::WEEKDAYS, '09:00-17:00' );
		$tokyo    = new DateTimeImmutable( '2026-06-01 17:00', new DateTimeZone( 'Asia/Tokyo' ) );

		// 17:00 in Tokyo is 10:00 in Belgrade.
		self::assertTrue( ( new Timeline( $schedule ) )->periods( $tokyo, 7 )[0]->is_open );
	}

	#[DataProvider( 'daylight_saving_nights' )]
	public function test_daylight_saving_changes_the_length_of_a_night( string $now, int $expected_hours ): void {
		$period = $this->first_period( $this->schedule( [ 'sat' ], '22:00-06:00' ), $now );

		self::assertNotNull( $period->until );
		self::assertSame( '06:00', $period->until->format( 'H:i' ) );
		self::assertSame( $expected_hours * 3600, $period->until->getTimestamp() - $period->from->getTimestamp() );
	}

	/**
	 * @return array<string, array{string, int}>
	 */
	public static function daylight_saving_nights(): array {
		return [
			'ordinary night'    => [ '2026-06-06 22:00', 8 ],
			'clocks go forward' => [ '2026-03-28 22:00', 7 ],
			'clocks go back'    => [ '2026-10-24 22:00', 9 ],
		];
	}

	public function test_range_inside_the_skipped_hour_is_ignored(): void {
		// Belgrade jumps from 02:00 to 03:00 on 29 March 2026.
		$period = $this->first_period( $this->schedule( [ 'sun' ], '02:15-02:45' ), '2026-03-29 00:00' );

		self::assertFalse( $period->is_open );
	}

	public function test_holiday_closes_a_normal_day(): void {
		$schedule = $this->schedule( self::WEEKDAYS, '09:00-17:00', [ '2026-12-25' => '' ] );
		$period   = $this->first_period( $schedule, '2026-12-24 18:00' );

		self::assertSame( '2026-12-28 09:00', $period->until?->format( 'Y-m-d H:i' ) );
	}

	public function test_late_night_still_runs_into_a_holiday(): void {
		$schedule = $this->schedule( [ 'thu' ], '20:00-03:00', [ '2026-12-25' => '' ] );

		self::assertTrue( $this->first_period( $schedule, '2026-12-25 01:00' )->is_open );
	}

	public function test_periods_follow_each_other_without_gaps(): void {
		$schedule = $this->schedule( self::ALL_DAYS, '09:00-12:00,13:00-01:00', [ '2026-06-04' => '10:00-11:00' ] );
		$periods  = ( new Timeline( $schedule ) )->periods( $this->moment( '2026-06-01 00:30' ), 14 );

		self::assertGreaterThan( 40, count( $periods ) );

		foreach ( array_slice( $periods, 1 ) as $index => $period ) {
			self::assertEquals( $periods[ $index ]->until, $period->from );
			self::assertNotSame( $periods[ $index ]->is_open, $period->is_open );
		}
	}

	public function test_periods_cover_the_requested_days(): void {
		$now     = $this->moment( '2026-06-01 10:00' );
		$periods = ( new Timeline( $this->schedule( [ 'mon' ], '09:00-17:00' ) ) )->periods( $now, 14 );
		$last    = $periods[ count( $periods ) - 1 ];

		self::assertTrue( null === $last->until || $last->until >= $now->modify( '+14 days' ) );
	}

	/**
	 * @param list<string>          $days
	 * @param array<string, string> $special
	 */
	private function schedule( array $days, string $hours, array $special = [] ): Schedule {
		$special_days = [];

		foreach ( $special as $date => $special_hours ) {
			$special_days[] = [
				'date'   => $date,
				'ranges' => $this->ranges( $special_hours ),
			];
		}

		return Schedule::from_attributes(
			[
				'hours'       => array_fill_keys( $days, $this->ranges( $hours ) ),
				'specialDays' => $special_days,
			],
			new DateTimeZone( 'Europe/Belgrade' )
		);
	}

	/**
	 * @return list<array{opens: string, closes: string}>
	 */
	private function ranges( string $hours ): array {
		$ranges = [];

		foreach ( array_filter( explode( ',', $hours ) ) as $range ) {
			[ $opens, $closes ] = explode( '-', $range );
			$ranges[]           = [
				'opens'  => $opens,
				'closes' => $closes,
			];
		}

		return $ranges;
	}

	private function first_period( Schedule $schedule, string $now ): Period {
		return ( new Timeline( $schedule ) )->periods( $this->moment( $now ), 14 )[0];
	}

	private function moment( string $time ): DateTimeImmutable {
		return new DateTimeImmutable( $time, new DateTimeZone( 'Europe/Belgrade' ) );
	}
}
