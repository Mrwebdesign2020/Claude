# Onboarding: development plan

Source: Figma file "Simplified Admin for WooCommerce — Logo kit", page "Onboarding prototype" (15 screens, 13 Dec 2026).
Target: the plugin on branch `claude/exciting-lamport-j6xwpb` (v0.11.2 + phone layout).

## What the screens ask for

| Screen | What happens |
|---|---|
| 00 Plugins | Activating the plugin opens the setup. |
| 01 Welcome | "Let's make wp-admin feel simple again". Get started, I'll set it up myself, Skip setup. "Nothing changes until you click Apply." |
| 02 / 02b Who it's for | "I'm building it for a client" or "It's my own shop". Own shop skips Roles and Branding. |
| 03a–c Preset | Shop manager, Content editor, Minimal, with a live before/after menu preview and "N items hidden". "WooCommerce detected" badge. |
| 03e Custom | Tick menu items in groups: Always visible (Dashboard), Shop, Content, Site, Other plugins (SEO, Page builder, Forms…). "7 of 22 visible". |
| 03d Own shop | Same presets, but they apply to your own account; the button is Apply. |
| 04 Roles | Tick which roles get the preset, with user counts. Other administrators keep full access unless ticked. You (administrator) always keep full access. Reset hint. |
| 05 Branding (optional) | Agency logo upload, accent colour (3 swatches + hex), toggles: login screen, admin sidebar & top bar, replace "Howdy". Live login preview. Do this later / Apply & finish. |
| 06 / 06b Done | "Your admin is simplified": items hidden, roles simplified, 1 click to undo; next steps checklist; tips opt-in (replaced by the feedback-call offer, see decisions); Go to dashboard / See it as your client sees it. |
| 07 Client preview | Admin sees the admin as a Shop manager would, with a banner and Exit preview. Dashboard has a "Need help? Contact your web agency" card. |
| 08 Setup skipped | Dashboard notice "active, but nothing is simplified yet" with Resume setup / Dismiss, and a setup checklist card (0 of 4 done). |

## What the plugin has today, and the gap

| Needed | Today | Gap |
|---|---|---|
| Different menus per preset | One fixed simplified menu (`MenuSpec`) | Presets as data; menu built from a list of visible items |
| Menus of other plugins (SEO, forms…) | Unknown items are grouped under "Full WordPress menu" | Detect them and let the picker show or hide each one |
| Per-role settings | One list of roles (`sawc_menu.roles`), default includes administrator | A profile per role: which preset/items |
| Admin always keeps full access (client path) | Administrators are simplified by default | Admin only simplified on the own-shop path |
| Clients can't escape the simplified menu | Everyone gets the "Full WordPress menu" link | Toggle only for roles that opt in (see decisions) |
| Agency logo, accent colour, login branding | Branding tab: primary colour, login toggle, menu logo, Site Logo on login | Mostly there; add login logo choice and "Replace Howdy" |
| Preview as a role | — | New preview mode with banner |
| Setup wizard, activation redirect, resume, checklist | — | New |
| Reset to default admin | Settings page has a reset for branding | One reset that clears menu profiles and branding |
| Hide dashboard widgets | — | Listed under next steps only; later phase |

## Data model

New option `sawc_setup` and a reworked `sawc_menu`:

```
sawc_menu = {
  enabled: true,
  profiles: {                      // one per simplified role
    shop_manager: { preset: "shop", items: ["dashboard","orders","products","customers","analytics","pages"] },
    editor:       { preset: "shop", items: [...] }
  },
  toggle_roles: []                 // roles that keep the "Full WordPress menu" link
}
sawc_setup = { state: "new" | "skipped" | "done", audience: "client" | "own", completed_at, steps_done: [] }
```

- Presets live in PHP (`Menu/Presets.php`) as lists of item ids, filterable (`sawc_presets`).
- Menu item ids cover the core items in `MenuSpec` plus detected third-party top-level menus (id from the menu slug).
- Hiding stays what it is today: the item disappears from the menu, nothing is deleted, capabilities don't change.
- **Migration from 0.11.x**: existing `roles` become profiles using the current fixed item set, and `sawc_setup.state` is set to `done`, so current users never see the wizard and nothing changes for them.

## Phases

### 1. Menu engine (foundation)
- `Presets` class: shop manager, content editor, minimal, custom; own-shop variants.
- `MenuBuilder` builds from a profile's item list instead of the fixed spec; hidden third-party items stay reachable through their URL as today.
- Third-party menu detection: read `$menu` on `admin_menu` late priority for an administrator, store a snapshot (`sawc_menu_catalog`) so the wizard can list "Other plugins" with real names and the real count ("22 items").
- Administrator is never simplified unless the own-shop path picked it.
- Migration and unit tests (PHPUnit): presets, building from items, migration, admin protection.

