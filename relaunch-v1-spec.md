# Store relaunch migration plugin: version 1

Working name: **Relaunch**. Status: draft spec, 13 December 2026.

## In one paragraph

An agency rebuilds a client's WooCommerce store. Version 1 moves products, customers and orders from the old live store into the new store, even when the new design changed the data structure (new custom fields, rebuilt attributes, new categories). It scans the old store, suggests a field mapping, does a trial run, migrates without touching the old store, keeps new orders in sync until go-live, then checks that nothing was lost and produces redirects for changed URLs.

## Who it is for

- **User:** the agency developer or project lead doing the relaunch. Not the store owner.
- **First real user:** our own agency, on the next client relaunch.

## Goals for version 1

1. Migrate a typical small or medium store (up to about 5,000 products and 50,000 orders) from old to new WooCommerce in **under half a day of agency time**.
2. **Zero lost orders or customers**, proven by a check report.
3. Never change, delete or slow down the old live store.
4. Never send an email to a real customer during migration.

## Not in version 1

| Left out | Why / when |
|---|---|
| Other source platforms (Lightspeed, Magento, Shopify, CCV) | Cart2Cart and LitExtension cover these. Possible later. |
| Subscriptions, bookings, memberships | Each has its own data model. Detect and warn only. |
| Product bundles and composite products | Detect and warn only. |
| Multilingual stores (WPML, Polylang) | Detect and warn. **First addition in v1.1** if pilots need it. |
| Pages, blog posts, menus, theme settings | Not store data. Other tools do this. |
| Saved payment cards (payment tokens) | Can't be moved safely. Customers re-enter cards once. Shown as a warning. |
| Custom tables from other plugins | Listed in the scan report so nobody is surprised. |
| Multisite | Too rare for v1. |

## How it is set up

- **Two plugins, one install each:**
  - **Source agent** on the old store. Small, **read-only**, no settings, no dependencies. Runs on old setups: PHP 7.0+, WooCommerce 3.x+.
  - **Relaunch** on the new store. All screens, mapping and jobs live here. Needs PHP 7.4+ and WooCommerce 8+.
- **Connecting:** Relaunch shows a one-time pairing key. Paste it into the source agent. After that, the new store reads from the old store through signed, HTTPS-only REST endpoints, in pages of 50–200 items.
- **Fallback when the old store can't take a plugin** (locked hosting, very old WordPress): connect with read-only WooCommerce REST API keys instead. You get products, customers, orders and their custom fields, but not customer passwords or some plugin data. The screen says so.
- **Background work** runs through Action Scheduler, which ships with WooCommerce, so it survives timeouts on cheap hosting. Big stores can also use WP-CLI: `wp relaunch migrate --run=<id>`.

## The steps, screen by screen

### 1. Connect
- Paste the pairing key. Shows the old store's name, WooCommerce version, order storage type (HPOS or the older posts table) and PHP version.
- Warns if the **new store is publicly visible** (it should be staging) and asks for a backup of the new store first.

### 2. Scan report
This is useful on its own as a "store audit", before any migration is sold.

- **Counts:** products by type, variations, categories, tags, attributes, images, customers, guest orders, orders by status and year, coupons, reviews.
- **Every custom field** on products, with:
  - fill rate ("filled on 92% of products")
  - 5 sample values
  - detected type: number, number with unit ("30x40 cm"), text, HTML, date, URL, yes/no, ID pointing to another item, serialized or JSON data
  - which plugin it probably comes from, recognised by known prefixes: Yoast, Rank Math, ACF, Product Feed, WPML and so on
- **Attributes:** global versus per-product ("local"), with their values and how often each is used. Spots near-duplicates such as "Rood", "rood " and "Red".
- **Warnings** for everything in "Not in version 1" that it finds, with counts.

### 3. Mapping
The heart of the plugin.

- **Left:** every old field. **Right:** a dropdown of every field on the new store, scanned from WooCommerce core fields, ACF field groups, registered custom fields, global attributes and categories.
- **Each row shows** a suggested target, a confidence level, and a **transform**:
  - copy as is
  - split one field into several ("30x40 cm" → width 30, height 40, unit cm)
  - merge several into one
  - convert units
  - strip HTML
  - find and replace
  - translate values with a value table
  - set a fixed value
  - skip
