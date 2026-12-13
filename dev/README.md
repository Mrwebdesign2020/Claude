# Relaunch: local test stores

Two WooCommerce stores on your machine, no Docker needed:

| Store | URL | What |
|---|---|---|
| old | http://localhost:8081/wp-admin | WordPress 6.2 + WooCommerce 7.9, legacy order storage, seeded with the messy Bakkerij van Dam data from the design |
| new | http://localhost:8082/wp-admin | Latest WordPress + WooCommerce (HPOS), ACF and Rank Math, the redesign's fields (`dev/new-store-fields.php`), attributes and categories (`dev/seed-new.php`); Relaunch active (symlinked from `../relaunch`) |

Login on both: `admin` / `admin`.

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
wp --path=dev/sites/new relaunch migrate     # products, variations, categories, attributes, images
wp --path=dev/sites/new relaunch runs
wp --path=dev/sites/new relaunch undo last --yes
```

A migration starts only after a clean trial on the current mapping. Run it twice and the second run updates the same 62 products (the ID map in `wp_relaunch_map` remembers what became what). Undo deletes exactly what a run created and leaves the new store as `setup.sh` made it.

Or in the browser: new store → Relaunch → paste the URL and keys → Start scan.

## What the seed plants on purpose

62 products (simple, variable, grouped, external), 120 customers, 360 orders over 2022–2026 (35% guests, refunds, notes), 5 coupons, 40 reviews, and the cases the scan and mapping must handle:

- custom fields of every type: `_old_dimensions` (30x40 cm), `allergenen` (ACF pair), `_houdbaarheid` (3 dagen), Yoast SEO, serialized `_wc_gpf_data`, URL, yes/no, date, HTML, EAN, `combineer_met` (ID of another product)
- local attribute "Kleur" with Rood / rood / ROOD / Red, plus "Zwart" on Olijvenbrood (no Color term on the new store)
- allergen "lupine" on Paasbrood (no choice for it in the new store's Allergens field, and the scan's samples don't see it, so it first shows up in the trial)
- a duplicate SKU, an image file that is missing (Kerststol)

A fresh trial lists exactly these: duplicate SKU (blocks), "12 cm" that can't split into width × height, lupine, Zwart, the Kerststol image, and the unmapped fields.
- a custom table `wp_bvd_bezorgslots` and a stub "WooCommerce Subscriptions" plugin, for the warnings

## Bigger catalogue

```bash
wp --path=dev/sites/old eval-file dev/seed-scale.php        # grows the old store to 1,284 products
```

On this machine: trial 8 s, migrate 73 s, rerun 38 s, undo 48 s. The copies share EAN codes, so the trial shows "Duplicate GTIN / EAN" (WooCommerce refuses a GTIN twice).

## Unit tests

```bash
php relaunch/tests/run.php
```

## Gotcha

WooCommerce and Rank Math redirect to their setup wizards on the first plugin activation after install, which makes WP-CLI exit silently with status 0. `setup.sh` retries the Relaunch activation until `wp plugin list` shows it active.
