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
- **WordPress.org rules:** the source agent can go on WordPress.org for trust and easy install. Migrations beyond the free tier use credits, checked against our server (see "Pricing and credits").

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

## Pricing and credits

Status: proposal, 13 December 2026. Based on `wp-gap-research/pricing/RELAUNCH-PRICING.md` (branch `claude/eager-feynman-nr8flr`). All prices are to be tested in the January pilot.

### Principles

- **The scan sets the price.** Relaunch counts the old store exactly, so the price is a fact, not an estimate. Cart2Cart and LitExtension price by entity count too, so agencies know the model.
- **Pay for the migration, not for safety.** Reruns, sync, undo and the check report never cost extra within a project. Otherwise the pricing would punish the features we sell.
- **Tiers, not a formula.** An agency needs one number to put on the client's quote ("Store migration: €179").
- **No unlimited plans.** Heavy users and large stores would pay least for the most work.

### Store size

**Entities** = products + (variations ÷ 5, rounded up) + customers + orders.

Variations count for a fifth: they share the parent's mapping, but a store with 2,000 products × 20 variations is still more work than 2,000 simple products. Coupons, reviews, categories and images are not counted.

| Tier | Entities | Price for one migration | Credits |
|---|---|---|---|
| **Free** | Up to 100 products, no customers or orders | €0 | 0 |
| **S** | Up to 5,000 | €79 | 1 |
| **M** | 5,001 – 50,000 | €179 | 2 |
| **L** | 50,001 – 250,000 | €399 | 4 |
| **XL** | Over 250,000 | Price on request, from €699 | 8+ |

The free tier stays fully usable without an account: connect, scan report, mapping, trial run, and a real migration of up to 100 products.

### What one migration (a "project") includes

A project is one pairing of an old store with a new store.

- **The price is locked at the first trial run** and stays valid for 30 days. If the old store grows past a tier boundary while you work (new orders during sync), the price doesn't change.
- **Charged once, when the first real migration run starts.** Scanning, mapping and trial runs are always free.
- **Free for 60 days after the charge:** reruns, undo and redo, mapping changes, sync until go-live, the final sync, the check report, the PDF and the redirect exports.
- **After 60 days:** the check report and exports stay available. Sync and new runs need an extension of **1 credit per extra 60 days** (any tier), because a relaunch that slips is still the same project.

### Credits

One credit is one unit of migration work: S uses 1, M uses 2, L uses 4.

| Pack | Price | Per credit | Valid for |
|---|---|---|---|
| 5 credits | €349 | €70 | 24 months |
| 15 credits | €899 | €60 | 24 months |
| 40 credits | €1,999 | €50 | 24 months |

- **Single migrations** without a pack: pay the tier price (S €79, M €179, L €399). This is a one-off checkout for that project.
- Credits are used **oldest first**. Each credit has its own expiry date.
- A **project charge** is all or nothing: if the balance is too low, the screen offers a top-up or a single-migration checkout for the difference.
- Credits belong to the **agency account**, not a site. Any developer on the account can use them on any store.

### Credits in the agency kit (with Simplified Admin)

Relaunch credits can be added to a Simplified Admin agency plan as a **yearly refill**:

| Simplified Admin plan | Relaunch add-on | Credits per year | Per credit |
|---|---|---|---|
| Studio | +€299 a year | 6 | €50 |
| Agency | +€899 a year | 20 | €45 |
| Agency Unlimited | +€1,699 a year | 40 | €42.50 |

- Refill credits arrive at each renewal and **expire after 12 months**. Unused refill credits roll over once, up to one year's refill.
- Top-ups for kit customers cost the kit's per-credit rate.
- These prices are a proposal: check them against the final Simplified Admin prices before the landing page goes up. The add-on must stay cheaper per credit than packs, but never so cheap that it undercuts single migrations by more than about 50%.

### Refunds and fairness

