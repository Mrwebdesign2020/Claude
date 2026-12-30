=== Simplified Admin for WooCommerce ===
Contributors: mrwebdesign
Tags: woocommerce, variations, admin menu, swatches, white label
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.11.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A calmer WooCommerce admin: a store-first menu, your own branding, easier products, orders and dashboard, and product page swatches.

== Description ==

Simplified Admin for WooCommerce makes wp-admin feel calmer for store owners, without hiding WordPress from the people who build the site.

**Simplified menu**

* Store items first: Dashboard, Orders, Products, Customers, Coupons, Marketing and Analytics.
* Site items below: Posts, Media, Pages, Appearance, Plugins, Users and Settings. WooCommerce settings move to Settings › WooCommerce.
* Nothing is removed. Other plugin pages still open, and every user can switch to the full WordPress menu with one click.
* Choose which roles get the simplified menu (Administrator and Shop Manager by default).

**Branding**

* Logo for the admin menu, using your WordPress Site Logo and Site Icon.
* Brand colours for buttons, links, the active menu item and the menu background, with contrast checks and darker suggestions when text would be hard to read.
* Use the brand for everyone or as an extra Admin Color Scheme each user can pick.
* Optional: brand the login page and WooCommerce emails.

**Product editor**

* Edit simple and variable products as cards: photos, pricing, inventory, variations, shipping, search engine listing, status, categories, tags and brand, linked products and insights.
* Built on WordPress's own product screen and fields, so saving runs every WooCommerce and plugin hook, and boxes from other plugins stay under More settings.
* Variations are edited in the same page and saved with the same Update button. Adding attributes to a simple product turns it into a variable one and gives the new variations its price.
* One switch per user goes back to WooCommerce's classic product screen.

**Products list**

* Status, stock and price at a glance, with Low stock and Out of stock views and your own saved views.
* Double-click a price or stock value to change it right in the list.
* Search and filters in one row; bulk actions appear when you select products.

**Orders**

* The Orders list shows today's orders and sales next to yesterday's, orders to ship and orders on hold, with a period choice of today, 7 or 30 days.
* Columns for what you look for: order and customer, date, status, items, ship to, origin and total. Preview an order or mark it complete from its row.
* Selecting orders shows the common actions as buttons (Change status to completed, Print packing slips with a PDF plugin) and Move to Trash.
* Works with orders in WooCommerce's high-performance order storage (HPOS) and in posts.

**Order screen**

* One page with the items, payment, order notes, customer and addresses, status and date, and where the order came from.
* Mark as completed, Order actions, Print (with PDF Invoices & Packing Slips) and private notes or notes to the customer without leaving the page.
* Refunds, item editing and address editing open WooCommerce's own forms, so money, tax and stock are always handled by WooCommerce. "All order fields" shows every box, from WooCommerce and other plugins.

**Home dashboard**

* A store overview on the Dashboard: what needs doing (orders to ship, orders on hold, products out of stock, plugin updates), sales, orders, average order value and items sold against the previous period.
* A sales chart with the previous period, orders by origin, recent orders, top products and stock alerts.
* WordPress's and plugins' dashboard widgets stay below it and keep working. Sales figures need WooCommerce Analytics.

**Swatches on the product page**

* Colour dots, photo swatches and size buttons instead of dropdowns, in classic and block themes. Choose per option in the variations editor.
* Sold-out sizes are struck through with a note ("M and XL are sold out in Sand."), the gallery shows the chosen colour's photos, the price follows the variation and low stock shows as "Only 3 left".
* Keyboard friendly radio groups with 44px targets, and shareable links such as ?color=sand&size=l.
* Long lists fall back to the dropdown (12 values by default), and phones get an add to cart bar. Settings › Simplified Admin › Swatches.
* WooCommerce's own selects stay in the form, so the cart and other plugins keep working.

WordPress naming stays the same (Plugins, Appearance, Settings), so developers and agencies find everything where they expect it.

**Privacy and usage data**

The plugin sends nothing unless an administrator opts in. After activation it asks once, on the Dashboard, Plugins, Products and Orders screens: "Allow" or "No thanks". The choice can be changed at any time in Settings › Simplified Admin › Usage data, which also shows the data exactly as it would be sent.

With opt-in, a report is sent once a week to the plugin author's own server, simplified-admin.com (run by mrwebdesign). It contains:

