<?php

declare( strict_types=1 );

namespace StorefrontHours\Block;

use StorefrontHours\Schedule\Schedule;
use StorefrontHours\Schedule\TimeRange;

/**
 * Describes the opening hours to search engines, using schema.org terms.
 */
final class StructuredData {
	private const WEEKDAYS = [
		1 => 'Monday',
		2 => 'Tuesday',
		3 => 'Wednesday',
		4 => 'Thursday',
		5 => 'Friday',
		6 => 'Saturday',
		7 => 'Sunday',
	];

	/**
	 * @return array<string, mixed>
	 */
	public static function build( string $name, Schedule $schedule, string $today ): array {
		$weekly  = [];
		$special = [];

		foreach ( $schedule->weekly as $number => $ranges ) {
			foreach ( $ranges as $range ) {
				$weekly[] = [
					'@type'     => 'OpeningHoursSpecification',
					'dayOfWeek' => 'https://schema.org/' . self::WEEKDAYS[ $number ],
				] + self::times( $range );
			}
		}

		foreach ( $schedule->special as $day ) {
			if ( $day->date < $today ) {
				continue;
			}

			$dates = [
				'@type'        => 'OpeningHoursSpecification',
				'validFrom'    => $day->date,
				'validThrough' => $day->date,
			];

			if ( [] === $day->ranges ) {
				$special[] = $dates + [
					'opens'  => '00:00',
					'closes' => '00:00',
				];
			}

			foreach ( $day->ranges as $range ) {
				$special[] = $dates + self::times( $range );
			}
		}

		return array_filter(
			[
				'@context'                         => 'https://schema.org',
				'@type'                            => 'LocalBusiness',
				'name'                             => $name,
				'openingHoursSpecification'        => $weekly,
				'specialOpeningHoursSpecification' => $special,
			]
		);
	}

	/**
	 * @return array{opens: string, closes: string}
	 */
	private static function times( TimeRange $range ): array {
		// Equal times mean "closed" to search engines, so a full day ends at 23:59.
		if ( $range->is_all_day() && 0 === $range->opens ) {
			return [
				'opens'  => '00:00',
				'closes' => '23:59',
			];
		}

		return [
			'opens'  => self::clock( $range->opens ),
			'closes' => self::clock( $range->closes ),
		];
	}

	private static function clock( int $minutes ): string {
		return sprintf( '%02d:%02d', intdiv( $minutes, 60 ), $minutes % 60 );
	}
}
