import {
	BlockControls,
	InspectorControls,
	useBlockProps,
} from '@wordpress/block-editor';
import type { BlockEditProps } from '@wordpress/blocks';
import {
	Button,
	Disabled,
	PanelBody,
	TextControl,
	ToggleControl,
	ToolbarButton,
	ToolbarGroup,
} from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { ServerSideRender } from '@wordpress/server-side-render';

import metadata from './block.json';
import RangesControl from './ranges-control';
import type { Attributes, DayKey, SpecialDay } from './types';

const DAYS: [ DayKey, string ][] = [
	[ 'mon', __( 'Monday', 'storefront-hours' ) ],
	[ 'tue', __( 'Tuesday', 'storefront-hours' ) ],
	[ 'wed', __( 'Wednesday', 'storefront-hours' ) ],
	[ 'thu', __( 'Thursday', 'storefront-hours' ) ],
	[ 'fri', __( 'Friday', 'storefront-hours' ) ],
	[ 'sat', __( 'Saturday', 'storefront-hours' ) ],
	[ 'sun', __( 'Sunday', 'storefront-hours' ) ],
];

const isTimezone = ( value: string ) => {
	try {
		new Intl.DateTimeFormat( 'en', { timeZone: value } );
		return true;
	} catch {
		return false;
	}
};

export default function Edit( {
	attributes,
	setAttributes,
}: BlockEditProps< Attributes > ) {
	const {
		hours,
		locationName,
		showStatus,
		specialDays,
		structuredData,
		timezone,
	} = attributes;
	const [ isPreview, setIsPreview ] = useState( false );
	const blockProps = useBlockProps();

	const updateSpecialDay = ( index: number, change: Partial< SpecialDay > ) =>
		setAttributes( {
			specialDays: specialDays.map( ( day, position ) =>
				position === index ? { ...day, ...change } : day
			),
		} );

	const copyMondayToWeekdays = () => {
		const monday = hours.mon ?? [];

		setAttributes( {
			hours: {
				...hours,
				tue: monday,
				wed: monday,
				thu: monday,
				fri: monday,
			},
		} );
	};

	return (
		<div { ...blockProps }>
			<BlockControls>
				<ToolbarGroup>
					<ToolbarButton
						isPressed={ isPreview }
						onClick={ () => setIsPreview( ! isPreview ) }
					>
						{ __( 'Preview', 'storefront-hours' ) }
					</ToolbarButton>
				</ToolbarGroup>
			</BlockControls>

			<InspectorControls>
				<PanelBody title={ __( 'Location', 'storefront-hours' ) }>
					<TextControl
						label={ __( 'Name', 'storefront-hours' ) }
						value={ locationName }
						onChange={ ( value ) =>
							setAttributes( { locationName: value } )
						}
						__next40pxDefaultSize
					/>
					<TextControl
						label={ __( 'Timezone', 'storefront-hours' ) }
						help={
							timezone && ! isTimezone( timezone )
								? __(
										'This timezone is unknown, so the site timezone is used.',
										'storefront-hours'
									)
								: __(
										'For example Europe/Belgrade. Leave empty to use the site timezone.',
										'storefront-hours'
									)
						}
						value={ timezone }
						onChange={ ( value ) =>
							setAttributes( { timezone: value.trim() } )
						}
						__next40pxDefaultSize
					/>
				</PanelBody>
				<PanelBody title={ __( 'Display', 'storefront-hours' ) }>
					<ToggleControl
						label={ __( 'Show live status', 'storefront-hours' ) }
						checked={ showStatus }
						onChange={ ( value ) =>
							setAttributes( { showStatus: value } )
						}
					/>
					<ToggleControl
						label={ __(
							'Describe hours to search engines',
							'storefront-hours'
						) }
						help={ __(
							'Needs a location name.',
							'storefront-hours'
						) }
						checked={ structuredData }
						onChange={ ( value ) =>
							setAttributes( { structuredData: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>

			{ isPreview ? (
				<Disabled>
					<ServerSideRender
						block={ metadata.name }
						attributes={ attributes }
					/>
				</Disabled>
			) : (
				<div className="storefront-hours-editor">
					{ DAYS.map( ( [ key, label ] ) => (
						<div
							className="storefront-hours-editor__day"
							key={ key }
						>
							<span>{ label }</span>
							<RangesControl
								label={ label }
								ranges={ hours[ key ] ?? [] }
								onChange={ ( ranges ) =>
									setAttributes( {
										hours: { ...hours, [ key ]: ranges },
									} )
								}
							/>
						</div>
					) ) }
					<Button
						variant="secondary"
						onClick={ copyMondayToWeekdays }
					>
						{ __( 'Copy Monday to Friday', 'storefront-hours' ) }
					</Button>

					<p className="storefront-hours-editor__heading">
						{ __(
							'Holidays and special days',
							'storefront-hours'
						) }
					</p>
					{ specialDays.map( ( day, index ) => (
						<div
							className="storefront-hours-editor__special"
							key={ index }
						>
							<TextControl
								type="date"
								label={ __( 'Date', 'storefront-hours' ) }
								value={ day.date }
								onChange={ ( date ) =>
									updateSpecialDay( index, { date } )
								}
								__next40pxDefaultSize
							/>
							<TextControl
								label={ __( 'Reason', 'storefront-hours' ) }
								value={ day.label }
								onChange={ ( label ) =>
									updateSpecialDay( index, { label } )
								}
								__next40pxDefaultSize
							/>
							<RangesControl
								label={
									day.label ||
									day.date ||
									__( 'special day', 'storefront-hours' )
								}
								ranges={ day.ranges }
								onChange={ ( ranges ) =>
									updateSpecialDay( index, { ranges } )
								}
							/>
							<Button
								variant="tertiary"
								isDestructive
								onClick={ () =>
									setAttributes( {
										specialDays: specialDays.filter(
											( _day, position ) =>
												position !== index
										),
									} )
								}
							>
								{ __( 'Remove day', 'storefront-hours' ) }
							</Button>
						</div>
					) ) }
					<Button
						variant="secondary"
						onClick={ () =>
							setAttributes( {
								specialDays: [
									...specialDays,
									{ date: '', label: '', ranges: [] },
								],
							} )
						}
					>
						{ __( 'Add special day', 'storefront-hours' ) }
					</Button>
				</div>
			) }
		</div>
	);
}
