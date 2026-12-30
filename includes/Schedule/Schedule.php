<?php

declare( strict_types=1 );

namespace StorefrontHours\Schedule;

use DateTimeImmutable;
use DateTimeZone;

final class Schedule {
	/** Block attribute keys by ISO weekday number. */
	public const DAYS = [
		1 => 'mon',
		2 => 'tue',
		3 => 'wed',
		4 => 'thu',
		5 => 'fri',
		6 => 'sat',
		7 => 'sun',
	];

	/**
	 * @param array<int, list<TimeRange>> $weekly   Usual hours by ISO weekday number.
	 * @param array<string, SpecialDay>   $special  Special days by Y-m-d date, in date order.
	 * @param DateTimeZone                $timezone Timezone of the location, not of the visitor.
	 */
	private function __construct(
		public readonly array $weekly,
		public readonly array $special,
		public readonly DateTimeZone $timezone
	) {}

	/**
	 * Builds a schedule from saved block attributes.
	 *
	 * Attributes can be edited by hand or arrive through the REST API, so
	 * anything malformed is dropped instead of trusted.
	 *
	 * @param array<mixed> $attributes        Block attributes.
	 * @param DateTimeZone $fallback_timezone Used when the block has no valid timezone.
	 */
	public static function from_attributes( array $attributes, DateTimeZone $fallback_timezone ): self {
		$hours  = is_array( $attributes['hours'] ?? null ) ? $attributes['hours'] : [];
		$weekly = [];

		foreach ( self::DAYS as $number => $key ) {
			$weekly[ $number ] = self::parse_ranges( $hours[ $key ] ?? null );
		}

		$special = [];

		foreach ( is_array( $attributes['specialDays'] ?? null ) ? $attributes['specialDays'] : [] as $day ) {
			$date = is_array( $day ) ? ( $day['date'] ?? null ) : null;

			if ( ! is_string( $date ) || ! self::is_date( $date ) ) {
				continue;
			}

			$special[ $date ] = new SpecialDay(
				$date,
				is_string( $day['label'] ?? null ) ? trim( $day['label'] ) : '',
				self::parse_ranges( $day['ranges'] ?? null )
			);
		}

		ksort( $special );

		return new self( $weekly, $special, self::parse_timezone( $attributes['timezone'] ?? null ) ?? $fallback_timezone );
	}

	/**
	 * @return list<TimeRange>
	 */
	public function ranges_on( DateTimeImmutable $day ): array {
		$special = $this->special[ $day->format( 'Y-m-d' ) ] ?? null;

		return null !== $special ? $special->ranges : $this->weekly[ (int) $day->format( 'N' ) ];
	}

	/**
	 * @return list<TimeRange>
	 */
	private static function parse_ranges( mixed $value ): array {
		$ranges = [];

		foreach ( is_array( $value ) ? $value : [] as $item ) {
			if ( ! is_array( $item ) || ! is_string( $item['opens'] ?? null ) || ! is_string( $item['closes'] ?? null ) ) {
				continue;
			}

			$range = TimeRange::from_strings( $item['opens'], $item['closes'] );

			if ( null !== $range ) {
				$ranges[] = $range;
			}
		}

		usort( $ranges, static fn ( TimeRange $a, TimeRange $b ): int => $a->opens <=> $b->opens );

		return $ranges;
	}

	private static function parse_timezone( mixed $value ): ?DateTimeZone {
		if ( ! is_string( $value ) || '' === $value ) {
			return null;
		}

		try {
			return new DateTimeZone( $value );
		} catch ( \Exception ) {
			return null;
		}
	}

	private static function is_date( string $value ): bool {
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $value );

		return false !== $date && $date->format( 'Y-m-d' ) === $value;
	}
}
