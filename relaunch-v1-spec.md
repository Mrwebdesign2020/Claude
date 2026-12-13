# Store relaunch migration plugin: version 1

Working name: **Relaunch**. Status: draft spec, 13 December 2026.

## In one paragraph

An agency rebuilds a client's WooCommerce store. Version 1 moves products, customers and orders from the old live store into the new store, even when the new design changed the data structure (new custom fields, rebuilt attributes, new categories). It scans the old store, suggests a field mapping, does a trial run, migrates without touching the old store, keeps new orders in sync until go-live, then checks that nothing was lost and produces redirects for changed URLs.

**Version 1.1** extends the same flow to all WordPress content: after the scan, the agency chooses which post types to bring along (posts, pages, custom post types such as vacancies, properties or team members), with their custom fields, taxonomies and media. Version 1.0 prepares for this: the source agent reads any post type, and the scan report already lists them. See "Version 1.1: WordPress content".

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
| Pages, blog posts, custom post types | **Migration comes in v1.1** (see "Version 1.1: WordPress content"). In 1.0 the scan report lists them with counts and fields. |
| Menus, widgets, theme and plugin settings | Belong to the new build, not to the content. Not planned. |
| Saved payment cards (payment tokens) | Can't be moved safely. Customers re-enter cards once. Shown as a warning. |
| Custom tables from other plugins | Listed in the scan report so nobody is surprised. |
| Multisite | Too rare for v1. |

## How it is set up

- **Two plugins, one install each:**
  - **Source agent** on the old store. Small, **read-only**, no settings, no dependencies. Runs on old setups: PHP 7.0+, WooCommerce 3.x+.
  - **Relaunch** on the new store. All screens, mapping and jobs live here. Needs PHP 7.4+ and WooCommerce 8+.
- **Connecting:** Relaunch shows a one-time pairing key. Paste it into the source agent. After that, the new store reads from the old store through signed, HTTPS-only REST endpoints, in pages of 50–200 items.
- **The source agent is content-agnostic from 1.0 on.** Its endpoints read any post type, taxonomy, user and attachment, with all metadata, not only WooCommerce data. Relaunch 1.0 uses only the store data, but 1.1 needs no new agent version, so agencies never have to update the agent on an old live site. See "Source agent endpoints" under "Technical notes".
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
- **Other content on this site:** every public post type (posts, pages, custom post types) with counts per status, its taxonomies and its most used custom fields, and the page builder it was built with (Elementor, Divi, WPBakery, Gutenberg). Shown with the line "Content migration is coming in version 1.1". In the pilot this measures how often relaunches involve content.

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
- **Go-live checklist** (the short version of `docs/go-live-runbook.md`, which adds roles, timings, the steps outside Relaunch and the roll-back). Steps marked *auto* tick themselves:
  1. close the old store with the freeze snippet (`docs/old-store-freeze.php`), not WordPress's own maintenance mode, which also blocks the API the final sync reads
  2. final sync (*auto*)
  3. check report, including the field-level check (step 7) (*auto*)
  4. put the redirects live
  5. switch the domain
  6. switch off sync (*auto*)
  7. let search engines in (*auto*, once the domain is switched)
  8. a real test order with a real payment

### 7. Check and redirects
- **Counts compared** per type and per order status, old against new.
- **Order totals compared** per year, so a missing or broken order shows up as a difference in money, not just in counts.
- **Links checked:** every order linked to its customer, every order line linked to a product or kept as text if the product is gone, every variation linked to its parent.
- **Spot check:** 10 random orders shown old and new side by side.
- **Field-level spot check:** for a random sample of products, customers and orders, every mapped field is compared old against new, value by value (after the transform). This catches data that landed in the wrong field while the counts and totals still match, such as billing data in shipping fields. A mismatch fails the check. The guarantee (see "Pricing") depends on it.
- **Redirects:** old product and category URL → new URL, matched through the ID table. Export as CSV, as an import for the Redirection plugin or Rank Math, or as `.htaccess` or nginx rules.
- The report can be exported as a PDF to give to the client: the **Relaunch Verified report**, signed by our server, with a verification ID.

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

