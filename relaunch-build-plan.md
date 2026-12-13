# Relaunch: build plan and roadmap

Working name: Relaunch (store migration plugin for redesigns). Spec: `relaunch-v1-spec.md`. Design: Figma file "Relaunch – migration plugin v1 screens" (7 screens + API-key screen, clickable prototype).

Date of this plan: 13 Dec 2026. Goal: a usable **0.9 by Thu 17 Dec** and a launch of both plugins (Relaunch and Simplified Admin) to agencies in the **week of 4 Jan 2027**.

## The one decision that makes 0.9 possible in days

**In 0.9 the new store reads the old store through WooCommerce's own REST API with read-only keys.** That is the "Connect with API keys" screen from the design. It becomes the main path for now.

Why this is the fast route:

- Every WooCommerce store already has this API. There is no second plugin to build, install or sign.
- The API hides how the old store saves orders (HPOS or the older posts table). We get the same JSON either way.
- On the new store we write through WooCommerce's own functions (`wc_get_product`, `WC_Order`, `WC_Customer`), which handle HPOS for us.

What we give up until the API part is built (end of December):

- Customer passwords (customers set a new one at their first login).
- Custom tables and some hidden plugin fields.
- Speed (100 items per request).

The **source agent with the pairing key** (screen 1 in the design) is "the API part". It goes last, once the whole flow works end to end. Because the plugin reads through one small "source" class, swapping the REST source for the agent later doesn't touch the screens or the migration code.

## How we build it (same way as Simplified Admin)

- **One screen per session block.** Input for each block: the matching part of the spec, a screenshot of the Figma screen, and the code so far. Output: a working screen, committed.
- **No build step.** Plain PHP pages inside wp-admin, using WordPress's own admin classes (`notice`, `button-primary`, `widefat` tables), plus a small vanilla JS file for progress polling. This matches the design, which was drawn as a standard wp-admin page.
- **Background work through Action Scheduler** (ships with WooCommerce). Every job runs in small batches, so it survives cheap hosting and closed browser tabs.
- **WP-CLI from day 1:** `wp relaunch scan`, `wp relaunch trial`, `wp relaunch migrate`, `wp relaunch undo`. We test faster from the terminal than by clicking, and big stores need it anyway.
- **Two local test stores with wp-env:**
  - **Old:** WooCommerce 7.9, legacy order storage, seeded with the messy data from the design: `_old_dimensions`, `_allergenen`, local attribute "Kleur" with Rood / rood / ROOD / Red, Yoast titles, a few missing images, a duplicate SKU.
  - **New:** latest WooCommerce with HPOS, ACF and Rank Math, with the target fields already created.
  - The seed script is the test: if the check screen says everything matches on this pair, the day's work is done.
- **Unit tests only for transforms** (split "30x40 cm", extract number, value table, Yoast → Rank Math). They are pure functions and break easily.
- **End of each day:** run the seeded migration from scratch, undo it, run it again. Commit and tag.

### Code layout

```
relaunch/
  relaunch.php                 bootstrap, menu, capability checks
  includes/
    Source/RestSource.php      reads the old store (0.9)
    Source/AgentSource.php     reads through the source agent (later)
    Migrate/PostWriter.php     any post type, fields, terms, media (1.1)
    Migrate/References.php     second pass: converts IDs in fields and blocks (1.1)
    Migrate/ContentUrls.php    rewrites old-domain links and image URLs (1.1)
    Scan/Scanner.php           counts + custom field discovery
    Mapping/Rules.php          fixed rules that suggest mappings
    Mapping/Transforms.php     split, extract number, value table, copy
    Run/Runner.php             trial and real runs, in batches
    Run/IdMap.php              old ID → new ID (table relaunch_idmap)
    Run/Undo.php               deletes everything a run created
    Safety/EmailBlock.php      no customer emails during a run
    Check/Checker.php          counts and totals per year
    Redirects/Exporter.php     CSV, Redirection, Rank Math, .htaccess, nginx
    Cli/Commands.php
  admin/
    views/connect.php, scan.php, mapping.php, trial.php, migrate.php, sync.php, check.php
    js/progress.js
    css/admin.css
```

## Roadmap

Each "session" is a 3–4 hour block like the Simplified Admin build. Dates assume one session a day; two in a day pulls everything forward.

### Version 0.9: products, customers and orders move safely (Mon 14 – Thu 17 Dec)

| Day | Session | Screens | Done when |
|---|---|---|---|
| Mon 14 Dec | Skeleton, wp-env pair + seed script, Connect with API keys, Scan report | 1b, 2 | Scan of the seeded old store shows the right counts and finds all custom fields with fill rate, samples and guessed source |
| Tue 15 Dec | Mapping with fixed rules (no AI), transforms, preview on 5 real products, value table; trial run that writes nothing | 3, 4 | Trial run lists the seeded problems: duplicate SKU, missing images, unmatched values |
| Wed 16 Dec | Migrate products: categories, global attributes, simple and variable products, images in batches, ID map, undo | 5 (products) | 1,284-style seeded catalogue migrates, undo removes all of it, rerun gives the same result |
| Thu 17 Dec | Customers and orders (status, line items, VAT, refunds, notes, original order number), email blocking, counts check | 5, 7 (counts only) | Counts and order totals per year match; no email leaves the new store. **Tag 0.9** |

**0.9 leaves out:** sync until go-live, redirects, PDF report, AI suggestions, source agent, passwords, custom tables. The mapping template save and the export dialog can stay as they are in the design but do nothing yet.

### Version 0.95: ready for a real relaunch (Fri 18 – Wed 23 Dec)

