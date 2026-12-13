/**
  * End-to-end checks: simplified menu, full-menu switch, branding, login
 * page, the variations editor, the product editor and the Products list. Runs against any WordPress + WooCommerce site with the plugin
 * active (wp-env by default) and the store from bin/seed.php.
 *
 *   BASE_URL=http://localhost:8888 WP_USER=admin WP_PASS=password npm run test:e2e
 */
import { chromium } from 'playwright';
import fs, { mkdirSync, readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';

const BASE = process.env.BASE_URL ?? 'http://localhost:8888';
const USER = process.env.WP_USER ?? 'admin';
const PASS = process.env.WP_PASS ?? 'password';
const SHOTS =
	process.env.SCREENSHOTS ??
	new URL( './screenshots/', import.meta.url ).pathname;
mkdirSync( SHOTS, { recursive: true } );

const results = [];
async function step( name, fn ) {
	try {
		await fn();
		results.push( [ 'PASS', name ] );
	} catch ( e ) {
		results.push( [
			'FAIL',
			name,
			e.message.split( '\n' ).slice( 0, 12 ).join( '\n      ' ),
		] );
	}
}

const browser = await chromium.launch(
	process.env.CHROME_PATH ? { executablePath: process.env.CHROME_PATH } : {}
);
const context = await browser.newContext( {
	viewport: { width: 1440, height: 1000 },
	deviceScaleFactor: 2,
} );
// Only talk to the test site: outside requests (Gravatar, WooCommerce.com) can hang in CI.
await context.route( '**/*', ( route ) =>
	route.request().url().startsWith( BASE ) ||
	route.request().url().startsWith( 'data:' )
		? route.continue()
		: route.abort()
);
context.setDefaultNavigationTimeout( 60000 );
const page = await context.newPage();
const errors = [];
page.on( 'pageerror', ( e ) =>
	errors.push(
		`${ e.message } (${ page.url().replace( BASE, '' ) }) ${ ( e.stack ?? '' ).split( '\n' )[ 1 ]?.trim() ?? '' }`.trim()
	)
);

const visibleMenu = () =>
	page.$$eval( '#adminmenu > li', ( items ) =>
		items
			.filter(
				( li ) =>
					li.id !== 'collapse-menu' &&
					getComputedStyle( li ).display !== 'none'
			)
			.map( ( li ) =>
				li.classList.contains( 'wp-menu-separator' )
					? '—' + ( li.textContent.trim() || 'separator' )
					: li
							.querySelector( '.wp-menu-name' )
							?.childNodes[ 0 ]?.textContent.trim()
			)
	);

async function login( user = USER, pass = PASS ) {
	await context.clearCookies();
	await page.goto( `${ BASE }/wp-login.php`, {
		waitUntil: 'domcontentloaded',
	} );
	await page.fill( '#user_login', user );
	await page.fill( '#user_pass', pass );
	await page.click( '#wp-submit' );
	await page.waitForURL( /wp-admin/, { waitUntil: 'domcontentloaded' } );
}

async function clickToggle() {
	await Promise.all( [
		// The switch redirects back to the same URL, so wait for the new document.
		page
			.waitForResponse( ( r ) => r.url().includes( 'admin-post.php' ) )
			.then( () => page.waitForEvent( 'load' ) ),
		page.click( '#adminmenu li.sawc-menu-toggle > a' ),
	] );
}

await login();

// A previous run may have stopped while the full menu was on.
await page.goto( `${ BASE }/wp-admin/index.php`, {
	waitUntil: 'domcontentloaded',
} );
if (
	( await page.textContent( '#adminmenu li.sawc-menu-toggle' ) )?.includes(
		'Simplified menu'
	)
) {
	await clickToggle();
}

await step( 'Simplified menu shows the design structure', async () => {
	await page.goto( `${ BASE }/wp-admin/index.php`, {
		waitUntil: 'domcontentloaded',
	} );
	assert.deepEqual( await visibleMenu(), [
		'Dashboard',
		'Orders',
		'Products',
		'Customers',
		'Coupons',
		'Marketing',
		'Analytics',
		'—Site',
		'Posts',
		'Media',
		'Pages',
		'Appearance',
		'Plugins',
		'Users',
		'Settings',
		'—separator',
		'Full WordPress menu',
	] );
	await page.screenshot( {
		path: `${ SHOTS }01-dashboard-simplified-menu.png`,
	} );
} );

await step( 'Store header shows the store name', async () => {
	assert.equal(
		await page.textContent( '.sawc-store__name' ),
		'Studio Basics'
	);
} );

await step(
	'Orders opens the WooCommerce orders screen and is highlighted',
	async () => {
		await page.click( '#adminmenu li.sawc-item-orders > a' );
		await page.waitForLoadState( 'domcontentloaded' );
		assert.match( page.url(), /page=wc-orders|post_type=shop_order/ );
		assert.ok(
			await page.$(
				'#adminmenu li.sawc-item-orders.current, #adminmenu li.sawc-item-orders.wp-has-current-submenu'
			),
			'Orders not highlighted'
		);
		await page.screenshot( { path: `${ SHOTS }02-orders.png` } );
	}
);

await step( 'Coupons opens and is highlighted', async () => {
	await page.click( '#adminmenu li.sawc-item-coupons > a' );
	await page.waitForLoadState( 'domcontentloaded' );
	assert.match( page.url(), /post_type=shop_coupon/ );
	assert.ok(
		await page.$(
			'#adminmenu li.sawc-item-coupons.current, #adminmenu li.sawc-item-coupons.wp-has-current-submenu'
		),
		'Coupons not highlighted'
	);
} );

await step(
	'Settings › WooCommerce opens WooCommerce settings under Settings',
	async () => {
		await page.goto(
			`${ BASE }/wp-admin/admin.php?page=wc-settings&tab=email`,
			{ waitUntil: 'domcontentloaded' }
		);
		assert.ok(
			await page.$(
				'#adminmenu li.sawc-item-settings.wp-has-current-submenu'
			),
			'Settings not highlighted'
		);
		const current = await page.textContent(
			'#adminmenu li.sawc-item-settings .wp-submenu li.current'
		);
		assert.equal( current?.trim(), 'WooCommerce' );
	}
);

await step( 'Editing a product keeps Products highlighted', async () => {
	await page.goto( `${ BASE }/wp-admin/edit.php?post_type=product`, {
		waitUntil: 'domcontentloaded',
	} );
	await page.click( '.wp-list-table tbody tr:first-child .row-title' );
	await page.waitForLoadState( 'domcontentloaded' );
	assert.ok(
		await page.$(
			'#adminmenu li.sawc-item-products.wp-has-current-submenu'
		)
	);
	await page.screenshot( { path: `${ SHOTS }03-edit-product.png` } );
} );

await step( 'Hidden pages still open (Tools)', async () => {
	const response = await page.goto( `${ BASE }/wp-admin/tools.php`, {
		waitUntil: 'domcontentloaded',
	} );
	assert.equal( response.status(), 200 );
	assert.ok( await page.$( 'h1:has-text("Tools")' ) );
} );

await step( 'Full WordPress menu switch and back', async () => {
	await page.goto( `${ BASE }/wp-admin/index.php`, {
		waitUntil: 'domcontentloaded',
	} );
	await clickToggle();
	const full = await visibleMenu();
	assert.ok(
		full.includes( 'WooCommerce' ) &&
			full.includes( 'Tools' ) &&
			full.includes( 'Comments' ),
		full.join( ',' )
	);
	assert.equal( full.at( -1 ), 'Simplified menu' );
	await page.screenshot( { path: `${ SHOTS }04-full-wordpress-menu.png` } );
	await clickToggle();
	assert.ok( ( await visibleMenu() ).includes( 'Full WordPress menu' ) );
} );

await step( 'Settings › Simplified Admin › Branding renders', async () => {
	await page.goto(
		`${ BASE }/wp-admin/options-general.php?page=simplified-admin`,
		{ waitUntil: 'domcontentloaded' }
	);
	await page.waitForSelector( '.sawc-settings' );
	// Start from WordPress defaults so earlier runs don't matter.
	if ( await page.evaluate( () => window.sawcSettings.branding.enabled ) ) {
		await page.click(
			'.sawc-savebar button:has-text("Reset to WordPress default")'
		);
		await Promise.all( [
			page.waitForEvent( 'load' ),
			page.click( '.sawc-savebar .sawc-button--primary' ),
		] );
		await page.waitForSelector( '.sawc-settings' );
	}
	assert.equal(
		await page.evaluate( () => window.sawcSettings.branding.enabled ),
		false
	);
	await page.screenshot( {
		path: `${ SHOTS }05-branding-settings.png`,
		fullPage: true,
	} );
} );

await step(
	'Choosing brand colours updates the preview and warns on light colours',
	async () => {
		await page.fill(
			'.sawc-field:has-text("Primary colour") .sawc-color__hex',
			'#9EBAA0'
		);
		await page.waitForSelector( '.sawc-color__warning' );
		await page.click( '.sawc-color__warning .sawc-link-button' );
		await page.waitForFunction(
			() =>
				document.querySelector( '.sawc-field .sawc-color__hex' )
					?.value === '#677968'
		);
		assert.equal( await page.$( '.sawc-color__warning' ), null );

		await page.fill(
			'.sawc-field:has-text("Primary colour") .sawc-color__hex',
			'#2F5D50'
		);
		await page.fill(
			'.sawc-field:has-text("Menu background") .sawc-color__hex',
			'#1E2522'
		);
		assert.ok(
			await page.$( '.sawc-preview .sawc-badge:has-text("Unsaved")' )
		);
		const previewBg = await page.$eval(
			'.sawc-preview__item.is-current',
			( el ) => getComputedStyle( el ).backgroundColor
		);
		assert.equal( previewBg, 'rgb(47, 93, 80)' );
		await page.screenshot( {
			path: `${ SHOTS }06-branding-edited.png`,
			fullPage: true,
		} );
	}
);

await step( 'Saving applies the brand to the whole admin', async () => {
	await Promise.all( [
		page.waitForEvent( 'load' ),
		page.click( '.sawc-savebar .sawc-button--primary' ),
	] );
	await page.waitForSelector( '.sawc-settings' );
	const brand = await page.evaluate( () =>
		getComputedStyle( document.documentElement )
			.getPropertyValue( '--sawc-brand' )
			.trim()
	);
	assert.equal( brand, '#2F5D50' );
	const menuBg = await page.$eval(
		'#adminmenuwrap',
		( el ) => getComputedStyle( el ).backgroundColor
	);
	assert.equal( menuBg, 'rgb(30, 37, 34)' );
	await page.goto( `${ BASE }/wp-admin/index.php`, {
		waitUntil: 'domcontentloaded',
	} );
	const current = await page.$eval(
		'#adminmenu li.wp-has-current-submenu > a.menu-top, #adminmenu li.current > a.menu-top',
		( el ) => getComputedStyle( el ).backgroundColor
	);
	assert.equal( current, 'rgb(47, 93, 80)' );
	// Primary buttons keep readable text (white on the brand colour).
	const draft = await page.$eval(
		'#save-post',
		( el ) => getComputedStyle( el ).color
	);
	assert.equal( draft, 'rgb(255, 255, 255)' );
	await page.screenshot( { path: `${ SHOTS }07-dashboard-branded.png` } );
} );

// Variations editor (Products › edit a variable product › Attributes & variations).
// These steps use WooCommerce's classic product screen, where the editor is a
// tab in the Product data box; the simplified product editor is tested below.

await step( 'Switching to the classic product screen', async () => {
	const edit = `${ BASE }/wp-admin/post.php?post=${ await productId( 'Essential Organic T-Shirt' ) }&action=edit`;
	await page.goto( edit, { waitUntil: 'load' } );
	const url = await page.evaluate( () => window.sawcProduct?.classicUrl );
	if ( url ) {
		await page.goto( url, { waitUntil: 'load' } );
		await page.goto( edit, { waitUntil: 'load' } );
	}
	assert.equal( await page.evaluate( () => document.body.classList.contains( 'sawc-product-editor' ) ), false );
	assert.equal( await page.locator( 'text=Use the simplified product editor' ).count(), 1 );
} );

async function productId( title ) {
	await page.goto( `${ BASE }/wp-admin/edit.php?post_type=product&s=${ encodeURIComponent( title ) }`, { waitUntil: 'domcontentloaded' } );
	const href = await page.getAttribute( `.row-title:text-is("${ title }")`, 'href' );
	return new URL( href, BASE ).searchParams.get( 'post' );
}

const rowPrice = ( title ) =>
	page.inputValue( `.sawc-row:has(.sawc-row__title:text-is("${ title }")) .sawc-money input >> nth=0` );

async function openTshirt() {
	await page.goto( `${ BASE }/wp-admin/edit.php?post_type=product&s=Essential`, { waitUntil: 'domcontentloaded' } );
	await page.click( '.row-title:has-text("Essential Organic T-Shirt")' );
	await page.waitForLoadState( 'load' );
	await page.click( '.sawc_variants_options a' );
	await page.waitForSelector( '.sawc-row' );
}

async function updateProduct() {
	await Promise.all( [
		page.waitForURL( /message=\d+/, { waitUntil: 'load' } ),
		page.click( '.sawc-savebar-dark .sawc-button--primary' ),
	] );
	await page.click( '.sawc_variants_options a' );
}

await step( 'Variations editor lists the variations grouped by colour', async () => {
	await openTshirt();
	assert.equal( await page.locator( '.sawc-row' ).count(), 12 );
	assert.equal( ( await page.textContent( '.sawc_variants_options .sawc-tab-count' ) )?.trim(), '12' );
	assert.equal( await page.locator( '.sawc-group__header' ).count(), 3 );
	// WooCommerce's own Attributes and Variations tabs are hidden for variable products.
	assert.equal( await page.isVisible( '.attribute_options' ), false );
	assert.equal( await page.isVisible( '.variations_options' ), false );
	await page.screenshot( { path: `${ SHOTS }10-variations-editor.png`, fullPage: true } );
} );

await step( 'Changing a price and adding a colour saves with Update', async () => {
	await page.fill( '.sawc-row:has(.sawc-row__title:text-is("Black / M")) .sawc-money input >> nth=0', '27.95' );
	const colorInput = page.locator( '.sawc-attribute:has(input[value="Color"]) .sawc-values__input' );
	await colorInput.fill( 'Olive' );
	await colorInput.press( 'Enter' );
	assert.equal( await page.locator( '.sawc-row' ).count(), 16 );
	assert.equal( await page.locator( '.sawc-row .sawc-new' ).count(), 4 );
	assert.match( await page.textContent( '.sawc-savebar-dark__count' ), /\d+ unsaved change/ );
	await updateProduct();
	await page.waitForSelector( '.sawc-row' );
	assert.equal( await page.locator( '.sawc-row' ).count(), 16 );
	assert.equal( await page.locator( '.sawc-row .sawc-new' ).count(), 0 );
	assert.equal( await rowPrice( 'Black / M' ), '27.95' );
	assert.equal( await page.isVisible( '.sawc-savebar-dark' ), false );
} );

await step( 'Removing the colour again deletes its variations', async () => {
	await page.click( '.sawc-chip:has-text("Olive") .sawc-chip__remove' );
	await page.fill( '.sawc-row:has(.sawc-row__title:text-is("Black / M")) .sawc-money input >> nth=0', '29.95' );
	assert.equal( await page.locator( '.sawc-row' ).count(), 12 );
	await updateProduct();
	await page.waitForSelector( '.sawc-row' );
	assert.equal( await page.locator( '.sawc-row' ).count(), 12 );
	assert.equal( await rowPrice( 'Black / M' ), '29.95' );
} );

const row = ( title ) => `.sawc-row:has(.sawc-row__title:text-is("${ title }"))`;
const chips = ( attribute ) =>
	page.locator( `.sawc-attribute:has(input[value="${ attribute }"]) .sawc-chip__label` ).allTextContents();

async function discard() {
	await page.click( '.sawc-savebar-dark .sawc-button--secondary' );
	await page.waitForSelector( '.sawc-savebar-dark', { state: 'detached' } );
}

await step( 'Bulk edit adjusts the prices of a group with a preview', async () => {
	await page.click( '.sawc-group__header:has-text("Black") .sawc-link-button:has-text("Edit group")' );
	assert.match( await page.textContent( '.sawc-bulkbar__count' ), /4 variations selected/ );
	await page.click( '.sawc-bulkbar__action:has-text("Adjust price")' );
	await page.fill( '.sawc-amount input', '10' );
	assert.match( await page.textContent( '.sawc-preview' ), /32\.95/ );
	await page.screenshot( { path: `${ SHOTS }12-bulk-edit.png` } );
	await page.click( '.sawc-popover button:has-text("Apply to 4 variations")' );
	assert.equal( await rowPrice( 'Black / M' ), '32.95' );
	assert.equal( await rowPrice( 'Sand / M' ), '29.95' );
	await page.click( '.sawc-bulkbar__clear' );
	await discard();
	assert.equal( await rowPrice( 'Black / M' ), '29.95' );
} );

await step( 'A deleted variation stays deleted and can be restored', async () => {
	await page.check( '[aria-label="Select White / XL"]' );
	await page.click( '.sawc-bulkbar__delete' );
	await page.click( '.sawc-popover button.is-danger' );
	assert.equal( await page.locator( '.sawc-row' ).count(), 11 );
	await updateProduct();
	await page.waitForSelector( '.sawc-row' );
	assert.equal( await page.locator( '.sawc-row' ).count(), 11 );
	assert.match( await page.textContent( '.sawc-attributes__summary' ), /1 deleted = 11 variations/ );
	await page.click( '.sawc-attributes__summary button:has-text("Restore")' );
	assert.equal( await page.locator( '.sawc-row' ).count(), 12 );
	await page.fill( `${ row( 'White / XL' ) } [aria-label="SKU of White / XL"]`, 'ESSENT-W-XL' );
	await page.fill( `${ row( 'White / XL' ) } [aria-label="Stock of White / XL"]`, '3' );
	await updateProduct();
	await page.waitForSelector( '.sawc-row' );
	assert.equal( await page.locator( '.sawc-row' ).count(), 12 );
} );

await step( 'The row menu sets a weight and turns a variation off', async () => {
	await page.click( `${ row( 'Sand / S' ) } .sawc-row-menu button` );
	await page.click( '.sawc-menu button:has-text("Weight & shipping")' );
	await page.fill( '.sawc-row-menu .sawc-unit-input input >> nth=0', '0,3' );
	await page.click( '.sawc-row-menu .sawc-button--primary' );
	await page.click( `${ row( 'Sand / S' ) } .sawc-row-menu button` );
	await page.click( '.sawc-menu button:has-text("Turn off")' );
	assert.match( await page.textContent( row( 'Sand / S' ) ), /Not for sale/ );
	await updateProduct();
	await page.waitForSelector( '.sawc-row' );
	assert.match( await page.textContent( row( 'Sand / S' ) ), /Not for sale/ );
	await page.click( `${ row( 'Sand / S' ) } .sawc-row-menu button` );
	await page.click( '.sawc-menu button:has-text("Weight & shipping")' );
	assert.equal( await page.inputValue( '.sawc-row-menu .sawc-unit-input input >> nth=0' ), '0.3' );
	// Back to how it was.
	await page.fill( '.sawc-row-menu .sawc-unit-input input >> nth=0', '' );
	await page.click( '.sawc-row-menu .sawc-button--primary' );
	await page.click( `${ row( 'Sand / S' ) } .sawc-row-menu button` );
	await page.click( '.sawc-menu button:has-text("Turn on")' );
	await updateProduct();
	await page.waitForSelector( '.sawc-row' );
	assert.match( await page.textContent( row( 'Sand / S' ) ), /In stock/ );
} );

await step( 'CSV export and import update the table', async () => {
	await page.click( '.sawc-csv > .sawc-link-button' );
	const [ download ] = await Promise.all( [
		page.waitForEvent( 'download' ),
		page.click( '.sawc-csv button:has-text("Download CSV")' ),
	] );
	assert.match( download.suggestedFilename(), /essential-organic-t-shirt-variations\.csv/ );
	const exported = fs.readFileSync( await download.path(), 'utf8' );
	assert.match( exported, /^\uFEFFColor,Size,Enabled,Price/ );
	assert.match( exported, /Black,L,yes,29\.95/ );
	await page.setInputFiles( '.sawc-csv input[type=file]', {
		name: 'prices.csv',
		mimeType: 'text/csv',
		buffer: Buffer.from( 'Color;Size;Price\nBlack;L;31,50\nPurple;S;1\n' ),
	} );
	assert.match( await page.textContent( '.sawc-csv__result' ), /Updated 1 variation/ );
	assert.match( await page.textContent( '.sawc-csv__result' ), /: 3\./ );
	await page.keyboard.press( 'Escape' );
	assert.equal( await rowPrice( 'Black / L' ), '31.50' );
	await discard();
} );

await step( 'Values and attributes reorder with the keyboard', async () => {
		const before = await chips( 'Size' );
	const swapped = [ before[ 1 ], before[ 0 ], ...before.slice( 2 ) ];
	const chip = ( label ) => page.locator( `.sawc-attribute:has(input[value="Size"]) .sawc-chip__label:text-is("${ label }")` );
	await chip( before[ 0 ] ).press( 'Alt+ArrowRight' );
	assert.deepEqual( await chips( 'Size' ), swapped );
	await page.locator( '.sawc-grip >> nth=0' ).press( 'ArrowDown' );
	assert.equal( await page.inputValue( '.sawc-attribute__name input >> nth=0' ), 'Size' );
	await page.locator( '.sawc-grip >> nth=1' ).press( 'ArrowUp' );
	assert.equal( await page.inputValue( '.sawc-attribute__name input >> nth=0' ), 'Color' );
		await updateProduct();
	await page.waitForSelector( '.sawc-row' );
	assert.deepEqual( await chips( 'Size' ), swapped );
	// Back to how it was.
	await chip( before[ 0 ] ).press( 'Alt+ArrowLeft' );
	await updateProduct();
	await page.waitForSelector( '.sawc-row' );
	assert.deepEqual( await chips( 'Size' ), before );
} );

await step( 'A new product starts from the Clothing template', async () => {
	await page.goto( `${ BASE }/wp-admin/post-new.php?post_type=product`, { waitUntil: 'load' } );
	await page.fill( '#title', 'E2E Variable Tee' );
	await page.selectOption( '#product-type', 'variable' );
	await page.click( '.sawc_variants_options a' );
	await page.waitForSelector( '.sawc-empty' );
	await page.screenshot( { path: `${ SHOTS }11-variations-empty.png` } );
	await page.click( '.sawc-empty button:has-text("Clothing (Size + Color)")' );
	const rows = page.locator( '.sawc-row' );
	assert.equal( await rows.count(), 8 );
	for ( let i = 0; i < 8; i++ ) {
		await rows.nth( i ).locator( '.sawc-money input' ).first().fill( '20' );
	}
	await updateProduct();
	await page.waitForSelector( '.sawc-row' );
	assert.equal( await page.locator( '.sawc-row' ).count(), 8 );
	assert.equal( await page.inputValue( '#original_post_status' ), 'publish' );
	// Clean up.
	await Promise.all( [ page.waitForURL( /trashed=1/ ), page.click( '#delete-action a' ) ] );
} );

// Product page swatches (screens 04–07).

const TSHIRT_PAGE = `${ BASE }/product/essential-organic-t-shirt/`;

await step( 'Show as colour dots and buttons in the variations editor', async () => {
	await openTshirt();
	await page.selectOption( '#sawc-attr-display-pa_color', 'color' );
	await page.selectOption( '#sawc-attr-display-pa_size', 'buttons' );
	// The save bar only shows when something changed.
	if ( await page.locator( '.sawc-savebar-dark .sawc-button--primary' ).count() ) {
		await updateProduct();
	}
	assert.equal( await page.inputValue( '#sawc-attr-display-pa_color' ), 'color' );
	assert.equal( await page.inputValue( '#sawc-attr-display-pa_size' ), 'buttons' );
} );

await step( 'Product page shows swatches that drive the variation form', async () => {
	await page.goto( TSHIRT_PAGE, { waitUntil: 'load' } );
	await page.waitForSelector( '.sawc-has-swatches .sawc-swatches--color:not([hidden])' );
	assert.equal( await page.locator( 'select[name="attribute_pa_color"]' ).isVisible(), false );
	await page.click( '.sawc-swatches--color .sawc-swatch[data-value="black"]' );
	await page.click( '.sawc-swatches--buttons .sawc-swatch[data-value="m"]' );
	await page.waitForFunction( () => ! document.querySelector( '.single_add_to_cart_button' )?.classList.contains( 'disabled' ) );
	assert.equal( await page.inputValue( 'select[name="attribute_pa_color"]' ), 'black' );
	assert.equal( await page.inputValue( 'select[name="attribute_pa_size"]' ), 'm' );
	assert.match( page.url(), /color=black&size=m/ );
	assert.match( await page.textContent( 'label[for="pa_color"]' ), /: Black/ );
	assert.equal( await page.getAttribute( '.sawc-swatch[data-value="m"]', 'aria-checked' ), 'true' );
	await page.screenshot( { path: `${ SHOTS }18-swatches.png` } );
} );

await step( 'Swatches: keyboard, shareable URL and sold-out sizes', async () => {
	await page.goto( `${ TSHIRT_PAGE }?color=black`, { waitUntil: 'load' } );
	await page.waitForSelector( '.sawc-swatches--color:not([hidden])' );
	assert.equal( await page.inputValue( 'select[name="attribute_pa_color"]' ), 'black' );
	// No size is chosen up front.
	assert.equal( await page.inputValue( 'select[name="attribute_pa_size"]' ), '' );
	// Black / S is sold out in the seed data: struck through, with a tooltip.
	assert.equal( await page.locator( '.sawc-swatch.is-out[data-value="s"]' ).count(), 1 );
	assert.match( await page.getAttribute( '.sawc-swatch[data-value="s"]', 'data-tip' ), /Sold out in Black/ );
	await page.focus( '.sawc-swatch[data-value="black"]' );
	await page.keyboard.press( 'ArrowRight' );
	assert.notEqual( await page.inputValue( 'select[name="attribute_pa_color"]' ), 'black' );
	assert.equal( await page.evaluate( () => document.activeElement?.getAttribute( 'aria-checked' ) ), 'true' );
} );

await step( 'Settings › Swatches turns the swatches off and on', async () => {
	const toggle = '.sawc-toggle:has-text("Show swatches") button';
	const save = async () =>
		Promise.all( [ page.waitForEvent( 'load' ), page.click( '.sawc-savebar .sawc-button--primary' ) ] );
	await page.goto( `${ BASE }/wp-admin/options-general.php?page=simplified-admin#swatches`, { waitUntil: 'load' } );
	await page.click( toggle );
	await save();
	await page.goto( TSHIRT_PAGE, { waitUntil: 'load' } );
	assert.equal( await page.locator( '.sawc-swatches' ).count(), 0 );
	assert.equal( await page.locator( 'select[name="attribute_pa_color"]' ).isVisible(), true );
	await page.goto( `${ BASE }/wp-admin/options-general.php?page=simplified-admin#swatches`, { waitUntil: 'load' } );
	await page.click( toggle );
	await save();
	await page.goto( TSHIRT_PAGE, { waitUntil: 'load' } );
	assert.equal( await page.locator( '.sawc-swatches' ).count(), 2 );
} );

// Usage data: only in builds with an endpoint (SAWC_USAGE_ENDPOINT); skipped otherwise.
await step( 'Settings › Usage data shows what is sent and saves the choice', async () => {
	await page.goto( `${ BASE }/wp-admin/options-general.php?page=simplified-admin`, { waitUntil: 'load' } );
	const tab = page.locator( '.sawc-tabs__tab[href="#usage"]' );
	if ( ! ( await tab.count() ) ) {
		return;
	}
	await tab.click();
	const toggle = page.locator( '.sawc-toggle:has-text("Send anonymous usage data") button' );
	const was = await toggle.getAttribute( 'aria-checked' );
	await page.click( 'text=Show the data as it would be sent now' );
	const data = JSON.parse( await page.locator( '.sawc-usage__data' ).innerText() );
	assert.equal( data.schema, 1 );
	assert.ok( data.env.wp && data.env.plugin );
	// Nothing that identifies the store.
	const text = JSON.stringify( data );
	assert.ok( ! text.includes( '127.0.0.1' ) && ! text.includes( 'localhost' ) && ! text.includes( 'Studio Basics' ) );

	const save = async () =>
		Promise.all( [ page.waitForEvent( 'load' ), page.click( '.sawc-savebar .sawc-button--primary' ) ] );
	for ( let i = 0; i < 2; i++ ) {
		await toggle.click();
		await save();
		await page.locator( '.sawc-tabs__tab[href="#usage"]' ).click();
	}
	assert.equal( await toggle.getAttribute( 'aria-checked' ), was );
} );

// Simplified product editor (screens 08 and 09) and the Products list (screen 11).

await step( 'Switching back to the simplified product editor', async () => {
	const id = await productId( 'Organic Crew Socks · 3-pack' );
	await page.goto( `${ BASE }/wp-admin/post.php?post=${ id }&action=edit`, { waitUntil: 'load' } );
	await Promise.all( [
		page.waitForLoadState( 'load' ),
		page.waitForURL( /post\.php/ ),
		page.click( 'text=Use the simplified product editor' ),
	] );
	await page.waitForSelector( '.sawc-pcard' );
	assert.equal( await page.evaluate( () => document.body.classList.contains( 'sawc-product-editor' ) ), true );
} );

const card = ( title ) => page.locator( '.sawc-pcard', { has: page.locator( `.sawc-pcard__title:text-is("${ title }")` ) } );

async function updateSimplified() {
	await Promise.all( [
		page.waitForURL( /message=\d+/, { waitUntil: 'load' } ),
		page.click( '.sawc-psavebar .sawc-button--primary' ),
	] );
	await page.waitForSelector( '.sawc-pcard' );
}

await step( 'Product editor shows the cards for a simple product', async () => {
	for ( const title of [ 'Product image & gallery', 'Pricing', 'Inventory', 'Variations', 'Shipping', 'Search engine listing', 'Status', 'Categories, tags & brand', 'Linked products', 'Advanced' ] ) {
		assert.equal( await card( title ).count(), 1, title );
	}
	// WordPress's own boxes the cards replace are hidden but still in the form.
	assert.equal( await page.isVisible( '#submitdiv' ), false );
	assert.equal( await page.isVisible( '#product_catdiv' ), false );
	assert.equal( await page.locator( '#_regular_price' ).count(), 1 );
	assert.equal( await page.isVisible( '.sawc-psavebar' ), false );
	await page.screenshot( { path: `${ SHOTS }15-product-editor-simple.png`, fullPage: true } );
} );

await step( 'Price, stock and visibility save with Update', async () => {
	await page.fill( '.sawc-pcard [aria-label="Regular price"]', '16.50' );
	await page.fill( '.sawc-pcard [aria-label="Sale price"]', '12.00' );
	assert.match( await card( 'Pricing' ).textContent(), /Shown as €16\.50 → €12\.00/ );
	await card( 'Inventory' ).getByLabel( 'Track stock quantity for this product' ).check();
	await page.fill( '#sawc-stock', '33' );
	await card( 'Status' ).getByLabel( 'Featured product' ).check();
	await page.waitForSelector( '.sawc-psavebar' );
	await updateSimplified();
	assert.equal( await page.inputValue( '#_regular_price' ), '16.50' );
	assert.equal( await page.inputValue( '#_sale_price' ), '12.00' );
	assert.equal( await page.inputValue( '#sawc-stock' ), '33' );
	assert.equal( await card( 'Status' ).getByLabel( 'Featured product' ).isChecked(), true );
	// Back to how it was.
	await page.fill( '.sawc-pcard [aria-label="Regular price"]', '14.95' );
	await page.fill( '.sawc-pcard [aria-label="Sale price"]', '' );
	await card( 'Inventory' ).getByLabel( 'Track stock quantity for this product' ).uncheck();
	await card( 'Status' ).getByLabel( 'Featured product' ).uncheck();
	await updateSimplified();
	assert.equal( await page.inputValue( '#_regular_price' ), '14.95' );
} );

await step( 'A variable product edits its variations in the Variations card', async () => {
	const id = await productId( 'Essential Organic T-Shirt' );
	await page.goto( `${ BASE }/wp-admin/post.php?post=${ id }&action=edit`, { waitUntil: 'load' } );
	await page.waitForSelector( '.sawc-pcard--variations .sawc-row' );
	assert.equal( await page.locator( '.sawc-pcard--variations .sawc-row' ).count(), 12 );
	assert.equal( await card( 'Pricing' ).count(), 0 );
	const stock = '[aria-label="Stock of Black / S"]';
	const before = await page.inputValue( stock );
	await page.fill( stock, '6' );
	await page.waitForSelector( '.sawc-psavebar' );
	assert.match( await page.textContent( '.sawc-psavebar' ), /including 1 variation change/ );
	await page.screenshot( { path: `${ SHOTS }16-product-editor-variable.png` } );
	await updateSimplified();
	await page.waitForSelector( stock );
	assert.equal( await page.inputValue( stock ), '6' );
	await page.fill( stock, before );
	await updateSimplified();
	await page.waitForSelector( stock );
	assert.equal( await page.inputValue( stock ), before );
} );

// A row by its title link: other plugins' columns can mention other products.
const productRow = ( title ) =>
	page.locator( `#the-list tr:has(a.row-title:text-is("${ title }"))` );

await step( 'Products list shows status, stock and the low stock view', async () => {
	await page.goto( `${ BASE }/wp-admin/edit.php?post_type=product`, { waitUntil: 'load' } );
	assert.equal( await page.evaluate( () => document.body.classList.contains( 'sawc-product-list' ) ), true );
	const tee = productRow( 'Essential Organic T-Shirt' );
	assert.match( await tee.locator( '.sawc-type-line' ).textContent(), /Variable product · 12 variations/ );
	assert.match( await tee.locator( 'td.column-sawc_status' ).textContent(), /Published/ );
	assert.match( await tee.locator( 'td.column-sawc_stock' ).textContent(), /in stock/ );
	assert.match( await page.textContent( '.sawc-showing' ), /Showing 1–\d+ of \d+ products/ );
	await page.screenshot( { path: `${ SHOTS }17-products-list.png`, fullPage: true } );
	await Promise.all( [ page.waitForLoadState( 'load' ), page.click( '.subsubsub a:has-text("Low stock")' ) ] );
	await page.waitForURL( /sawc_stock=low/ );
	assert.ok( ( await page.locator( '#the-list tr' ).count() ) >= 1 );
	assert.equal( await productRow( 'Canvas Tote Bag' ).count(), 0 );
} );

await step( 'Double-click edits a price in the list', async () => {
	await page.goto( `${ BASE }/wp-admin/edit.php?post_type=product`, { waitUntil: 'load' } );
	const tote = productRow( 'Canvas Tote Bag' );
	const before = ( await tote.locator( '.sawc-row-data' ).getAttribute( 'data-price' ) ) ?? '';
	await tote.locator( 'td.column-price' ).dblclick();
	await tote.locator( '.sawc-inline' ).fill( 'abc' );
	await tote.locator( '.sawc-inline' ).press( 'Enter' );
	assert.match( await tote.locator( '.sawc-inline-message' ).textContent(), /valid price/ );
	await tote.locator( '.sawc-inline' ).fill( '21.95' );
	await tote.locator( '.sawc-inline' ).press( 'Enter' );
	await page.waitForFunction( () => /21\.95/.test( [ ...document.querySelectorAll( '#the-list tr' ) ].find( ( r ) => r.textContent.includes( 'Canvas Tote Bag' ) )?.querySelector( 'td.column-price' )?.textContent ?? '' ) );
	await page.reload( { waitUntil: 'load' } );
	assert.match( await tote.locator( 'td.column-price' ).textContent(), /21\.95/ );
	// Back to how it was.
	await tote.locator( 'td.column-price' ).dblclick();
	await tote.locator( '.sawc-inline' ).fill( before );
	await tote.locator( '.sawc-inline' ).press( 'Enter' );
	await page.waitForFunction( ( p ) => [ ...document.querySelectorAll( '#the-list tr' ) ].find( ( r ) => r.textContent.includes( 'Canvas Tote Bag' ) )?.querySelector( 'td.column-price' )?.textContent.includes( p ), before );
} );

// The Orders list lives at a different address with and without HPOS; take it from the menu.
let ORDERS = `${ BASE }/wp-admin/admin.php?page=wc-orders`;
await step( 'Orders menu item opens the Orders list', async () => {
	await page.goto( `${ BASE }/wp-admin/index.php`, { waitUntil: 'load' } );
	ORDERS = await page
		.locator( '#adminmenu a[href*="page=wc-orders"], #adminmenu a[href*="post_type=shop_order"]' )
		.first()
		.evaluate( ( a ) => a.href );
} );

await step( 'Orders list shows the summary, columns and selection bar', async () => {
	await page.goto( ORDERS, { waitUntil: 'load' } );
	await page.waitForSelector( '.sawc-summary' );
	assert.ok( await page.isVisible( 'th.column-sawc_status' ), 'Status column' );
	assert.ok( await page.isVisible( 'th.column-sawc_origin' ), 'Origin column' );
	assert.equal( await page.locator( 'th.column-origin' ).count(), 0, 'no second Origin column' );
	assert.match( await page.textContent( '.sawc-showing' ), /Showing 1–\d+ of \d+ orders?/ );
	await page.locator( '#the-list tr .check-column input' ).first().check();
	await page.waitForSelector( '.sawc-selbar', { state: 'visible' } );
	assert.match( await page.textContent( '.sawc-selbar__count' ), /1 order selected/ );
	assert.ok( await page.isVisible( '.sawc-selbar__trash' ), 'Move to Trash' );
	await page.screenshot( { path: `${ SHOTS }10-orders.png` } );
} );

const orderStatus = () => page.textContent( '.sawc-oheader__title .sawc-status' );
async function saveOrder() {
	await Promise.all( [
		page.waitForNavigation( { waitUntil: 'load' } ),
		page.click( '.sawc-osavebar .sawc-button--primary' ),
	] );
}

await step( 'Order screen shows the order and saves a status change', async () => {
	await page.goto( ORDERS, { waitUntil: 'load' } );
	const processing = page.locator( '#the-list tr', { has: page.locator( '.sawc-status--success' ) } ).first();
	await Promise.all( [
		page.waitForNavigation( { waitUntil: 'load' } ),
		processing.locator( '.sawc-order-link' ).click(),
	] );
	await page.waitForSelector( '.sawc-olayout' );
	assert.match( await page.textContent( '.sawc-oheader__title' ), /Order #\d+/ );
	assert.ok( ( await page.locator( '.sawc-oitem' ).count() ) > 0, 'items' );
	assert.equal( ( await orderStatus() ).trim(), 'Processing' );
	await page.selectOption( '#sawc-order-status-select', 'wc-on-hold' );
	assert.ok( await page.isVisible( '.sawc-osavebar' ), 'save bar' );
	await saveOrder();
	assert.equal( ( await orderStatus() ).trim(), 'On hold' );
	await page.screenshot( { path: `${ SHOTS }11-order.png`, fullPage: true } );
	await page.selectOption( '#sawc-order-status-select', 'wc-processing' );
	await saveOrder();
	assert.equal( ( await orderStatus() ).trim(), 'Processing' );
} );

await step( 'Order notes add without leaving the page', async () => {
	const text = `Packed and ready ${ Date.now() }`;
	await page.fill( '#sawc-note-text', text );
	await page.click( '.sawc-onote-add .sawc-button' );
	await page.waitForSelector( `.sawc-otimeline__item:first-child:has-text("${ text }")` );
	await page.reload( { waitUntil: 'load' } );
	assert.ok( await page.isVisible( `.sawc-otimeline__item:has-text("${ text }")` ), 'note kept' );
} );

await step( 'Refund and address editing open WooCommerce’s own forms', async () => {
	await page.click( '.sawc-oheader__actions button:text-is("Refund")' );
	await page.waitForSelector( '.wc-order-refund-items', { state: 'visible' } );
	await page.click( 'text=Back to summary' );
	await page.waitForSelector( '.sawc-olayout' );
	await page.click( '[aria-label="Edit shipping address"]' );
	await page.waitForSelector( '#_shipping_city', { state: 'visible' } );
	await page.click( 'text=Back to summary' );
} );

await step( 'Home dashboard shows the store overview above the widgets', async () => {
	await page.goto( `${ BASE }/wp-admin/index.php`, { waitUntil: 'load' } );
	await page.waitForSelector( '.sawc-hheader' );
	assert.match( await page.textContent( '.sawc-hheader h1' ), /^Good (morning|afternoon|evening)$/ );
	assert.equal( await page.locator( '.sawc-kpi' ).count(), 4 );
	assert.ok( ( await page.locator( '.sawc-recent tbody tr' ).count() ) > 0, 'recent orders' );
	const hit = await page.locator( '.sawc-chart__hit' ).boundingBox();
	await page.mouse.move( hit.x + hit.width / 2, hit.y + hit.height / 2 );
	await page.waitForSelector( '.sawc-chart__tip' );
	assert.ok( await page.isVisible( '#dashboard-widgets' ), 'WordPress widgets stay' );
	await page.screenshot( { path: `${ SHOTS }12-home.png`, fullPage: true } );
} );

await step( 'Branded login page', async () => {
	await context.clearCookies();
	await page.goto( `${ BASE }/wp-login.php`, {
		waitUntil: 'domcontentloaded',
	} );
	const button = await page.$eval(
		'#wp-submit',
		( el ) => getComputedStyle( el ).backgroundColor
	);
	assert.equal( button, 'rgb(47, 93, 80)' );
	assert.equal(
		await page.getAttribute( '#login h1 a', 'href' ),
		`${ BASE }/`
	);
	await page.screenshot( { path: `${ SHOTS }08-login.png` } );
} );

await step(
	'Shop manager gets the simplified menu without admin-only items',
	async () => {
		await login( 'shopmanager', 'password' );
		await page.goto( `${ BASE }/wp-admin/index.php`, {
			waitUntil: 'domcontentloaded',
		} );
		const menu = await visibleMenu();
		assert.ok(
			menu.includes( 'Orders' ) && menu.includes( 'Products' ),
			menu.join( ',' )
		);
		assert.ok(
			! menu.includes( 'Plugins' ),
			'Shop manager should not see Plugins'
		);
		await page.screenshot( { path: `${ SHOTS }09-shop-manager.png` } );
	}
);

// WCAG 2.1 A and AA checks on what this plugin draws. Rules that only flag
// WordPress core or the theme are left out by excluding those elements.
const AXE = readFileSync(
	createRequire( import.meta.url ).resolve( 'axe-core/axe.min.js' ),
	'utf8'
);
async function axeViolations( include ) {
	await page.addScriptTag( { content: AXE } );
	return page.evaluate( async ( selector ) => {
		const nodes = [ ...document.querySelectorAll( selector ) ];
		if ( ! nodes.length ) {
			return [ `nothing matches ${ selector }` ];
		}
		const result = await window.axe.run(
			{ include: nodes, exclude: [ '#collapse-button' ] },
			{ runOnly: [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa' ] }
		);
		return result.violations.map(
			( v ) =>
				`${ v.id }: ${ v.nodes
					.slice( 0, 3 )
					.map( ( n ) => n.target.join( ' ' ) )
					.join( ', ' ) }`
		);
	}, include );
}

await step( 'No accessibility problems in our screens (axe, WCAG 2.1 AA)', async () => {
	await login();
	const found = [];
	const check = async ( name, url, include ) => {
		await page.goto( url, { waitUntil: 'load' } );
		await page.waitForTimeout( 1000 );
		for ( const v of await axeViolations( include ) ) {
			found.push( `${ name } › ${ v }` );
		}
	};
	const settings = `${ BASE }/wp-admin/options-general.php?page=simplified-admin`;
	await check( 'Settings › Branding', settings, '#wpbody-content' );
	await check( 'Settings › Menu', `${ settings }#menu`, '#wpbody-content' );
	await check( 'Settings › Swatches', `${ settings }#swatches`, '#wpbody-content' );
	if ( await page.locator( '.sawc-tabs__tab[href="#usage"]' ).count() ) {
		await check( 'Settings › Usage data', `${ settings }#usage`, '#wpbody-content' );
	}
	await check( 'Admin menu', `${ BASE }/wp-admin/index.php`, '#adminmenuwrap' );
	await check( 'Products list', `${ BASE }/wp-admin/edit.php?post_type=product`, '#wpbody-content' );
	const tote = await productId( 'Canvas Tote Bag' );
	await check( 'Product editor', `${ BASE }/wp-admin/post.php?post=${ tote }&action=edit`, '.sawc-pcard' );
	const tee = await productId( 'Essential Organic T-Shirt' );
	await check( 'Product editor with variations', `${ BASE }/wp-admin/post.php?post=${ tee }&action=edit`, '.sawc-pcard' );
	await check( 'Product page swatches', TSHIRT_PAGE, '.sawc-swatches' );
	await check( 'Orders list', ORDERS, '#wpbody-content' );
	await page.goto( ORDERS, { waitUntil: 'load' } );
	const orderUrl = await page.locator( '.sawc-order-link' ).first().getAttribute( 'href' );
	await check( 'Order screen', orderUrl, '#sawc-order' );
	await check( 'Home dashboard', `${ BASE }/wp-admin/index.php`, '#sawc-home' );
	assert.deepEqual( found, [] );
} );

await step( 'No JavaScript errors', async () => {
	assert.deepEqual( errors, [] );
} );

await browser.close();

for ( const [ status, name, detail ] of results ) {
	console.log(
		`${ status }  ${ name }${ detail ? `\n      ${ detail }` : '' }`
	);
}
const failed = results.filter( ( r ) => r[ 0 ] === 'FAIL' ).length;
console.log( `\n${ results.length - failed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
