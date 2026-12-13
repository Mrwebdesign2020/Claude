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
| 06 / 06b Done | "Your admin is simplified": items hidden, roles simplified, 1 click to undo; next steps checklist; tips opt-in; Go to dashboard / See it as your client sees it. |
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
- Third-party menu detection: read `$menu` on `admin_menu` late priority for an administrator, store a snapshot (`sawc_menu_snapshot`) so the wizard can list "Other plugins" with real names and the real count ("22 items").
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
- Done: stats from what was applied; next steps link to the Menu tab (fine-tune per role) and to dashboard widgets once that exists.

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

## Decisions needed before building

1. **Can clients get back to the full menu?** Today every simplified user has a "Full WordPress menu" link. For client roles the design implies no. Recommendation: no link for client roles; keep it for the own-shop admin.
2. **Hidden or blocked?** Hiding a menu item does not stop someone opening its URL. Recommendation: keep hiding only for this release, and say so in the copy ("hidden from the menu"); blocking URLs per role is a later feature.
3. **Tips opt-in on the Done screen.** It needs a mailing service and a privacy note, and the plugin must send nothing without consent. Recommendation: leave it out of the first build, or post to an endpoint on simplified-admin.com once you choose the service.
4. **Preview copy.** "This is exactly what your client sees" is not strictly true without switching users. Recommendation: "Previewing the Shop manager menu." Alternative: real user switching, which is much more work.
5. **"Most common" badge** on "I'm building it for a client": keep it only if it is true for your users; otherwise drop it.
6. **Dashboard widgets and the "Need help? Contact your web agency" card** (screen 07): not part of the wizard; plan them as the next feature, or include them now (adds a phase).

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
