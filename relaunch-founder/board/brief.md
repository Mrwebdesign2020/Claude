# Board brief: Relaunch (working name)

13 December 2026. This brief stands on its own: it contains the idea file and
the facts gathered so far. Numbers marked "assumption" have not been tested.

## The idea file

- **What it is:** a WordPress plugin that moves products, customers and orders from an agency client's old live WooCommerce store into the rebuilt new store, even when the new build changed the data structure (new custom fields, rebuilt attributes, new categories), and proves afterwards that nothing was lost.
- **Who it is for:** web agencies and freelancers who rebuild WooCommerce stores for clients. The user is the agency developer or project lead, not the store owner. First user: the founder's own agency.
- **What it sells, at what price:** see "Pricing" below.
- **Where and how:** online. Free part on WordPress.org; paid migrations checked against the founder's own server. First customers from the founder's agency network, then Reddit and Facebook WooCommerce groups. Guided pilot to agencies from 4 January 2027.
- **Budget and constraints:** the founder runs a Dutch WordPress agency and builds largely with Claude ("vibe-coding" with tests). A second plugin, Simplified Admin for WooCommerce (a simpler admin for agencies' clients, in beta), launches the same week. No outside money. No budget figure set.

## What the product does (from the v1 spec)

1. **Connect:** the new store connects to the old one, either with read-only WooCommerce REST API keys (works today) or a small read-only "source agent" plugin on the old store (adds customer passwords and custom tables; due end of December).
2. **Scan report:** counts everything and lists every custom field with fill rate, sample values, detected type and probable source plugin. Spots near-duplicate attribute values ("Rood", "rood ", "Red"). Useful on its own as a free "store audit" in sales conversations.
3. **Mapping:** every old field mapped to a new field, with transforms (split "30x40 cm" into width/height/unit, merge, convert units, value tables, find and replace). Suggestions from fixed rules first, then optional AI for the rest (AI sees only field names and product sample values, never customer or order data; never auto-applied below high confidence). Mappings can be saved as reusable templates.
4. **Trial run:** the whole migration without writing anything, with a problem report (missing required fields, duplicate SKUs, 404 images, unmatched values).
5. **Migrate:** background batches, pause and resume, safe to rerun (an ID table prevents duplicates), undo per run. Never changes the old store; blocks all customer emails.
6. **Sync until go-live:** new orders, customers and stock from the old store every 15 minutes until the domain switch, with a go-live checklist.
7. **Check and redirects:** counts and order totals per year compared old against new, link checks, a random spot check, redirects for changed URLs (CSV, Redirection, Rank Math, .htaccess, nginx), and a PDF report for the client.

Not in version 1: other source platforms (Shopify, Magento, Lightspeed; covered by Cart2Cart and LitExtension), subscriptions, bookings, memberships, bundles, multilingual (first addition if pilots need it), saved payment cards, multisite.

**Status:** version 0.95 built (check report, redirects, PDF, original order numbers), with automated tests and CI. Plan: 1.0 by 30 December, tested on two copies of real client stores; launch to agencies 4–8 January 2027 as "we migrate your next relaunch with you" (hands-on, free or cheap, for feedback and a case study).

**Pilot success measures (from the spec):** on 2 real client relaunches: agency hours against the last comparable project done with WP All Import; counts and order totals match; 100% of changed URLs redirected; no customer emails sent and no changes to the old store.

## Pricing (proposal, to be tested in the pilot)

- **Store size** = products + (variations ÷ 5) + customers + orders, measured exactly by the scan.
- **Tiers, one migration:** free up to 100 products (no customers or orders); S up to 5,000 entities €79; M 5,001–50,000 €179; L 50,001–250,000 €399; XL over 250,000 on request from €699.
- **One migration includes** 60 days of reruns, undo, sync, the check report and redirects. Price locked at the first trial run; charged when the first real run starts. Extending sync past 60 days costs 1 credit per 60 days.
- **Credits:** S=1, M=2, L=4. Packs: 5 for €349 (€70 each), 15 for €899 (€60), 40 for €1,999 (€50), valid 24 months.
- **Agency kit:** yearly credit refill added to a Simplified Admin plan: +€299 for 6 credits, +€899 for 20, +€1,699 for 40.
- **Refunds:** unused credits within 30 days; credits back if a Relaunch bug breaks a migration and isn't fixed within 5 working days.
- **Founding offer:** first 25 agencies get 40% off their first pack and a free first migration in exchange for a case study.
- **Enforcement:** credit ledger on the founder's server (the plugin is GPL, so local checks can be edited out); Freemius for billing from version 1.1. No licensing during the January pilot.

## Market facts gathered so far

**Competitors and alternatives**
- Generic import/export plugins on WordPress.org: WP All Import (100,000 active installs, 4.7★; imports any post type, custom fields, taxonomies and users, with WooCommerce through add-ons, so its installs are not all WooCommerce migrations; paid licences, moving from lifetime to annual pricing, reviewers complain about paying extra for add-on packs), WebToffee Product Import Export (80,000, 4.6★), Order Import Export (50,000, 4.7★), Customers Import Export (50,000, 4.8★). These are CSV tools: the user builds the mapping and nothing verifies the result.
- Cross-platform migration services: Cart2Cart and LitExtension, priced per migration by entity count (third-party listings say from about $69–79; Cart2Cart lists about $999 for an assisted migration of 60,000 entities with 25 engineer-hours). LitExtension has a WooCommerce-to-WooCommerce page; Relaunch's spec treats them as covering other platforms, not restructuring within WooCommerce.
- Whole-site cloning tools (All-in-One WP Migration 5 million installs, Duplicator 1 million) copy a site as is; they don't move data into a rebuilt store.
- No WordPress.org plugin was found that does WooCommerce-to-WooCommerce migration with field mapping, sync until go-live, a verification report and redirects together.

**Pain seen in reviews** (133 sampled 1–3★ reviews of 6 import/export plugins): 33% describe failed or broken imports, 29% involve orders, customers or passwords, 16% complain about paywalls or add-on packs, 8% mention moving to a new site. Examples: an order import that "kept loading and created 1,300+ blank orders"; a customer import where "4,500 accounts had to be reset because billing information was imported into the wrong fields"; "after export and import in the new site, all passwords were wrong".

**Value anchor (assumption):** a manual WooCommerce relaunch migration takes an agency about 2–5 days; at €75–100 an hour that is €1,200–4,000 of time. Relaunch's goal is under half a day.

**Pricing model test (assumptions only):** with 100 paying accounts (45% freelancers doing 1.5 migrations a year, 40% small agencies doing 4, 15% mid-sized agencies doing 12), pay-per-migration earned about €61,500 in year 1 and credit packs about €67,600; an unlimited yearly plan about €47,900. The real number of relaunches per agency per year is unknown.

## Open numbers nobody has yet

- How many agencies do WooCommerce relaunches, how many a year each, and how big the stores are.
- Hours actually saved per migration.
- Whether agencies pass the migration cost on to their client.
- How the first 100 paying agencies are reached and what each costs to win.
- How often a pay-per-migration buyer comes back.
