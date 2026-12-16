# Relaunch: local test stores

Two WooCommerce stores on your machine, no Docker needed:

| Store | URL | What |
|---|---|---|
| old | http://localhost:8081/wp-admin | WordPress 6.2 + WooCommerce 7.9, legacy order storage, seeded with the messy Bakkerij van Dam data from the design |
| new | http://localhost:8082/wp-admin | Latest WordPress + WooCommerce (HPOS; `NEW_ORDER_STORAGE=posts ./dev/setup.sh` for the legacy tables), ACF and Rank Math, the redesign's fields (`dev/new-store-fields.php`), attributes and categories (`dev/seed-new.php`); Relaunch active (symlinked from `../relaunch`) |

Login on both: `admin` / `admin`. `serve.sh` also starts a fake CDN on http://127.0.0.1:8083 (`dev/cdn-router.php`): three old-store images live there, served without a file extension (JPEG, WebP, AVIF).

## Needs

PHP 8.x with mysqli and gd, MySQL or MariaDB running with a passwordless `root`, WP-CLI.

## Use

```bash
./dev/setup.sh      # builds both stores from scratch (about 1 minute), seeds the old one
./dev/serve.sh      # starts both on PHP's built-in server
```

The setup writes a read-only REST key for the old store to `dev/sites/old-store-keys.txt`.

Connect and scan from the terminal:

```bash
source <(sed 's/^/export /' dev/sites/old-store-keys.txt)
wp --path=dev/sites/new relaunch connect --store=http://localhost:8081 --key=$consumer_key --secret=$consumer_secret
wp --path=dev/sites/new relaunch scan
wp --path=dev/sites/new relaunch mapping     # the suggested mapping
wp --path=dev/sites/new relaunch trial       # runs everything through the mapping, writes nothing
wp --path=dev/sites/new relaunch mapping --set=duplicate_sku=suffix   # the seed's duplicate SKU blocks until you pick this
wp --path=dev/sites/new relaunch migrate     # products, variations, images, customers, orders (refunds, notes), coupons, reviews, Analytics
wp --path=dev/sites/new relaunch check       # old vs new: counts, per status, per year, links, 10-order spot check, field-level check of 20 items per type; builds the redirects
wp --path=dev/sites/new relaunch check --sample=all   # the field-level check on every moved product, customer and order
wp --path=dev/sites/new relaunch redirects --format=nginx   # or csv, redirection, rankmath, htaccess
wp --path=dev/sites/new relaunch pdf report.pdf             # the check as a PDF for the client
wp --path=dev/sites/new relaunch sync --enable              # sync until go-live: every 15 min via WP-Cron, first sync now
wp --path=dev/sites/new relaunch sync                       # one sync now
wp --path=dev/sites/new relaunch sync --status              # last sync, conflicts, go-live checklist
wp --path=dev/sites/new relaunch sync --disable
wp --path=dev/sites/new relaunch sync --done=maintenance   # tick a go-live step done by hand (maintenance, redirects, domain, test_order)
wp --path=dev/sites/new relaunch runs
wp --path=dev/sites/new relaunch undo last --yes
```

A migration starts only after a clean trial on the current mapping. Run it twice and the second run updates the same 62 products, 121 customers and 360 orders (the ID map in `wp_relaunch_map` remembers what became what). Undo deletes exactly what a run created and leaves the new store as `setup.sh` made it. `migrate` also picks up a run whose last request died.

