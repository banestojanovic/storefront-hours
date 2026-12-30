<?php

declare( strict_types=1 );

namespace StorefrontHours\Tests;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use StorefrontHours\Schedule\Schedule;

final class ScheduleTest extends TestCase {
	/**
	 * @param array<mixed> $attributes
	 */
	#[DataProvider( 'malformed_attributes' )]
	public function test_malformed_attributes_are_dropped( array $attributes ): void {
		$schedule = Schedule::from_attributes( $attributes, new DateTimeZone( 'Europe/Belgrade' ) );

		self::assertSame( [], array_merge( ...$schedule->weekly ) );
		self::assertSame( [], $schedule->special );
		self::assertSame( 'Europe/Belgrade', $schedule->timezone->getName() );
	}

	/**
	 * @return array<string, array{array<mixed>}>
	 */
	public static function malformed_attributes(): array {
		$valid = [
			'opens'  => '09:00',
			'closes' => '17:00',
		];

		return [
			'nothing saved'        => [ [] ],
			'hours are not a list' => [ [ 'hours' => 'always' ] ],
			'day is not a list'    => [ [ 'hours' => [ 'mon' => 'nine to five' ] ] ],
			'unknown day'          => [ [ 'hours' => [ 'someday' => [ $valid ] ] ] ],
			'impossible time'      => [ [ 'hours' => [ 'mon' => [ [ 'closes' => '25:00' ] + $valid ] ] ] ],
			'closing time missing' => [ [ 'hours' => [ 'mon' => [ [ 'opens' => '09:00' ] ] ] ] ],
			'impossible date'      => [ [ 'specialDays' => [ [ 'date' => '2026-02-30' ] ] ] ],
			'date is not a string' => [ [ 'specialDays' => [ [ 'date' => [ '2026-02-20' ] ] ] ] ],
			'unknown timezone'     => [ [ 'timezone' => 'Mars/Olympus_Mons' ] ],
			'timezone is a number' => [ [ 'timezone' => 5 ] ],
		];
	}

	public function test_ranges_are_sorted_by_opening_time(): void {
		$schedule = Schedule::from_attributes(
			[
				'hours' => [
					'mon' => [
						[
							'opens'  => '14:00',
							'closes' => '18:00',
						],
						[
							'opens'  => '08:00',
							'closes' => '12:00',
						],
					],
				],
			],
			new DateTimeZone( 'UTC' )
		);

		self::assertSame( [ 480, 840 ], array_column( $schedule->weekly[1], 'opens' ) );
	}

	public function test_special_day_replaces_the_weekly_hours(): void {
		$schedule = Schedule::from_attributes(
			[
				'hours'       => [
					'fri' => [
						[
							'opens'  => '09:00',
							'closes' => '17:00',
						],
					],
				],
				'specialDays' => [
					[
						'date'  => '2026-12-25',
						'label' => ' Christmas ',
					],
				],
			],
			new DateTimeZone( 'UTC' )
		);

		self::assertSame( [], $schedule->ranges_on( new DateTimeImmutable( '2026-12-25' ) ) );
		self::assertCount( 1, $schedule->ranges_on( new DateTimeImmutable( '2026-12-18' ) ) );
		self::assertSame( 'Christmas', $schedule->special['2026-12-25']->label );
	}
}