- **Value tables** for attributes and categories: old "Rood" → new term "Red", old category "Sale 2023" → skip, and so on.
- **Preview:** 5 real products shown old and new side by side, updated live as the mapping changes.
- **Templates:** save the mapping as a JSON file to reuse on similar stores or to keep with the project.
- Suggestions come from **fixed rules first** (same name, known plugin fields, WooCommerce core fields), then **AI** for whatever is left. See "How AI is used" below.

### 4. Trial run
- Runs the whole migration in memory without writing anything.
- **Report:** what would be created, updated and skipped, and every problem with the reason, for example:
  - required field empty
  - duplicate SKU
  - image not found (404)
  - attribute value with no match
  - order pointing to a product that no longer exists
- Problems can be downloaded as a CSV and fixed in the mapping. Repeat until clean.

### 5. Migrate
- Runs in the background in batches, with a progress bar per type (products, customers, orders), pause and resume.
- **Safe to run again:** an ID table remembers what was already moved, so a rerun updates instead of duplicating.
- **Undo a run:** deletes everything that run created on the new store, and nothing else.
- Order of work: attributes and categories → products and images → customers → orders → coupons → reviews.

### 6. Sync until go-live
- Every 15 minutes, or at the click of a button, it brings over orders, customers and stock levels that are new or changed on the old store since the last run.
- Shows "last synced at" and what came across.
- **Go-live checklist:**
  1. put the old store in maintenance mode
  2. final sync
  3. check report (step 7)
  4. switch the domain
  5. switch off sync

### 7. Check and redirects
- **Counts compared** per type and per order status, old against new.
- **Order totals compared** per year, so a missing or broken order shows up as a difference in money, not just in counts.
- **Links checked:** every order linked to its customer, every order line linked to a product or kept as text if the product is gone, every variation linked to its parent.
- **Spot check:** 10 random orders shown old and new side by side.
- **Redirects:** old product and category URL → new URL, matched through the ID table. Export as CSV, as an import for the Redirection plugin or Rank Math, or as `.htaccess` or nginx rules.
- The report can be exported as a PDF to give to the client.

## Data in version 1

| Type | Included |
|---|---|
| **Products** | Simple, variable with variations, grouped, external. Title, descriptions, SKU, GTIN/EAN, prices including scheduled sale prices, stock, weight and dimensions, tax class, shipping class, upsells and cross-sells (re-linked to new IDs), menu order, status, publish date. |
| **Product data** | Categories (with hierarchy), tags, global and local attributes, custom fields via the mapping, SEO title and description from Yoast or Rank Math (same plugin, or basic conversion between the two). |
| **Images** | Downloaded from the old store, duplicates skipped by file hash, alt text and titles kept, gallery order kept. |
| **Customers** | Account, name, email, billing and shipping address, role, registration date, **password hash** (WordPress hashes work on another WordPress site, so customers keep their password). |
| **Orders** | All statuses, line items with the price and name at the time of the order, taxes, shipping lines, fees, coupons used, order notes, refunds, payment method name and transaction ID, dates, customer IP and user agent if present. **The original order number stays visible** ("#1042"), even if the internal ID changes. |
| **Other** | Coupons with their usage counts. Product reviews with ratings. |

Works with both order storage types, HPOS and the older posts table, on either side, in any combination.

## Safety rules (built in, not settings)

1. **The old store is read-only.** The source agent has no endpoint that writes anything.
2. **No emails during migration.** All WooCommerce and WordPress emails (order confirmations, new account, password reset, stock alerts) are switched off on the new store while a run or sync is active. A banner shows this.
3. **No payment calls.** Payment plugins are never triggered. Refunds are copied as records, not processed.
4. **No surprise overwrites.** Products that already exist on the new store are only updated if the mapping says to match them, for example by SKU. The default is to create new and flag duplicates.
5. **Everything is tagged with its run,** so "undo run" is exact.
6. **No personal data goes to AI.** Only product field names, labels and sample product values are sent. Never customer or order data.
7. **The new store is checked for search engine visibility** and the user is warned if it's indexable.