* which screens of this plugin are opened, and how often;
* how often people switch to a classic screen or the full WordPress menu, and back, and how many users are on them now;
* saves of this plugin that fail, as an endpoint name and HTTP status code;
* how many minutes it takes to set up a new variable product;
* the versions of WordPress, WooCommerce, PHP and this plugin, the site language, whether it is a multisite, uses a block theme and HPOS;
* the number of products, variable products and orders in the last 30 days, as ranges such as 51–200;
* which settings of this plugin are on;
* the folder names of the other active plugins, such as "woocommerce-pdf-invoices-packing-slips".

It never contains the store name or web address, names, e-mail addresses, customers, orders, products, prices or IP addresses; the receiving server does not store IP addresses. The site is identified only by a random number made at opt-in. Reports are kept for a year. Turning usage data off stops sending and deletes what was collected on the site.

== Installation ==

1. Install and activate the plugin.
2. Go to Settings › Simplified Admin to set your logo, colours, menu and swatch options.
3. Open a product: the product editor and the variations editor are on the normal product screen. Orders and the Dashboard change too.

WooCommerce is recommended. Without it, the menu and branding work and the product features stay off.

== Frequently Asked Questions ==

= Does this remove menu items or block access? =

No. Hidden items stay registered with their own capabilities, so links and bookmarks keep working. Use "Full WordPress menu" at the bottom of the menu to see everything.

= Where does my product data go? =

Where WooCommerce keeps it. The product editor and the variations editor save through WooCommerce's own product classes, and the normal Update button runs every WooCommerce and plugin hook. The plugin adds no database tables.

= Can I go back to the standard screens? =

Yes, at any time. Every user can switch to the full WordPress menu, the classic product screen, WooCommerce's own variations panel and WooCommerce's order screens ("Classic order screen" on an order). Deactivating the plugin brings back the standard admin with all products as they were.

= Can I see the menu a role gets? =

Yes. After setup, or in Settings › Simplified Admin › Menu, click "Preview the Shop manager menu" (or another role). The menu and the Dashboard show what that role gets, with a bar at the top to exit. It previews the menu only: pages you open still use your own permissions. The preview ends by itself after an hour.

= How do I start over? =

Settings › Simplified Admin › Menu › Reset puts the menu and branding back to how they were when the plugin was installed, and opens setup again. Swatches, the product and order screens and the usage data choice stay as they are, and nothing in your shop is deleted.

= What happens when I delete the plugin? =

Its settings and each user's choices are removed. Swatch colours, swatch photos and the "Show as" choices stay with your products, so they are back if you install the plugin again.

= Does it work with other plugins? =

Boxes and product data tabs from other plugins stay on the product screen under More settings, and their menu items stay under the full WordPress menu. If something does not show or save, switch that user to the classic product screen and let us know which plugin it is.

= I already use another swatch plugin =

Then your product pages keep using its swatches and ours stay out of the way; Settings › Simplified Admin › Swatches says so. Deactivate the other plugin to switch to ours. Your colours and photos are set per value in the variations editor.

= Does it work with Yoast SEO and Rank Math? =

Yes. The Search engine listing card on the product screen reads and saves the page title and meta description of Yoast SEO or Rank Math. Without an SEO plugin it uses the product's short description.

= How many variations can a product have? =

The variations editor creates up to 250 variations per product. A product that already has more, made elsewhere or imported, can still be edited and saved. Developers can change the limit with the `sawc_max_variations` filter.

= Does the plugin change how orders, refunds or payments work? =

No. The order screen saves through WooCommerce's own order form, and refunds, item changes and addresses use WooCommerce's own forms. The plugin only changes how orders are shown.

= Where do the dashboard figures come from? =

From WooCommerce Analytics, the same numbers as Analytics › Revenue: sales after refunds, without the order statuses you excluded in Analytics settings. Origin comes from WooCommerce order attribution. Conversion rate and visitors are not shown, because WooCommerce does not record visits.

= Does the plugin send any data? =

Only after an administrator opts in, and then only anonymous usage figures, once a week. See Privacy and usage data above for exactly what is sent, or Settings › Simplified Admin › Usage data for the report as it would be sent now. Developers can turn it off completely with the `sawc_usage_endpoint` filter (return an empty string).

= What is the feedback call at the end of setup? =

An optional offer: book a 15-minute call with us and get 50% off the lifetime deal. The button opens our booking page on tidycal.com in a new tab; nothing is sent until you book there yourself. "No thanks" hides it for that user. Developers can remove it with the `sawc_feedback_call_url` filter (return an empty string).

= Does it work with my theme? =