On this machine the full run takes about 50 s. Notes and refunds are fetched 8 orders at a time (twice as fast here, where PHP's built-in server has 4 workers).

Sync test: place an order on the old store (`wp --path=dev/sites/old eval-file` with `wc_create_order()` for a new customer, then `wc_reduce_stock_levels()`), run `relaunch sync`: the order, its notes, the customer and the stock arrive. Edit that order on the new store, change it on the old one, sync again: it is listed as a conflict and left alone.

Redirects: the dev stores keep their product URLs, so only 3 categories get a redirect (a renamed parent and a skipped category). To see product redirects, set the new store's product base to `/winkel` (Settings → Permalinks) and run the check again: 57 redirects. The `.htaccess` and nginx exports were tested on real Apache 2.4 and nginx 1.24.

Emails: `dev/mail-log.php` (mu-plugin on the new store) writes every `wp_mail()` call to `dev/sites/new-mail.log`: `attempt` when it is called, `SENT` when no filter stopped it. A migration must leave no `SENT` lines; so far it leaves no lines at all.

Or in the browser: new store → Relaunch → paste the URL and keys → Start scan.

## What the seed plants on purpose

62 products (simple, variable, grouped, external), 120 customers, 360 orders over 2022–2026 (35% guests, refunds, notes), 5 coupons, 40 reviews, and the cases the scan and mapping must handle:

- prices include VAT: BTW 9% (standard) and a "BTW hoog" 21% class used by a Sunday-delivery fee on about 10% of orders. The new store has only the 9% rate, so the run notes that 21% isn't set up and the orders keep its label and amounts

- custom fields of every type: `_old_dimensions` (30x40 cm), `allergenen` (ACF pair), `_houdbaarheid` (3 dagen), Yoast SEO, serialized `_wc_gpf_data`, URL, yes/no, date, HTML, EAN, `combineer_met` (ID of another product)
- local attribute "Kleur" with Rood / rood / ROOD / Red, plus "Zwart" on Olijvenbrood (no Color term on the new store)
- allergen "lupine" on Paasbrood (no choice for it in the new store's Allergens field, and the scan's samples don't see it, so it first shows up in the trial)
- a duplicate SKU, an image file that is missing (Kerststol)

A fresh trial lists exactly these: duplicate SKU (blocks), "12 cm" that can't split into width × height, lupine, Zwart, the Kerststol image, and the unmapped fields.
- a custom table `wp_bvd_bezorgslots` and a stub "WooCommerce Subscriptions" plugin, for the warnings

Hard cases (0.95):

- three gallery images on the fake CDN, with no file extension and in WebP and AVIF
- a JSON field `_bvd_specs` with a `merk` key: the mapping suggests "Take one key" → Brand
- a product deleted after it was ordered ("Speculaasbrok", orders 111–113): kept as a text line
- an order at 00:30 on 1 January (CET), which is still the old year in UTC
- coupon KERST2024 with products, an expiry date and a category the new store doesn't have; two reviews on hold
- on the new store: coupon `welkom10` already exists (left alone) and two test orders, which every run leaves alone (the check counts only moved orders and flags a test order whose number a moved order also uses)

## Bigger catalogue

```bash
wp --path=dev/sites/old eval-file dev/seed-scale.php        # grows the old store to 1,284 products
```

On this machine: trial 8 s, migrate 73 s, rerun 38 s, undo 48 s. The copies share EAN codes, so the trial shows "Duplicate GTIN / EAN" (WooCommerce refuses a GTIN twice).

## Tests

Unit tests (no WordPress needed):

```bash
php relaunch/tests/run.php
```

End to end, on the two test stores (run `setup.sh` and `serve.sh` first). It connects, scans, runs the trial, migrates, checks counts and content against the old store, reruns, exports redirects in all five formats (and runs `nginx -t` on the nginx one), makes the PDF, runs sync through WP-Cron with a conflict, tests old-number search and tracking, checks Analytics, then undoes everything. It also dumps 11 tables of the old store before and after, and fails if anything in them changed. 56 checks, about 4 minutes:

```bash
./dev/test-e2e.sh
```

The installable zip, and a test that installs it on a clean WordPress + WooCommerce site, activates, uses it, deactivates and uninstalls it (12 checks):

```bash
./bin/build-zip.sh
```

```bash
./dev/test-zip.sh
```

`build-zip.sh` checks that the version in `relaunch.php`, the `RELAUNCH_VERSION` constant and the readme's Stable tag match, lints every file, and writes `dist/relaunch-<version>.zip` without the tests.

GitHub Actions (`.github/workflows/tests.yml`) runs all three on every push: unit tests on PHP 7.4, 8.1 and 8.3, the end-to-end test with HPOS and with the old order tables, and the zip test. The zip is kept as a download on each run (artifact `relaunch-plugin-zip`).

The end-to-end test found one write to the old store: asking WooCommerce's REST API for a review's `verified` field makes the old store save a `verified` comment meta as a cache. Relaunch now asks for reviews without that field and lets the new store work it out.

## Gotcha

WooCommerce and Rank Math redirect to their setup wizards on the first plugin activation after install, which makes WP-CLI exit silently with status 0. `setup.sh` retries the Relaunch activation until `wp plugin list` shows it active.
