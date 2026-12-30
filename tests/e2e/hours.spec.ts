import { expect, test, type Page } from '@playwright/test';

interface Period {
	from: number;
	status: string;
}

async function publishBlock( page: Page, attributes: object ) {
	await page.goto( '/wp-admin/post-new.php' );
	await page.waitForFunction( () =>
		( window as any ).wp?.blocks?.getBlockType( 'storefront-hours/hours' )
	);
	await page.evaluate( ( values ) => {
		const { blocks, data } = ( window as any ).wp;

		data.dispatch( 'core/preferences' ).set(
			'core/edit-post',
			'welcomeGuide',
			false
		);
		data.dispatch( 'core/editor' ).editPost( {
			status: 'publish',
			title: 'Visit us',
		} );
		data.dispatch( 'core/block-editor' ).insertBlock(
			blocks.createBlock( 'storefront-hours/hours', values )
		);
	}, attributes );
}

async function saveAndGetLink( page: Page ): Promise< string > {
	return page.evaluate( async () => {
		const { data } = ( window as any ).wp;
		await data.dispatch( 'core/editor' ).savePost();
		return data.select( 'core/editor' ).getPermalink();
	} );
}

const weekdays = Object.fromEntries(
	[ 'mon', 'tue', 'wed', 'thu', 'fri' ].map( ( day ) => [
		day,
		[ { opens: '09:00', closes: '17:00' } ],
	] )
);

test( 'an editor can set hours that visitors then see', async ( { page } ) => {
	await publishBlock( page, { locationName: 'Corner Bakery' } );

	const canvas = page.frameLocator( 'iframe[name="editor-canvas"]' );
	await canvas.getByRole( 'button', { name: 'Add hours to Monday' } ).click();
	await canvas.getByLabel( 'Monday opens at' ).fill( '08:30' );
	await canvas
		.getByRole( 'button', { name: 'Copy Monday to Friday' } )
		.click();
	await canvas.getByRole( 'button', { name: 'Add special day' } ).click();
	await canvas.getByLabel( 'Date' ).fill( '2099-12-25' );
	await canvas.getByLabel( 'Reason' ).fill( 'Christmas <3' );

	await page
		.getByRole( 'toolbar', { name: 'Block tools' } )
		.getByRole( 'button', { name: 'Preview' } )
		.click();
	await expect( canvas.getByText( 'Christmas <3' ) ).toBeVisible();

	await page.goto( await saveAndGetLink( page ) );

	const row = ( name: string | RegExp ) => page.getByRole( 'row', { name } );
	await expect( page.getByText( 'Corner Bakery' ) ).toBeVisible();
	await expect( row( 'Friday' ) ).toContainText( '8:30 am to 5:00 pm' );
	await expect( row( 'Sunday' ) ).toContainText( 'Closed' );
	await expect( row( /Christmas <3/ ) ).toContainText( 'Closed' );
} );

test( 'the status follows the clock on an open page', async ( {
	context,
	page,
} ) => {
	await publishBlock( page, { hours: weekdays } );
	const link = await saveAndGetLink( page );
	await page.goto( link );

	const { periods, validUntil } = JSON.parse(
		( await page
			.locator( '.wp-block-storefront-hours-hours' )
			.getAttribute( 'data-wp-context' ) ) as string
	);
	const [ , before, after ]: Period[] = periods;

	const visitAt = async ( moment: number ) => {
		const visit = await context.newPage();
		await visit.addInitScript( ( target ) => {
			const realNow = Date.now.bind( Date );
			const offset = target - realNow();
			Date.now = () => realNow() + offset;
		}, moment );
		await visit.goto( link );
		return visit.locator( '.storefront-hours__status' );
	};

	expect( after.status ).not.toBe( before.status );

	const status = await visitAt( after.from - 5000 );
	await expect( status ).toHaveText( before.status );
	await expect( status ).toHaveText( after.status, { timeout: 10_000 } );

	// A copy cached for too long hides the status instead of showing a wrong one.
	await expect( await visitAt( validUntil + 1000 ) ).toBeHidden();
} );

test( 'search engines get valid structured data', async ( { page } ) => {
	await publishBlock( page, {
		locationName: '</script><b>Bakery</b>',
		hours: { ...weekdays, sat: [ { opens: '00:00', closes: '00:00' } ] },
	} );
	await page.goto( await saveAndGetLink( page ) );

	const json = await page
		.locator( 'script[type="application/ld+json"]' )
		.textContent();
	const data = JSON.parse( json as string );

	expect( data.name ).toBe( '</script><b>Bakery</b>' );
	expect( data.openingHoursSpecification ).toHaveLength( 6 );
	expect( data.openingHoursSpecification[ 5 ] ).toMatchObject( {
		opens: '00:00',
		closes: '23:59',
	} );
} );
