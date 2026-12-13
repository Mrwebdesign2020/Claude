# Simplified Admin for WooCommerce

A WordPress plugin that makes wp-admin and WooCommerce product editing simpler: a store-first menu, your own branding, a card-based product editor, a variations editor, a clearer Products list and swatches on the product page. See `readme.txt` for the user-facing description.

## Development

Requirements: PHP 8.1+, Composer, Node 22.12+, Docker (for wp-env).

```bash
composer install
npm install
npm run build        # or: npm start
npm run env:start    # WordPress + WooCommerce at http://localhost:8888 (admin / password), seeded with a demo store
```

### After pulling new code

`build/` is not in git, so build again and re-run the seed (it only adds the demo settings to a store that exists):

```bash
git pull
npm install
npm run build
npx wp-env run cli wp eval-file wp-content/plugins/simplified-admin-for-woocommerce/bin/seed.php
```

### Where to find things

| Feature | Where |
| --- | --- |
| Simplified menu, branding | The admin menu; Settings › Simplified Admin › Branding / Menu |
| Products list | Products |
| Product editor (cards) | Products › click a product, e.g. Canvas Tote Bag |
| Variations editor | Products › Essential Organic T-Shirt › Variations card |
| Swatches | View the T-shirt in the shop: http://localhost:8888/product/essential-organic-t-shirt/ |
| Swatch settings | Settings › Simplified Admin › Swatches |

## Checks

```bash
composer exec phpcs        # WordPress coding standards
composer exec phpunit      # PHP unit tests (menu builder, palette)
npm run typecheck
npm run test:unit          # Vitest
npm run test:e2e           # Playwright against BASE_URL (default http://localhost:8888)
```

`test:e2e` reads `BASE_URL`, `WP_USER`, `WP_PASS`, `CHROME_PATH` and `SCREENSHOTS`. It needs a seeded site (`bin/seed.php`, run by `npm run env:start`).

## Layout

- `includes/Menu` – `MenuBuilder` (pure, unit tested) regroups `$menu`/`$submenu`; `Menu` wires it into WordPress. Items are hidden with a class, never removed.
- `includes/Branding` – colour scheme, CSS custom properties, login page and WooCommerce email branding.
- `includes/Palette.php` and `src/lib/palette.ts` – the same colour maths in PHP and TypeScript, kept in step by `tests/fixtures/palette.json`.
- `src/settings` – the React settings screen (Settings › Simplified Admin).
- `src/components` – shared UI components.

## Usage data

Opt-in, anonymous, weekly (`includes/Usage`). `Report` builds the payload (pure, unit tested); `Usage` asks for opt-in, counts screen opens, classic switches, failed saves of `sawc/v1` and the setup time of new variable products, and sends the report from WP-Cron with a neutral user agent, so the site URL is not sent. Nothing is counted before opt-in.

Reports go to `SAWC_USAGE_ENDPOINT` (https://simplified-admin.com/wp-json/sawc-usage/v1/report, set in the main plugin file; a `wp-config.php` define wins; empty turns the feature off). The receiver is the separate plugin `../sawc-usage-receiver`: install it on a WordPress site you control, copy the endpoint from its Usage page into `SAWC_USAGE_ENDPOINT`.

Test locally:

```bash
wp config set SAWC_USAGE_ENDPOINT "http://localhost:8888/wp-json/sawc-usage/v1/report"
wp option update sawc_usage yes
wp cron event run sawc_usage_send
```

## Hooks

- `sawc_menu_items` – filter the simplified menu items.
- `sawc_usage_endpoint` – the URL usage reports go to; return `''` to turn usage data off.
- `sawc_menu_user_eligible` – filter whether the current user gets the simplified menu.
- `sawc_variations_editor_active` – filter whether the simplified variations editor replaces WooCommerce's Attributes and Variations tabs.