- **Unused credits:** refundable within 30 days of purchase.
- **Our fault:** if a migration fails the check report because of a Relaunch bug and we can't fix it within 5 working days, the credits for that project come back.
- **Undo** does not return credits automatically (the data was moved). Support can return them case by case, for example when a run was started on the wrong store.
- **Founding customers** (first 25 agencies): 40% off their first credit pack, and the first migration free in exchange for a case study. Align this with the Simplified Admin founding offer.

### Screens

- **Scan report:** a price line: "This store: 2,340 products, 3,100 variations (counts as 620), 9,100 customers, 18,200 orders = **30,260 entities, size M: 2 credits or €179**."
- **Trial run report:** "Price locked: 2 credits, valid until 12 Jan." Also shows the balance.
- **Migrate button:** "Start migration (uses 2 credits)". A confirm dialog repeats what's included and the 60-day window.
- **Account screen:** credit balance with expiry dates, history per project (store names, tier, credits, date, free-until date), and a "Buy credits" button to the checkout.
- **Project header:** "Included until 11 Mar" or "Extend sync: 1 credit for 60 days".

### How it is enforced

- **The credit ledger lives on our server,** not only in the plugin, because the plugin is GPL and can be edited. The same server will later run AI mapping and sign the check report PDF. Those server features are the real reason to pay; the credit check only has to stop casual misuse.
- **API** (signed with the licence key):
  - `POST /quote` with the entity counts, returns tier and credits
  - `POST /charge` with the project ID; idempotent, so a retry never charges twice
  - `GET /balance`, returns credits with expiry dates and project history
  - `POST /extend` with the project ID, for the 60-day extension
- **If our server can't be reached:** a new paid run can't start (the screen says why and offers a retry). Runs and syncs that were already paid for keep working. The free tier never needs the server.
- **Billing:** Freemius, as for Simplified Admin. Packs and single migrations are one-time purchases with a pricing ID per product; a webhook adds the credits to the ledger. Kit refills come with the subscription renewal. Enable "limit refunds to unused credits".
- **Plugin tables:** `relaunch_runs` gets `project_id`, `entity_count`, `tier`, `credits_charged`, `charged_at` and `included_until`.
- **Server tables:** `credit_lots` (account, credits left, source: pack, kit, refund or manual; expires_at) and `charges` (account, project_id, tier, credits, lots used, created_at).

### Rollout

| When | What |
|---|---|
| January pilot | No licensing in the plugin. Pilot agencies migrate free or through a manual payment link. Log entity counts, tier and hours saved per project to test the tiers. |
| After the pilot (February) | Server ledger and the `/quote` and `/charge` API. Credits added manually after a payment link. |
| Version 1.1 | Freemius checkout, the account screen, kit refills, and an automatic price line in the scan report. |

### What the pilot must answer

1. Migrations per agency per year, by tier: this sets the pack sizes.
2. Hours saved per migration against the old way: this sets the price headroom.
3. Do agencies pass the migration cost on to their client?
4. Pay per migration or prepay: which do they choose when shown real prices?
5. Is the ÷5 weighting for variations fair on real stores, and are the tier boundaries in the right place?
6. **Content (v1.1):** how do content items count towards store size? Most content sites stay well below 5,000 items, so a blog relaunch would always land in the smallest paid tier. Test whether agencies expect a cheaper content-only option, a higher free limit for content, or the same tiers.

## Open questions

1. What hosting are our clients' old stores on? This decides how important the REST-key fallback is.
2. How many of our relaunches involve WPML or Polylang? If most do, multilingual moves into v1.
3. Typical size of our clients' stores: products, variations, orders?
4. AI: agency's own key in v1, or through our server from the start?
5. Name: "Relaunch" is a working name. Check for conflicts before using it publicly.
6. Pricing: see "What the pilot must answer" under "Pricing and credits".
7. Content in v1.1: in the pilot, how many relaunches had content worth moving (from the scan's "Other content" list), which post types, and which page builder? This decides the order of the 1.1 work.
