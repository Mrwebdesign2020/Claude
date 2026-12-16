=== Relaunch – store migration for redesigns ===
Contributors: mrwebdesign
Tags: woocommerce, migration, import, redesign, redirects
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
WC requires at least: 8.0
Stable tag: 0.95.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Moves products, customers and orders from an old WooCommerce store into the newly built one, even when the redesign changed the data structure.

== Description ==

Install Relaunch on the **new** store. It reads the old store through the WooCommerce REST API with read-only keys and never changes it.

1. **Connect** – the old store's URL and a read-only API key.
2. **Scan report** – what is on the old store and what needs a decision.
3. **Mapping** – old fields, attributes and categories to the new store's, with suggestions and a live preview.
4. **Trial run** – everything through the mapping, nothing written.
5. **Migrate** – products, variations, images, customers, orders (with refunds and notes), coupons, reviews, and the order history in WooCommerce Analytics. Every run can be undone exactly.
6. **Sync until go-live** – every 15 minutes, new orders, customers and stock from the old store. Go-live checklist.
7. **Check & redirects** – old against new, to the cent; links; a 10-order spot check; a field-level check of a sample of products, customers and orders; redirects for changed URLs (CSV, Redirection, Rank Math, .htaccess, nginx); PDF report for the client.

Safety rules: the old store is only read; no emails leave the new store during a run or while sync is on; no payment calls (refunds are copied as records); existing products are only updated when the mapping says so; everything is tagged with its run.

Everything also works from WP-CLI: `wp help relaunch`.

== Installation ==

1. On the new store: Plugins → Add New → Upload Plugin, choose `relaunch-x.y.z.zip`, Install, Activate. WooCommerce must be active.
2. On the old store: WooCommerce → Settings → Advanced → REST API → Add key, Permissions **Read**.
3. On the new store: Relaunch (in the admin menu) → paste the old store's URL and the key.

The old store must use HTTPS (a local address over HTTP is allowed for testing).

== Frequently Asked Questions ==

= Can I remove the plugin after go-live? =

You can, but moved orders then show their new number instead of the number customers know from the old store, and can no longer be searched by the old number. Keep it active if that matters. Deleting the plugin removes its settings, the stored API keys and the ID map; the migrated data stays.

= What doesn't it move? =

Customer passwords (customers set a new one), data in other plugins' own tables, and subscriptions.

== Changelog ==

= 0.95.0 =
* Sync until go-live with conflict rule and go-live checklist.
* Check: links, 10-order spot check, redirects in five formats, PDF report.
* Coupons with usage counts, reviews with ratings, order history in Analytics.
* Hard cases: JSON and serialized fields ("Take one key"), images without extension and in WebP/AVIF, deleted products, test orders with colliding numbers, time zones, legacy order storage.
* Faster order notes; search and order tracking by old order number.

= 0.9.0 =
* Connect, scan, mapping, trial run, migrate (products to orders), undo, counts check.
