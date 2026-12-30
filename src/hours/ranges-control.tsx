import { Button, TextControl } from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';
import { closeSmall, plus } from '@wordpress/icons';

import type { TimeRange } from './types';

interface Props {
	/** What the times belong to, read out by screen readers. */
	label: string;
	ranges: TimeRange[];
	onChange: ( ranges: TimeRange[] ) => void;
}

export default function RangesControl( { label, ranges, onChange }: Props ) {
	const update = ( index: number, change: Partial< TimeRange > ) =>
		onChange(
			ranges.map( ( range, position ) =>
				position === index ? { ...range, ...change } : range
			)
		);

	return (
		<div className="storefront-hours-ranges">
			{ ranges.length === 0 && (
				<span className="storefront-hours-ranges__closed">
					{ __( 'Closed', 'storefront-hours' ) }
				</span>
			) }
			{ ranges.map( ( range, index ) => (
				<div className="storefront-hours-ranges__row" key={ index }>
					<TextControl
						type="time"
						hideLabelFromVision
						label={ sprintf(
							/* translators: %s: day name. */
							__( '%s opens at', 'storefront-hours' ),
							label
						) }
						value={ range.opens }
						onChange={ ( opens ) => update( index, { opens } ) }
						__next40pxDefaultSize
					/>
					<TextControl
						type="time"
						hideLabelFromVision
						label={ sprintf(
							/* translators: %s: day name. */
							__( '%s closes at', 'storefront-hours' ),
							label
						) }
						value={ range.closes }
						onChange={ ( closes ) => update( index, { closes } ) }
						__next40pxDefaultSize
					/>
					<Button
						icon={ closeSmall }
						label={ sprintf(
							/* translators: %s: day name. */
							__(
								'Remove these hours from %s',
								'storefront-hours'
							),
							label
						) }
						onClick={ () =>
							onChange(
								ranges.filter(
									( _range, position ) => position !== index
								)
							)
						}
					/>
				</div>
			) ) }
			<Button
				icon={ plus }
				size="small"
				label={ sprintf(
					/* translators: %s: day name. */
					__( 'Add hours to %s', 'storefront-hours' ),
					label
				) }
				onClick={ () =>
					onChange( [
						...ranges,
						{ opens: '09:00', closes: '17:00' },
					] )
				}
			/>
		</div>
	);
}