The swatches work with block themes and classic themes. They take the theme's font and colours, and WooCommerce's own variation form stays in the page, so themes and plugins that change it keep working.

= Can developers change the menu? =

Yes. Use the `sawc_menu_items` filter to change the items, and `sawc_menu_user_eligible` to decide who gets the simplified menu. Each feature can be switched off in code with `sawc_product_editor_active`, `sawc_variations_editor_active`, `sawc_product_list_active`, `sawc_orders_active`, `sawc_home_active` and `sawc_swatches_enabled`. `sawc_order_print_url` sets the Print link of the order screen. `sawc_other_swatch_plugin` decides whether another swatch plugin makes ours step aside.

== Screenshots ==

1. The simplified menu with your own logo and colours.
2. The variations editor: attributes, swatches and variations grouped by colour.
3. Bulk editing the prices of a group of variations.
4. The product editor for a simple product.
5. The Products list with stock at a glance.
6. Colour and size swatches on the product page.
7. The Orders list with today's summary.
8. The order screen.
9. The Home dashboard.

== Changelog ==

= 0.11.5 =
* Orders list: buttons of other plugins look as they do in WooCommerce's own list. The PDF invoice and packing slip icons no longer repeat across the button.

= 0.11.4 =
* Orders list: buttons that other plugins add to an order row show again, such as Export to MyParcel and PDF invoice buttons. MyParcel's shipment options show under the Ship to address.
* Order screen: boxes that other plugins add to an order, such as MyParcel's shipment box, show under the summary in "From other plugins". Their fields are saved with the order. Developers can keep a box hidden with the `sawc_order_hidden_boxes` filter.

= 0.11.3 =
* Order screen: Print is now a menu with Invoice and Packing slip (PDF Invoices & Packing Slips). With only one document type enabled it is a single button.
* Orders list: columns no longer squeeze to one letter per line on narrow screens or when other plugins add columns (such as Invoice Number or Barcode).

= 0.11.2 =
* The Usage data settings and the opt-in question also show when the store is hosted on the same server as simplified-admin.com.

= 0.11.1 =
* Usage reports go to simplified-admin.com, after opt-in.

= 0.11.0 =
* Anonymous usage data, opt-in: once a week, which screens are used, where people switch back to the classic screens, failed saves and the time to set up a variable product. Nothing is sent without permission; Settings › Simplified Admin › Usage data shows exactly what is sent.
* Notices on the Home dashboard no longer sit under the Screen Options and Help tabs.

= 0.10.0 =
* Orders list: summary of today, 7 or 30 days; clearer columns with origin; preview and Complete in each row; selection bar with the common actions. For HPOS and orders stored as posts.
* Order screen: items, payment, notes, customer, addresses, status and date, and order attribution on one page, with Mark as completed, Order actions, Print and notes. Refunds and editing use WooCommerce's own forms.
* Home dashboard: to-do cards, sales figures against the previous period, a sales chart, orders by origin, recent orders, top products and stock alerts above the dashboard widgets.
* Tested with PDF Invoices & Packing Slips and Germanized.

= 0.9.0 =
Beta for client stores.

* Tested with Yoast SEO, Rank Math, Germanized, PDF Invoices & Packing Slips, YITH Wishlist, Elementor, WP Mail SMTP, ACF, WPC Product Bundles, Advanced Product Fields, Stripe and Variation Swatches for WooCommerce.
* The product screen no longer says there are unsaved changes when another plugin updates its own fields on load.
* The Search engine listing card saves Rank Math's title and description.
* Swatches step aside when another swatch plugin is active.
* Products with more than 250 variations can be edited and saved; checked with 320 variations.
* Accessibility: text and badge colours meet WCAG AA contrast, the variations table has correct table roles, and the Products list filters have labels. Every screen is checked with axe in the end-to-end tests.
* Right-to-left languages get mirrored styles.
* Uninstall removes settings and each user's choices; declares compatibility with HPOS and the cart and checkout blocks; translation template included; tested on PHP 8.1 to 8.4.

= 0.1.0 =
* Swatches on the product page: colour, photo and button swatches with live stock, colour galleries, variation prices, low stock badge, shareable URLs and a Swatches settings tab.
* Product editor: card layout for simple and variable products on WordPress's own product screen, with the variations editor inside it and one save bar for both.
* Products list: status and stock columns, Low stock and Out of stock views, saved views, rows per page, and inline price and stock editing.
* First development version: simplified menu, branding, and the "Attributes & variations" editor for variable products with bulk edit, CSV import/export, photo swatches and per-value photo galleries.
