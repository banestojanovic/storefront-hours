<?php

declare( strict_types=1 );

namespace StorefrontHours\Schedule;

use DateTimeImmutable;

/**
 * A stretch of time during which the location stays open or stays closed.
 */
final class Period {
	/**
	 * @param DateTimeImmutable      $from    Start of the period.
	 * @param DateTimeImmutable|null $until   Next change, or null when none is in sight.
	 * @param bool                   $is_open Whether the location is open.
	 */
	public function __construct(
		public readonly DateTimeImmutable $from,
		public readonly ?DateTimeImmutable $until,
		public readonly bool $is_open
	) {}
}
