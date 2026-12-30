interface Entry {
	from: number;
}

export interface PeriodEntry extends Entry {
	isOpen: boolean;
	status: string;
}

export interface DayEntry extends Entry {
	weekday: number;
}

export interface TimelineData {
	periods: PeriodEntry[];
	days: DayEntry[];
	validUntil: number;
}

/**
 * Finds the entry that applies at a moment, in a list ordered by start time.
 *
 * A visitor's clock can run slightly behind the server, so a moment before the
 * first entry counts as the first entry.
 *
 * @param entries Entries ordered by start time, with at least one entry.
 * @param now     Moment in milliseconds.
 */
export function entryAt< T extends Entry >( entries: T[], now: number ): T {
	return entries.filter( ( { from } ) => from <= now ).pop() ?? entries[ 0 ];
}

/**
 * Milliseconds until the display has to change, or null once nothing is left.
 *
 * @param data Timeline sent by the server.
 * @param now  Moment in milliseconds.
 */
export function untilNextChange(
	data: TimelineData,
	now: number
): number | null {
	const changes = [
		...data.periods.map( ( { from } ) => from ),
		...data.days.map( ( { from } ) => from ),
		data.validUntil,
	].filter( ( moment ) => moment > now );

	return changes.length ? Math.min( ...changes ) - now : null;
}
