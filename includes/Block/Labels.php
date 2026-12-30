<?php

declare( strict_types=1 );

namespace StorefrontHours\Block;

use DateTimeImmutable;
use StorefrontHours\Schedule\Period;
use StorefrontHours\Schedule\TimeRange;

/**
 * Wording shown to visitors, in the site's language and time format.
 */
final class Labels {
	public static function status( Period $period ): string {
		if ( null === $period->until ) {
			return $period->is_open ? __( 'Open now', 'storefront-hours' ) : __( 'Closed', 'storefront-hours' );
		}

		$time = self::moment( $period->from, $period->until, $period->is_open );

		return $period->is_open
			/* translators: %s: closing time, such as "17:00" or "Friday at 17:00". */
			? sprintf( __( 'Open now, closes %s', 'storefront-hours' ), $time )
			/* translators: %s: opening time, such as "09:00" or "Monday at 09:00". */
			: sprintf( __( 'Closed, opens %s', 'storefront-hours' ), $time );
	}

	/**
	 * @param list<TimeRange> $ranges
	 */
	public static function ranges( array $ranges ): string {
		if ( [] === $ranges ) {
			return __( 'Closed', 'storefront-hours' );
		}

		return implode( ', ', array_map( [ self::class, 'range' ], $ranges ) );
	}

	public static function weekday( int $iso_number ): string {
		global $wp_locale;

		return $wp_locale->get_weekday( $iso_number % 7 );
	}

	public static function date( string $date ): string {
		$noon = new DateTimeImmutable( $date . ' 12:00', wp_timezone() );

		return self::format( 'date_format', $noon );
	}

	private static function range( TimeRange $range ): string {
		if ( $range->is_all_day() && 0 === $range->opens ) {
			return __( 'Open 24 hours', 'storefront-hours' );
		}

		/* translators: 1: opening time, 2: closing time. */
		return sprintf( __( '%1$s to %2$s', 'storefront-hours' ), self::clock( $range->opens ), self::clock( $range->closes ) );
	}

	/**
	 * Names a moment so that it stays correct for as long as the period lasts.
	 *
	 * Cached pages can show this text hours later, which rules out "today" and "tomorrow".
	 */
	private static function moment( DateTimeImmutable $from, DateTimeImmutable $until, bool $is_open ): string {
		$time     = self::format( 'time_format', $until );
		$same_day = $from->format( 'Y-m-d' ) === $until->format( 'Y-m-d' );
		$tonight  = $is_open && $until <= $from->modify( '+1 day' );

		if ( $same_day || $tonight ) {
			/* translators: %s: time of day. */
			return sprintf( __( 'at %s', 'storefront-hours' ), $time );
		}

		$day = $until < $from->modify( '+6 days' )
			? self::weekday( (int) $until->format( 'N' ) )
			: self::format( 'date_format', $until );

		/* translators: 1: weekday or date, 2: time of day. */
		return sprintf( __( '%1$s at %2$s', 'storefront-hours' ), $day, $time );
	}

	private static function clock( int $minutes ): string {
		return self::format( 'time_format', new DateTimeImmutable( '@' . $minutes * 60 ) );
	}

	/**
	 * Formats a moment in its own timezone, using one of the site's format settings.
	 */
	private static function format( string $option, DateTimeImmutable $moment ): string {
		$format = get_option( $option );

		return (string) wp_date( is_string( $format ) ? $format : 'Y-m-d H:i', $moment->getTimestamp(), $moment->getTimezone() );
	}
}