### 2. Wizard shell
- Hidden admin page `admin.php?page=sawc-setup`, full-screen layout (own header with logo, stepper, Skip setup) like the Figma frame; React app in `src/setup/` reusing `components/` (RadioCard, Toggle, ColorField, MediaField, Button).
- Activation redirect: one-time transient on activation, only for a single activation by a user with `manage_options`, never on bulk or network activation, never on AJAX/CLI.
- State lives in the browser until Apply ("Nothing changes until you click Apply"); one REST endpoint `POST /sawc/v1/setup` applies everything in one go.
- Stepper adapts to the path: client = 5 steps, own shop = Who → Preset → Done.
- Responsive from the start (works on a phone, per the earlier request).

### 3. Steps
- Who it's for: two radio cards.
- Preset: radio cards + live preview built from the real menu snapshot (before/after counts are real, not the mock numbers). Badge "WooCommerce detected" only when it is.
- Custom: grouped checkboxes from the snapshot; Dashboard locked on.
- Roles: real roles with user counts (`count_users()`), current user locked, other administrators off by default.
- Branding: logo (media library, SVG/PNG), accent colour into the existing `Palette`, three toggles; live login preview. Writes the existing `sawc_branding` option.
- Done: stats from what was applied; next steps link to the Menu tab (fine-tune per role) and to dashboard widgets once that exists; the feedback-call card (decision 3).

### 4. Preview as a role
- "See it as your client sees it" sets a short-lived user meta (`sawc_preview_role`) on the admin; while set, the menu and dashboard render with that role's profile and a banner with Exit preview.
- Honest limit: this previews the menu and screens, not the role's permissions. The banner copy should say "Previewing the Shop manager menu", not "exactly what your client sees" (see decisions).

### 5. Skipped state and settings
- Skip setup / I'll set it up myself → `state: skipped`; dashboard notice with Resume setup / Dismiss (dismiss per user), and the setup checklist card on the dashboard until done.
- Settings: "Run setup again" button, and one Reset that clears profiles and branding back to the default admin.
- The Menu tab shows per-role profiles (fine-tune later).

### 6. Finish
- i18n strings, accessibility pass (stepper semantics, focus on step change, keyboard on cards), RTL CSS.
- Tests: PHPUnit for apply/migration, Jest for the wizard state, a Playwright run in WordPress Playground through both paths on desktop and phone.
- Update the website demo: start the visitor at the wizard or keep the current guided tour (decide after it is built).

## Decisions (agreed)

1. **No "Full WordPress menu" link for client roles.** The own-shop admin keeps it. Built in phase 1 as `toggle_roles`.
2. **Hide only.** The copy says "hidden from the menu". Blocking URLs per role is a later feature.
3. **No tips opt-in. Instead, the Done screen offers a 15-minute feedback call in exchange for 50% off the lifetime deal.** This gets feedback in quickly. Details:
   - A card on the Done screen (and on the dashboard setup checklist until dismissed): "Book a 15-minute call, tell us what you think, and get 50% off the lifetime deal."
   - The button opens the booking page in a new tab. The plugin sends nothing and stores nothing, apart from a per-user "dismissed" flag.
   - The booking URL and the offer text are filterable constants, so they can change without a release, and the card is easy to switch off.
   - **Still needed:** the booking link (Calendly, Cal.com, or similar), the exact offer terms (how the 50% is given: a coupon code after the call, or a private checkout link), and an end date if there is one.
4. **Preview banner:** "Previewing the Shop manager menu".
5. **"Most common" badge:** drop it, unless usage data later shows it is true.
6. **Dashboard widgets and the "Need help? Contact your web agency" card** (screen 07) are the next feature after onboarding.

## Progress

- **Phase 1 (menu engine) is done** and pushed to the plugin branch `claude/exciting-lamport-j6xwpb`, commit a0c7841. The sandbox demo zip uses this build.
  - Classes: `Presets`, `Profiles`, `Catalog`.
  - Per-role profiles in `sawc_menu`.
  - `toggle_roles`.
  - Payments, Comments and Tools added to the spec.
  - Menu inventory saved in `sawc_menu_catalog`.
  - Old settings migrate lazily to classic profiles with the link, so existing sites see no change.
- Checks run:
  - 73 PHPUnit tests and phpcs pass.
  - tsc, lint and build pass.
  - In WordPress Playground: the old menu is unchanged. Shop preset with no link shows Dashboard, Orders, Products, Customers, Analytics, Pages, and the toggle URL is refused.

