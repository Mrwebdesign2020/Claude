=== Simplified Admin for WooCommerce ===
Contributors: mrwebdesign
Tags: woocommerce, admin, admin menu, branding, white label
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A cleaner, store-first wp-admin: a simplified menu and your own logo and brand colours.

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

WordPress naming stays the same (Plugins, Appearance, Settings), so developers and agencies find everything where they expect it.

**Privacy**

This version does not collect or send any data. A future version will ask for opt-in permission before sending anonymous usage statistics, and will describe exactly what is sent.

== Installation ==

1. Install and activate the plugin.
2. Go to Settings › Simplified Admin to set your logo, colours and menu options.

WooCommerce is recommended. Without it, the menu shows the site items only.

== Frequently Asked Questions ==

= Does this remove menu items or block access? =

No. Hidden items stay registered with their own capabilities, so links and bookmarks keep working. Use "Full WordPress menu" at the bottom of the menu to see everything.

= Can developers change the menu? =

Yes. Use the `sawc_menu_items` filter to change the items, and `sawc_menu_user_eligible` to decide who gets the simplified menu.

== Changelog ==

= 0.1.0 =
* First development version: simplified menu, branding, and the "Attributes & variations" editor for variable products with bulk edit, CSV import/export, photo swatches and per-value photo galleries.