| Day | Session | Done when |
|---|---|---|
| Fri 18 Dec | **Real store test:** run 0.9 on a local copy of one of our own clients' old stores. Write the fix list. | We know what breaks on real data, not just on the seed |
| Mon 21 Dec | Fix list + hard cases: local → global attributes, serialized and JSON fields, images from a CDN or other domain, order ID collisions | Fix list is empty for that client store |
| Tue 22 Dec | Sync until go-live: new orders, customers and stock every 15 minutes, conflict rule, go-live checklist | Place an order on the old store, see it on the new one within one sync |
| Wed 23 Dec | Check & redirects: totals per year, link check, 10-order spot check, redirect export in 5 formats, PDF report | Every changed product and category URL has a redirect. **Tag 0.95** |

Christmas: 24–27 Dec off.

### Version 1.0: the API part and AI (Mon 28 – Wed 30 Dec)

| Day | Session | Done when |
|---|---|---|
| Mon 28 Dec | **The API part:** source agent plugin for the old store, pairing key, signed HTTPS endpoints. Adds passwords (same hash), custom tables and all meta. **Endpoints are content-agnostic** (any post type, taxonomy, user, attachment; spec: "Source agent endpoints"), so 1.1 needs no new agent. The scan report gets its "Other content on this site" list. Screen 1 becomes the main path again, API keys stay as the fallback. | Same seeded migration through the agent; customers can log in with their old password; the scan lists the seeded posts, pages and one custom post type |
| Tue 29 Dec | AI mapping suggestions for the fields the rules don't cover: product field names and sample product values only, agency's own API key, never applied below high confidence | The 5 seeded "unknown" fields get sensible suggestions; nothing customer- or order-related is sent |
| Wed 30 Dec | Second real store test (different client, ideally the other order storage type). Fixes. **Tag 1.0** | Both pilot stores pass the check screen |

### Launch prep for both plugins (Thu 31 Dec – Sun 3 Jan)

- **Packaging:** zip downloads with a simple licence check or none at all. For a market test, a manual "founding customer" payment link is enough. Licensing and auto-updates can wait for real buyers.
- **WordPress.org:** submit the free parts (Simplified Admin, and later the Relaunch source agent + scan report) as early as possible. The review queue is slow, so the January launch must not depend on it.
- **One landing page per plugin**, with the founding offer. For Relaunch, record a 2-minute walkthrough. The Figma prototype works for this until the plugin has real screens.
- **Feedback loop:** a short form inside each plugin ("What almost stopped you?") and a 20-minute call offered to the first 10 agencies.
- **Who to reach first:** agencies in our own network, then the Reddit and Facebook groups from the research (r/woocommerce, r/WordPress, the Dutch WordPress community).

### Launch week (Mon 4 – Fri 8 Jan 2027)

- Both plugins go out to the first agencies on Monday.
- Relaunch is offered as "we migrate your next relaunch with you": hands-on and free or cheap, in exchange for honest feedback and a case study.
- **Measure:**
  - installs
  - finished scans (the free part is the hook)
  - finished migrations
  - hours saved compared with WP All Import
  - the first paid founding customer

### Version 1.1: WordPress content (February – March 2027)

Spec: "Version 1.1: WordPress content". Starts after the pilot review. If the pilot shows multilingual is needed more urgently, the two swap places. Order of the work, one session each:

| Session | What | Done when |
|---|---|---|
| 1 | Seed: posts, pages with hierarchy, a custom post type with ACF fields (relationship, gallery, file), a custom taxonomy, an Elementor page, internal links | The seed is the test, as for the store |
| 2 | "What to bring along" screen: post types, statuses, merge or rename; scan per post type | Tick posts and the custom post type, untick pages |
| 3 | General writer: items, fields through the mapping, terms, authors, featured images; trial run | Seeded content migrates; undo removes it all |
| 4 | Second pass: ID references (known ACF types, "this field contains IDs of"), unresolved references in the trial run | Every relationship and gallery points to the new items |
| 5 | URLs in content and blocks, shortcodes listed, page builder choice (plain text or fields only) | No link in the new content points to the old domain |
| 6 | Check report, redirects and sync per post type | Check screen matches; every old post URL has a redirect |
| 7 | Real site test on a non-shop client relaunch, then fixes. **Tag 1.1** | A real content relaunch passes the check screen |

## Risks and how we keep them small

| Risk | What we do |
|---|---|
| Real client data on our laptops | Only local copies, deleted after the test. AI never sees customer or order data. No uploads to outside tools. |
| Orders are harder than products | WooCommerce's own order functions on the new side, reading through the REST API on the old side. Totals per year are the hard test every day. |
| Images make runs slow or time out | Separate image queue in small batches. A failed image is logged and skipped, never blocks the run. |
| Emails sent to real customers during testing | Email block active for every run plus a mail catcher in wp-env. Tested on day 4, not at the end. |
| Two launches in one week spread us thin | Simplified Admin is already in beta: its January work is packaging and the landing page. Relaunch launches as a guided pilot, not self-serve. |
| Content (1.1) creeps into 1.0 | 1.0 only gets the content-agnostic agent and the "Other content" list in the scan. Everything else waits for 1.1, after the pilot. |
| "A couple of days" turns into two weeks | 0.9 scope is fixed above. Anything new goes onto the 0.95 or 1.0 list, not into the current day. |

## Decisions for you

1. **Which client store do we copy for the real test on 18 Dec?** Ideally a recent relaunch where you know what went wrong with WP All Import.
2. **Payment for the founding offer:** decided in the spec ("Pricing" → Rollout): no billing during the January pilot, but a real price quoted after each scan as a price test; a manual payment link with a prepaid balance on our server in February; Freemius and the premium build in 1.1.
3. **Name:** "Relaunch" is still a working name. Check it before the landing page goes up.
