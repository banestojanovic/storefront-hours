<?php

declare( strict_types=1 );

namespace StorefrontHours\Schedule;

/**
 * A date whose hours replace the usual weekly ones. No ranges means closed.
 */
final class SpecialDay {
	/**
	 * @param string          $date   Date as Y-m-d.
	 * @param string          $label  Reason shown to visitors, such as "Christmas".
	 * @param list<TimeRange> $ranges Opening hours on that date.
	 */
	public function __construct(
		public readonly string $date,
		public readonly string $label,
		public readonly array $ranges
	) {}
}
