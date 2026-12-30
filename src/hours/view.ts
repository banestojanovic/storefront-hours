import { getContext, store, withScope } from '@wordpress/interactivity';

import { entryAt, untilNextChange, type TimelineData } from './timeline';

interface BlockContext extends TimelineData {
	status: string;
	isOpen: boolean;
	isOutdated: boolean;
	today: number;
}

interface RowContext extends BlockContext {
	weekday: number;
	current: 'date' | false;
}

function refresh( context: BlockContext ) {
	const now = Date.now();
	const period = entryAt( context.periods, now );

	context.status = period.status;
	context.isOpen = period.isOpen;
	context.today = entryAt( context.days, now ).weekday;
	context.isOutdated = now >= context.validUntil;
}

store( 'storefront-hours', {
	callbacks: {
		keepCurrent() {
			const context = getContext< BlockContext >();
			let timer: ReturnType< typeof setTimeout > | undefined;

			const update = withScope( () => {
				clearTimeout( timer );
				refresh( context );

				const delay = untilNextChange( context, Date.now() );

				if ( delay !== null ) {
					timer = setTimeout( update, delay );
				}
			} );

			// Timers pause while a laptop sleeps, so check again when the tab returns.
			const onVisible = () => {
				if ( document.visibilityState === 'visible' ) {
					update();
				}
			};

			update();
			document.addEventListener( 'visibilitychange', onVisible );

			return () => {
				clearTimeout( timer );
				document.removeEventListener( 'visibilitychange', onVisible );
			};
		},
		markToday() {
			const context = getContext< RowContext >();
			context.current =
				context.weekday === context.today ? 'date' : false;
		},
	},
} );