## Version 1.1: WordPress content

Planned for February–March 2027, after the pilot. Same seven steps, same safety rules, same check report and redirects. Why: the market research (`wp-gap-research/market/RELAUNCH-MARKET-SIZE.md` on branch `claude/eager-feynman-nr8flr`) estimates that agencies do about one WooCommerce relaunch a year but two to three WordPress relaunches with content worth moving. Content makes Relaunch a tool an agency uses every few months instead of once a year.

### The agency chooses what comes along

- After the scan, a **"What to bring along"** list shows every post type with its count: Products, Orders and Customers (ticked by default on a store), Posts, Pages, and each custom post type ("Vacatures: 340", "Projecten: 85").
- Tick per post type, and per status (published, drafts, private). Post types can also be **merged or renamed**: old "nieuws" into new "posts", old "cases" into new "projecten".
- Internal post types are never offered: revisions, menu items, templates, Action Scheduler and similar plugin internals.
- A site without WooCommerce works too: Relaunch then only shows content. The WooCommerce requirement on the new site applies only when store data is selected.

### Data in version 1.1

| Type | Included |
|---|---|
| **Posts, pages, custom post types** | Title, content, excerpt, slug, status, dates, author, parent (page hierarchy), menu order, comment status, password protection, sticky posts. |
| **Custom fields** | Through the same mapping step as product fields: every old field to a new field, with transforms. ACF field groups on the new site are read as targets, including repeaters and groups. |
| **Taxonomies** | Categories, tags and custom taxonomies, with hierarchy and term meta. Terms can be merged or mapped like attribute values. |
| **Media** | Featured images, images and files used in fields and content, with alt text and captions. Duplicates skipped by file hash, as for products. |
| **Authors** | Users who wrote content, matched by email, or assigned to one chosen author. Passwords come over with the source agent. |
| **SEO** | Yoast or Rank Math titles, descriptions and canonical URLs, as for products. |
| **Comments** | Optional, per post type. |

### ID references (the hardest part)

Content refers to other content by ID: an ACF relationship field ("related projects"), a gallery, a file field, a featured image, a parent page, a block with an image ID. Those IDs change on the new site.

- Fields with a known type are converted automatically through the ID table: ACF relationship, post object, page link, image, file, gallery, user and taxonomy fields, plus Yoast and Rank Math primary terms.
- For unknown fields, the scan detects "looks like IDs" (numbers or lists of numbers that match existing items), and the mapping offers **"This field contains IDs of: [post type / media / users / terms]"**.
- The trial run lists every reference it could not resolve ("12 references to items you didn't select"), with the choice to bring those items along or drop the reference.
- Items are written in two passes: first all items, then all references, so the order never matters.

### URLs in content

- Links and image URLs inside content and text fields that point to the old domain are rewritten to the new item's URL or the new media file.
- Gutenberg blocks: image and file IDs inside block attributes are converted too.
- Shortcodes are copied as text and listed in the trial run, because their plugin may not exist on the new site.

### Page builder layouts: detect and warn, don't convert

Elementor, Divi and WPBakery layouts are stored as builder data that only works with the same builder and its widgets. A rebuild nearly always redesigns those pages. So:

