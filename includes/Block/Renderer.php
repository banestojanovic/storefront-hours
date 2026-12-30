<?php

declare( strict_types=1 );

namespace StorefrontHours\Block;

use DateTimeImmutable;
use StorefrontHours\Schedule\Period;
use StorefrontHours\Schedule\Schedule;
use StorefrontHours\Schedule\Timeline;

final class Renderer {
	/** Days of status changes sent to the browser, so cached pages stay correct. */
	private const DAYS_AHEAD = 14;

	/**
	 * @param array<mixed> $attributes Block attributes.
	 */
	public static function render( array $attributes, DateTimeImmutable $now ): string {
		$schedule = Schedule::from_attributes( $attributes, wp_timezone() );
		$now      = $now->setTimezone( $schedule->timezone );
		$today    = $now->format( 'Y-m-d' );
		$name     = is_string( $attributes['locationName'] ?? null ) ? trim( $attributes['locationName'] ) : '';
		$html     = '';

		if ( '' !== $name ) {
			$html .= '<p class="storefront-hours__name">' . esc_html( $name ) . '</p>';
		}

		if ( false !== ( $attributes['showStatus'] ?? true ) ) {
			$html .= self::status( ( new Timeline( $schedule ) )->periods( $now, self::DAYS_AHEAD )[0] );
		}

		$html .= self::week( $schedule, (int) $now->format( 'N' ) );
		$html .= self::special_days( $schedule, $today );

		if ( '' !== $name && false !== ( $attributes['structuredData'] ?? true ) ) {
			$html .= wp_get_inline_script_tag(
				(string) wp_json_encode( StructuredData::build( $name, $schedule, $today ), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ),
				[ 'type' => 'application/ld+json' ]
			);
		}

		return sprintf(
			'<div %1$s data-wp-interactive="storefront-hours" %2$s data-wp-init="callbacks.keepCurrent">%3$s</div>',
			get_block_wrapper_attributes(),
			wp_interactivity_data_wp_context( self::context( $schedule, $now ) ),
			$html
		);
	}

	private static function status( Period $period ): string {
		return sprintf(
			'<p class="storefront-hours__status%1$s" data-wp-class--is-open="context.isOpen" data-wp-bind--hidden="context.isOutdated" data-wp-text="context.status">%2$s</p>',
			$period->is_open ? ' is-open' : '',
			esc_html( Labels::status( $period ) )
		);
	}

	private static function week( Schedule $schedule, int $today ): string {
		$first = get_option( 'start_of_week' );
		$first = is_numeric( $first ) ? (int) $first : 1;
		$rows  = '';

		for ( $offset = 0; $offset < 7; $offset++ ) {
			$number = ( $first + $offset + 6 ) % 7 + 1;
			$rows  .= sprintf(
				'<tr %1$s data-wp-bind--aria-current="context.current" data-wp-watch="callbacks.markToday"><th scope="row">%2$s</th><td>%3$s</td></tr>',
				wp_interactivity_data_wp_context(
					[
						'weekday' => $number,
						'current' => $number === $today ? 'date' : false,
					]
				),
				esc_html( Labels::weekday( $number ) ),
				esc_html( Labels::ranges( $schedule->weekly[ $number ] ) )
			);
		}

		return sprintf(
			'<table class="storefront-hours__week"><caption class="screen-reader-text">%1$s</caption><tbody>%2$s</tbody></table>',
			esc_html__( 'Opening hours', 'storefront-hours' ),
			$rows
		);
	}

	private static function special_days( Schedule $schedule, string $today ): string {
		$rows = '';

		foreach ( $schedule->special as $day ) {
			if ( $day->date < $today ) {
				continue;
			}

			$rows .= sprintf(
				'<tr><th scope="row">%1$s%2$s</th><td>%3$s</td></tr>',
				esc_html( Labels::date( $day->date ) ),
				'' !== $day->label ? ' <span class="storefront-hours__reason">' . esc_html( $day->label ) . '</span>' : '',
				esc_html( Labels::ranges( $day->ranges ) )
			);
		}

		if ( '' === $rows ) {
			return '';
		}

		return sprintf(
			'<table class="storefront-hours__special"><caption>%1$s</caption><tbody>%2$s</tbody></table>',
			esc_html__( 'Special hours', 'storefront-hours' ),
			$rows
		);
	}

	/**
	 * Everything the browser needs to follow the clock, as Unix timestamps in milliseconds.
	 *
	 * @return array<string, mixed>
	 */
	private static function context( Schedule $schedule, DateTimeImmutable $now ): array {
		$periods  = ( new Timeline( $schedule ) )->periods( $now, self::DAYS_AHEAD );
		$midnight = $now->setTime( 0, 0 );
		$days     = [];

		for ( $offset = 0; $offset < self::DAYS_AHEAD; $offset++ ) {
			$day    = $midnight->modify( "+{$offset} days" );
			$days[] = [
				'from'    => $day->getTimestamp() * 1000,
				'weekday' => (int) $day->format( 'N' ),
			];
		}

		return [
			'status'     => Labels::status( $periods[0] ),
			'isOpen'     => $periods[0]->is_open,
			'isOutdated' => false,
			'today'      => (int) $now->format( 'N' ),
			'days'       => $days,
			'periods'    => array_map(
				static fn ( Period $period ): array => [
					'from'   => $period->from->getTimestamp() * 1000,
					'isOpen' => $period->is_open,
					'status' => Labels::status( $period ),
				],
				$periods
			),
			'validUntil' => $midnight->modify( '+' . self::DAYS_AHEAD . ' days' )->getTimestamp() * 1000,
		];
	}
}
