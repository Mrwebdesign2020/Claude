=== Simplified Admin Usage Receiver ===
Requires at least: 6.6
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later

Receives the anonymous usage reports of Simplified Admin for WooCommerce and shows them in wp-admin. Not for the plugin directory: install it on one WordPress site you control.

== Set up ==

1. Upload and activate this plugin on the receiving site (for example a subdomain of your agency site). It creates one database table.
2. Open Usage in wp-admin and copy the endpoint URL shown at the top.
3. Put that URL in SAWC_USAGE_ENDPOINT in simplified-admin-for-woocommerce.php (or define it in a store's wp-config.php for testing), build the zip and install it on the stores.
4. Once a store opts in, its first report arrives within the hour, then once a week.

== What it stores ==

One row per report: a random install ID, the time received, the plugin version and the cleaned report. Unknown fields and free text are dropped. IP addresses are not stored by this plugin; check that your web server's access logs are rotated too. Reports older than 365 days are deleted daily.

The endpoint accepts at most one report per install every 6 hours, reports up to 64 KB, and 300 reports a minute in total.

== Reports ==

Usage in wp-admin, for 7, 30 or 90 days: stores reporting, screens used and how often, switches back to the classic screens, failed saves, time to set up a variable product, stores per week, the most common other plugins and the store environment (versions, HPOS, theme type, sizes, settings). Export CSV gives the latest report of each store.
