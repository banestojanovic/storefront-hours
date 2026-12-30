<?php

declare( strict_types=1 );

namespace StorefrontHours\Schedule;

/**
 * Opening and closing time within a day, in minutes after midnight.
 *
 * A closing time at or before the opening time belongs to the next day, so
 * 18:00-02:00 is a late night and 00:00-00:00 is a full 24 hours.
 */
final class TimeRange {
	private function __construct(
		public readonly int $opens,
		public readonly int $closes
	) {}

	public static function from_strings( string $opens, string $closes ): ?self {
		$opens_at  = self::to_minutes( $opens );
		$closes_at = self::to_minutes( $closes );

		if ( null === $opens_at || null === $closes_at ) {
			return null;
		}

		return new self( $opens_at, $closes_at );
	}

	public function ends_next_day(): bool {
		return $this->closes <= $this->opens;
	}

	public function is_all_day(): bool {
		return $this->closes === $this->opens;
	}

	private static function to_minutes( string $time ): ?int {
		if ( 1 !== preg_match( '/^([01]\d|2[0-3]):([0-5]\d)$/', $time, $matches ) ) {
			return null;
		}

		return (int) $matches[1] * 60 + (int) $matches[2];
	}
}