- **Phases 2 and 3 (the setup wizard itself) are done**, pushed to the plugin branch as ca5abe7. The sandbox demo zip uses this build.
  - The page is `admin.php?page=sawc-setup`. It opens once after activation on a new site, and from Settings › Simplified Admin › Menu ("Run setup again").
  - Client path: Who → Preset (live preview from the real menu, or Custom) → Roles → Branding (optional) → Done. Own-shop path: Who → Preset → Done.
  - The admin running setup always keeps the full menu (`exempt_users`). Client roles lose the "Full WordPress menu" link; own-shop roles keep it.
  - Branding sets the login logo, the accent colour, the login screen and admin colours, and "Replace Howdy". The Howdy switch only shows on WordPress versions before 6.9, which dropped the greeting.
  - Done screen: real counts and next steps, plus the feedback-call card. The card shows only when `SAWC_FEEDBACK_CALL_URL` is set (main plugin file, wp-config.php, or the `sawc_feedback_call_url` filter). Its text can be changed with `sawc_feedback_call_text`.
  - Skip setup leaves a dismissible reminder on the Dashboard and Plugins screens. Sites that used the plugin before this release never see the wizard by itself.
  - Copy changed from Figma, for honesty:
    - "1 click to undo" became "0 items deleted".
    - The Reset hint now points to "Run setup again"; the one-click Reset is phase 5.
    - The logo field no longer promises SVG, which WordPress blocks by default.
  - Checks run:
    - 80 PHPUnit tests, phpcs, tsc, lint and vitest pass.
    - Both paths were walked through in WordPress Playground on desktop and iPhone 13: the activation redirect, skip with the reminder, Custom, roles, branding (login button colour), the feedback card and "No thanks", and the menus each role ends up with.
- **Feedback call link is set**, pushed to the plugin branch as d7f258b. The sandbox demo zip uses this build.
  - The default `SAWC_FEEDBACK_CALL_URL` is now the TidyCal page https://tidycal.com/mrwebdesign/simplified-admin-feedback (free, 15 minutes, private, Monday to Friday 17:00–21:00 Amsterdam time).
  - The readme has an answer that explains the link and how to remove it.
- **Phase 4 (preview as a role) is done**, pushed to the plugin branch as e662149. The sandbox demo zip uses this build.
  - Entry points: "Preview the Shop manager menu" on the Done screen (first client role) and a Preview card in Settings › Menu with one button per simplified role.
  - A teal bar above the toolbar: "Previewing the Shop manager menu. Pages you open still use your own permissions." with Exit preview. Exit returns to Settings › Menu, or to the page the preview started from.
  - Stored as user meta `sawc_preview_role`; ends after an hour, or when the role no longer has a simplified menu. Removed on uninstall.
  - The printed menu is trimmed to what the role could open, the way WordPress does for that role. It happens on `admin_head`, after WordPress's page checks: trimming earlier made Products and Orders return 404.
  - Checks run: 82 PHPUnit tests, phpcs, tsc, lint, vitest. In WordPress Playground, the Shop manager and Editor previews match the menus of real Shop manager and Editor logins exactly (the Editor keeps "Products" for Reviews). Orders and Products still open during a preview, links without a valid nonce are refused, and the bar works on iPhone 13 without sideways scroll.
- **Phase 5 (checklist card and Reset) is done**, pushed to the plugin branch as ffbf201. The sandbox demo zip uses this build.
  - Dashboard card "Simplified Admin setup", first in the left column: Pick a preset, Choose which roles get it, Add your branding (optional), Preview as your client, with "N of 4 done" and a progress bar.
  - New or skipped site: Start setup / Resume setup button; the preview step waits until after setup. After a client setup: links to the open steps and the feedback-call offer until "No thanks". The card goes once the required steps are done (branding is optional), and never shows for own-shop setups or sites set up before the wizard. Screen Options can hide it.
  - Settings › Menu › Reset: deletes the menu and branding settings (back to how a new install starts), sets setup to "new" and opens it. Swatches, product and order screens, usage data and users' own switches stay.
  - Checks run: 82 PHPUnit tests, phpcs, tsc, lint, vitest. In WordPress Playground: new site, Skip, client setup, "No thanks", preview, Reset (back to 0 of 4 with the notice) and own-shop setup (no card).
- **Phase 6, accessibility and RTL (04e20be, pushed):** axe-core (WCAG 2.1 A/AA plus best practice) reports 0 issues on every wizard step, the settings Menu tab, the dashboard checklist card and the preview bar, in both LTR and RTL. The fix was removing nested banner and main landmarks, since WordPress already marks #wpbody as main. Keyboard-only run: focus moves to the step heading on each step change, arrow keys move between radio cards, and every control shows a focus ring. RTL mirrors correctly, including the inline-styled checklist card and preview bar, with no horizontal overflow on a phone. i18n: every JS bundle with strings loads its translations, translator comments for shared strings are unified, and the POT was regenerated (765 strings) with no make-pot warnings.
- **Website demo:** decided not to show the wizard; the demo is for trying the simplified screens. The demo seed marks setup as done for an own shop, so the demo has no activation redirect, setup notice or checklist card.
- **Next feature, dashboard widgets and the agency help card:** built in plugin commit ce9fde7, committed locally and not pushed yet. See `web/dashboard-widgets-spec.md`.

## Order and rough size

| Phase | Size |
|---|---|
| 1 Menu engine + migration | Large: the riskiest part, touches every simplified screen |
| 2 Wizard shell + activation | Medium |
| 3 Steps | Medium–large |
| 4 Preview as role | Small–medium |
| 5 Skipped state, reset, run again | Small |
| 6 Finish + tests + demo | Medium |

Phases ship in order; each one leaves the plugin working. Phase 1 can be released on its own (no visible change for existing users).
