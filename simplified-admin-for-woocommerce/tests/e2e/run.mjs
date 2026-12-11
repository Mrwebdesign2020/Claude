/**
 * End-to-end checks for week 1: simplified menu, full-menu switch, branding,
 * login page. Runs against any WordPress + WooCommerce site with the plugin
 * active (wp-env by default) and the store from bin/seed.php.
 *
 *   BASE_URL=http://localhost:8888 WP_USER=admin WP_PASS=password npm run test:e2e
 */
import { chromium } from 'playwright';
import { mkdirSync } from 'node:fs';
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
page.on( 'pageerror', ( e ) => errors.push( e.message ) );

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