## How AI is used

- **Only in the mapping step.** It is a suggestion tool, not an autopilot.
- **What is sent:** old field names and labels, up to 20 sample values per field (product data only), and the list of target fields with their types.
- **What comes back:** per field, a suggested target, a transform, and a confidence score, as JSON.
- **Checked before it's shown:** every suggested transform is run on the sample values. If it fails or gives empty results, the suggestion is dropped.
- **Never applied automatically** below high confidence. The user confirms every row.
- **Works without AI:** the fixed rules plus manual mapping cover everything. AI only saves time.
- **Version 1:** the agency enters its own AI API key. Later: through our own server, included in the price.
- Cost per migration: a handful of calls, cents rather than euros.

## Hard cases to get right first

In order of how often they break real migrations:

1. **Variations:** local attributes on the old store that must become global attributes on the new one, with values cleaned up.
2. **Messy attribute values:** "Rood", "rood ", "ROOD", "Red" → one term.
3. **Images:** large files, images hotlinked from another domain or CDN, WebP and AVIF, missing files.
4. **Serialized and JSON custom fields** from old plugins.
5. **Order storage mismatch:** HPOS on one side, posts table on the other.
6. **Order ID collisions** when the new store already has test orders. Keep the visible order number, never rely on the internal ID.
7. **Deleted products** referenced by old orders: keep the line item as text, with name and price.
8. **Large stores on cheap hosting:** memory limits and timeouts. Small batches, resumable, WP-CLI option.
9. **Dates and time zones:** order dates must not shift by an hour or a day.
10. **Tax rates, shipping methods and currency** that differ between the old and new setup: map by name, warn when missing.
11. **Guest orders:** optionally link them to customer accounts with the same email address.

## Technical notes

- **Own tables on the new store:**
  - `relaunch_runs`: settings and status per run
  - `relaunch_idmap`: type, old ID, new ID, run, content hash for change detection
  - `relaunch_log`: per item what happened and why
- **Admin screens** in React with `@wordpress/components`, so it looks like WordPress.
- **Test stores:** built with WooCommerce sample data plus generated edge cases (10k variations, broken images, serialized fields, HPOS and posts tables), run in wp-env or WordPress Playground.
- **WordPress.org rules:** the source agent can go on WordPress.org for trust and easy install. The paid parts (orders, customers, sync) are unlocked with a licence key.

## Build order

| Step | What | Useful on its own? |
|---|---|---|
| 1 | Connect and scan report | Yes: a free "store audit" for sales conversations |
| 2 | Products: mapping (rules only), trial run, migrate, undo | Yes: replaces WP All Import for products |
| 3 | Customers and orders, email blocking | **Pilot on our next relaunch from here** |
| 4 | Sync until go-live | Removes the "staging is out of date" problem |
| 5 | Check report and redirects | The proof that nothing got lost |
| 6 | AI suggestions in the mapping | Saves time, not required |

## How we know the pilot worked

On 2 real client relaunches:

- **Time:** agency hours for the migration, against the last comparable project done with WP All Import.
- **Nothing lost:** counts and order totals match per year in the check report.
- **Redirects:** 100% of changed product and category URLs covered.
- **No incidents:** no customer emails sent, no changes on the old store.

## Pricing (to test, not decided)

- **Free:** source agent, scan report, products up to 100.
- **Per migration:** about €49–149 depending on size, like LitExtension.
- **Or included:** a number of migrations per year in the Agency and Unlimited tiers of the agency kit.

## Open questions

1. What hosting are our clients' old stores on? This decides how important the REST-key fallback is.
2. How many of our relaunches involve WPML or Polylang? If most do, multilingual moves into v1.
3. Typical size of our clients' stores: products, variations, orders?
4. AI: agency's own key in v1, or through our server from the start?
5. Name: "Relaunch" is a working name. Check for conflicts before using it publicly.
