import { describe, expect, it } from 'vitest';

import { entryAt, untilNextChange, type TimelineData } from './timeline';

const data: TimelineData = {
	periods: [
		{ from: 100, isOpen: false, status: 'Closed' },
		{ from: 200, isOpen: true, status: 'Open' },
		{ from: 300, isOpen: false, status: 'Closed again' },
	],
	days: [
		{ from: 50, weekday: 1 },
		{ from: 250, weekday: 2 },
	],
	validUntil: 400,
};

describe( 'entryAt', () => {
	it.each( [
		[ 'before the first entry', 10, 'Closed' ],
		[ 'between changes', 150, 'Closed' ],
		[ 'exactly at a change', 200, 'Open' ],
		[ 'after the last change', 999, 'Closed again' ],
	] )( 'finds the entry %s', ( _case, now, status ) => {
		expect( entryAt( data.periods, now ).status ).toBe( status );
	} );
} );

describe( 'untilNextChange', () => {
	it.each( [
		[ 'an opening', 150, 50 ],
		[ 'midnight, when it comes before the closing time', 210, 40 ],
		[ 'the end of the data', 350, 50 ],
	] )( 'waits for %s', ( _case, now, expected ) => {
		expect( untilNextChange( data, now ) ).toBe( expected );
	} );

	it( 'stops once the data has run out', () => {
		expect( untilNextChange( data, 400 ) ).toBeNull();
	} );
} );