- The scan shows which content was built with a page builder.
- Per post type, the agency chooses to bring the **plain text content** (the builder's text extracted as HTML), or **title, fields and taxonomies only**.
- Builder data is never copied as is. It's listed in the trial run so nobody is surprised.

### Check, redirects and sync

- **Check report:** counts per post type and status, old against new; every selected item found on the new site; every reference resolved or listed; a spot check of 10 random items per post type side by side.
- **Redirects:** every old URL of every selected post type and taxonomy archive → new URL, through the ID table. This matters more for content than for products: most of a site's search traffic lands on posts and pages.
- **Sync until go-live:** new and changed items since the last run (by modified date), every 15 minutes, as for orders.

### Not in version 1.1

- Converting page builder layouts between builders, or into blocks.
- Menus, widgets, theme and plugin settings.
- Forms and their entries (Gravity Forms, WPForms, Contact Form 7). Detect and warn.
- Multilingual content. Comes with multilingual support for store data.
- Custom tables, except those of WooCommerce itself.

### Hard cases for 1.1

1. ID references in unknown fields and serialized data.
2. Content with images that are hotlinked, resized versions (`-300x200.jpg`) or on a CDN.
3. Old permalinks with dates or category bases that change on the new site (redirects).
4. Very large blogs: 10,000+ posts with comments. Batches and WP-CLI, as for orders.
5. Authors that don't exist on the new site.
6. Duplicate slugs when content is merged into one post type.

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
- **Source agent endpoints** (read-only, signed, paginated, from 1.0 on):
  - `GET /types`: post types and taxonomies with counts per status, the most used meta keys, the detected page builder
  - `GET /items?type=&status=&page=&modified_after=`: items of any post type with all metadata (serialized data unpacked), terms, author, parent and attachment URLs
  - `GET /terms?taxonomy=`, `GET /users?ids=`, `GET /attachments?ids=`
  - the store endpoints for products, customers (with password hash) and orders, which read HPOS and the posts table alike
  - Always excluded: revisions, auto-drafts, transients, sessions and options. The agent never returns site settings or other users' data beyond authors and customers.
- **WordPress.org rules:** the source agent can go on WordPress.org for trust and easy install. Paid migrations run in a separate premium build and are checked against our server (see "Pricing").

## Build order

| Step | What | Useful on its own? |
|---|---|---|
| 1 | Connect and scan report | Yes: a free "store audit" for sales conversations |
| 2 | Products: mapping (rules only), trial run, migrate, undo | Yes: replaces WP All Import for products |
| 3 | Customers and orders, email blocking | **Pilot on our next relaunch from here** |
| 4 | Sync until go-live | Removes the "staging is out of date" problem |
| 5 | Check report and redirects | The proof that nothing got lost |
| 6 | AI suggestions in the mapping | Saves time, not required |
| 7 (v1.1) | WordPress content: post type choice, general writer, ID references, URLs in content, checks and redirects per post type | Yes: Relaunch for every rebuild, not only stores |

## How we know the pilot worked

On 2 real client relaunches:

- **Time:** agency hours for the migration, against the last comparable project done with WP All Import.
- **Nothing lost:** counts and order totals match per year in the check report.
- **Redirects:** 100% of changed product and category URLs covered.
- **No incidents:** no customer emails sent, no changes on the old store.

## Pricing

Status: v2, 13 December 2026. Replaces the credits proposal. Based on the board review and `positioning-pricing-v2.md` (both in `relaunch-founder/`), plus the market size research in `wp-gap-research/market/` (branch `claude/eager-feynman-nr8flr`). **All prices are hypotheses for the January pilot.**

### Principles

- **One price per relaunch, set by the store.** The free scan counts the old site exactly, so the price is known before the agency writes its quote.
- **Verified, or you don't pay.** We carry the risk of a failed migration, not the agency.
- **Pay for the relaunch, not for safety.** Reruns, sync, undo and the check report never cost extra within a project.
- **Simple enough for ten seconds.** No credits, no formula on the pricing page, no unlimited plans, no subscription. Agencies do about one WooCommerce relaunch a year (market research), so a yearly plan would charge a once-a-year buyer all year.

The rule the buyer reads:

> **The free scan tells you the price. One payment per relaunch, everything until go-live included. Verified, or you don't pay.**

### Price per relaunch

| Size (measured by the free scan) | Records | Price |
|---|---|---|
| **Free** | Up to 100 products and no customers or orders | €0 |
| **Small** | Up to 5,000 | €149 |
| **Medium** | 5,001 – 50,000 | €349 |
| **Large** | 50,001 – 250,000 | €749 |
| **Very large** | Over 250,000 | From €1,500, quoted after the scan, including a call and our help on go-live day |

- **Records** = products + (variations ÷ 5, rounded up) + customers + orders. Coupons, reviews, categories and images are not counted. The formula lives in the code and the FAQ. The screens show only the size name and the price.
- **Free, always and without an account:** connect, scan report, mapping, full trial run with problem report.
- **Content (v1.1):** how content items count is still open (see "What the pilot must answer").

### What one relaunch (a "project") includes

A project is one pairing of an old site with a new site.

- **The price is locked at the first trial run** and holds for 30 days. New orders during the project never push the store into a bigger size.
- **Charged once, when the first real migration run starts.** Scanning, mapping and trial runs are always free.
- **Included for 90 days after the charge:** reruns, undo and redo, mapping changes, sync until go-live, the final sync, the check report, the Relaunch Verified PDF and the redirect exports.
- **After 90 days:** the check report and exports stay available. Sync and new runs cost **€49 per extra month**. This is shown in the FAQ and in the project header, not on the pricing page.

### Prepaid balance for agencies

No credits or units: money in, more money to spend.

| Prepay | Balance to spend | Bonus | Valid |
|---|---|---|---|
| €1,500 | €1,800 | +20% | 24 months |
| €4,000 | €5,200 | +30% | 24 months |

- The balance pays for any relaunch at the normal prices, and for extensions.
- It belongs to the **agency account**, not to a site. Any developer on the account can use it.
- Used oldest first. Each top-up has its own expiry date.
- If the balance is too low for a relaunch, the screen offers a top-up or paying the difference.
- **The €4,000 tier is only offered if the pilot shows agencies doing 10 or more relaunches a year.** The market research suggests most agencies do one or two.
- **Agency kit with Simplified Admin: postponed.** Review it in March with the pilot data. If the market turns out small, Relaunch becomes part of a Simplified Admin agency plan instead.

### The guarantee: "Verified, or you don't pay"

**Full refund of a relaunch** if the final check report shows a mismatch that we can't resolve with the agency within 5 working days:
- counts or order totals per year that don't match
- a changed URL without a redirect
- data in the wrong field found by the field-level spot check (see step 7)

Conditions, shown in the confirm dialog before the charge:
- The agency ran the trial run and resolved, or knowingly accepted, the problems it reported.
- The data is in scope. The scan lists everything out of scope **before the charge**, and those parts aren't covered.
- The mismatch isn't caused by changes to the new site outside Relaunch during the project.

Other refunds:
- A relaunch that was paid but not started: refund within 30 days, no questions asked.
- Unused prepaid balance: refundable within 30 days of purchase.
- **Undo** does not refund automatically (the data was moved). Support can refund case by case, for example when a run was started on the wrong site.

### Founding agencies (first 25)

- **The first relaunch is free, done together with us** (the January pilot). In return: a case study, and hours measured against the last comparable project.
- After that, **30% off for 12 months**, locked in: Small €104, Medium €244, Large €524. Align this with the Simplified Admin founding offer.

### Screens

- **Scan report, price line:** "This store: Medium, **€349**. Everything until go-live included. Verified, or you don't pay." A "How is this counted?" link opens the record count: products, variations (counted ÷5), customers, orders.
- **Trial run report:** "Price locked: €349, valid until 12 Jan." Also shows the prepaid balance, if any.
- **Migrate button:** "Start migration (€349)". The confirm dialog repeats what's included, the 90-day window, and the guarantee conditions, with out-of-scope items listed.
- **Account screen:** prepaid balance with expiry dates; history per project (site names, size, amount, date, included-until date); "Top up" and "Request refund" buttons.
- **Project header:** "Included until 11 Mar", or "Extend sync: €49 for 30 days".
- **Check report:** when the final check fails, a "Claim the guarantee" button opens a support ticket with the report attached.

### How it is enforced

- **The balance ledger lives on our server,** not only in the plugin, because the plugin is GPL and can be edited. The same server signs the Relaunch Verified PDF with a verification ID (1.0) and later runs AI mapping and the public verify page. Those server features are the real reason to pay. The payment check only has to stop casual misuse.
- **WordPress.org:** the directory doesn't allow free plugins that lock built-in features behind payment ("trialware"). So:
  - The free plugin on WordPress.org has connect, scan, mapping, trial run and the free-size migration.
  - The paid migration run ships in a **separate premium build**, delivered through Freemius.
  - The source agent can be on WordPress.org.
  - The signed report and the verify page are a service on our server, which is allowed.
- **API** (signed with the licence key):
  - `POST /quote`: send the record counts; returns size and price
  - `POST /charge`: send the project ID; idempotent, so a retry never charges twice; draws from the balance or links to a checkout
  - `GET /balance`: returns the balance with expiry dates and the project history
  - `POST /extend`: send the project ID and months
  - `POST /claim`: send the project ID and the signed check report; opens a guarantee claim
- **If our server can't be reached:** a new paid run can't start; the screen says why and offers a retry. Runs and syncs already paid for keep working. The free tier never needs the server.
- **Billing:** Freemius. Single relaunches and prepaid top-ups are one-time purchases, each with a pricing ID, and a webhook adds the payment to the ledger. No subscriptions. Enable "limit refunds to unused balance".
- **Plugin tables:** `relaunch_runs` gets `project_id`, `record_count`, `size`, `amount_charged`, `charged_at`, `included_until` and `verification_id`.
- **Server tables:**
  - `balance_lots`: account, amount left, source (top-up, bonus, refund, manual), expires_at
  - `charges`: account, project_id, size, amount, lots used, created_at
  - `claims`: project_id, report hash, status, resolved_at

### Rollout

| When | What |
|---|---|
| January pilot | No billing in the plugin. Founding agencies migrate free. After each scan, quote a real price (see the price test below), and log record counts, size, accept or decline, and hours saved. |
| After the pilot (February) | Server ledger and the `/quote`, `/charge` and `/claim` API. Payment through a manual link, with the balance added by hand. Prices set from the price test. |
| Version 1.1 | Freemius checkout, the premium build, the account screen and the automatic price line in the scan report. |

### Price test in the pilot

- **After each scan, quote a real price** from one of two sets, alternating per agency: launch (€149 / €349 / €749) or high (€249 / €549 / €1,190). Record accepted, declined or negotiated.
- **Ten-second test:** show the pricing page to five agency owners for ten seconds. Then ask what a Medium store costs and what's included. Fix whatever they get wrong.
- **Decision rule (March):** if more than half accept the high set, launch at the high set. If fewer than a third accept the launch set, review the positioning before lowering the price.

### What the pilot must answer

1. Relaunches per agency per year, by size. The market estimate is about 0.5–1 for a typical agency and 2–5 for WooCommerce specialists. This sets whether the €4,000 prepaid tier exists.
2. Hours saved per relaunch, against the last comparable project done with WP All Import. This sets the price headroom.
3. Do agencies bill the migration to the client as a line item, and for how much?
4. Which price set do they accept (see the price test)?
5. Is the ÷5 weighting for variations fair on real stores, and are the size boundaries in the right place?
6. **Content (v1.1):** how should content items count? Most content sites stay well below 5,000 items, so a blog relaunch would always land in Small. Test whether agencies expect a cheaper content-only price, a higher free limit for content, or the same sizes.
7. How often would the guarantee have paid out on the pilot relaunches? Budget is 5% of revenue.

## Open questions

1. What hosting are our clients' old stores on? This decides how important the REST-key fallback is.
2. How many of our relaunches involve WPML or Polylang? If most do, multilingual moves into v1.
3. Typical size of our clients' stores: products, variations, orders?
4. AI: agency's own key in v1, or through our server from the start?
5. Name: "Relaunch" is a working name. Check for conflicts before using it publicly.
6. Pricing: see "What the pilot must answer" under "Pricing".
7. Content in v1.1: in the pilot, how many relaunches had content worth moving (from the scan's "Other content" list), which post types, and which page builder? This decides the order of the 1.1 work.
