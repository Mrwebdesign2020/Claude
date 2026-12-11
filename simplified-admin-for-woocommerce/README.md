# Simplified Admin for WooCommerce

A WordPress plugin that gives wp-admin a simplified, store-first menu and lets site owners apply their own logo and brand colours. See `readme.txt` for the user-facing description.

## Development

Requirements: PHP 8.1+, Composer, Node 22.12+, Docker (for wp-env).

```bash
composer install
npm install
npm run build        # or: npm start
npm run env:start    # WordPress + WooCommerce at http://localhost:8888 (admin / password), seeded with a demo store
```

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

## Hooks

- `sawc_menu_items` – filter the simplified menu items.
- `sawc_menu_user_eligible` – filter whether the current user gets the simplified menu.
- `sawc_variations_editor_active` – filter whether the simplified variations editor replaces WooCommerce's Attributes and Variations tabs.
