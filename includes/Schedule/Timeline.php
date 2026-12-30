<?php

declare( strict_types=1 );

namespace StorefrontHours\Schedule;

use DateTimeImmutable;

/**
 * Turns a schedule into consecutive open and closed periods.
 *
 * Periods hold absolute moments, so whoever reads them needs no timezone,
 * daylight saving or overnight rules of their own.
 */
final class Timeline {
	/** How far to look for the next opening, which covers a long seasonal break. */
	private const LOOKAHEAD_DAYS = 90;

	public function __construct( private readonly Schedule $schedule ) {}

	/**
	 * Periods from the given moment that start before the given number of days has passed.
	 *
	 * @return non-empty-list<Period>
	 */
	public function periods( DateTimeImmutable $now, int $days ): array {
		$now     = $now->setTimezone( $this->schedule->timezone );
		$horizon = $now->modify( "+{$days} days" );
		$limit   = $now->setTime( 0, 0 )->modify( '+' . ( self::LOOKAHEAD_DAYS + 1 ) . ' days' );
		$cursor  = $now;
		$periods = [];

		foreach ( $this->opening_times( $now ) as [ $opens, $closes ] ) {
			if ( $closes <= $now ) {
				continue;
			}

			if ( $opens > $cursor ) {
				$periods[] = new Period( $cursor, $opens, false );
				$cursor    = $opens;

				if ( $cursor >= $horizon ) {
					return $periods;
				}
			}

			// Still open where the search stops means there is no closing time to announce.
			if ( $closes >= $limit ) {
				$periods[] = new Period( $cursor, null, true );

				return $periods;
			}

			$periods[] = new Period( $cursor, $closes, true );
			$cursor    = $closes;
		}

		$periods[] = new Period( $cursor, null, false );

		return $periods;
	}

	/**
	 * Opening times in order, with touching and overlapping ones joined.
	 *
	 * @return list<array{DateTimeImmutable, DateTimeImmutable}>
	 */
	private function opening_times( DateTimeImmutable $now ): array {
		$today = $now->setTime( 0, 0 );
		$times = [];

		// Yesterday matters too: a late night can run into today.
		for ( $offset = -1; $offset <= self::LOOKAHEAD_DAYS; $offset++ ) {
			$day = $today->modify( "{$offset} days" );

			foreach ( $this->schedule->ranges_on( $day ) as $range ) {
				$opens  = self::at( $day, $range->opens );
				$closes = self::at( $range->ends_next_day() ? $day->modify( '+1 day' ) : $day, $range->closes );
				$last   = array_key_last( $times );

				if ( $closes <= $opens ) {
					continue; // The whole range fell into the hour skipped by daylight saving.
				}

				if ( null !== $last && $opens <= $times[ $last ][1] ) {
					$times[ $last ][1] = max( $times[ $last ][1], $closes );
				} else {
					$times[] = [ $opens, $closes ];
				}
			}
		}

		return $times;
	}

	private static function at( DateTimeImmutable $day, int $minutes ): DateTimeImmutable {
		return $day->setTime( intdiv( $minutes, 60 ), $minutes % 60 );
	}
}
