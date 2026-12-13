# Sandbox plan: let visitors try Simplified Admin

Goal: a visitor clicks "Try it now" and is inside a real WooCommerce admin with Simplified Admin switched on. No sign-up, no email, and nothing they do can affect anyone else.

This plan answers open question 4 in `sitemap.md` (booked demo or sandbox).

## What we have

- **The plugin:** `simplified-admin-for-woocommerce` v0.11.2, on branch `claude/exciting-lamport-j6xwpb` of this repo.
  - It is one plugin with every feature. There is no separate Pro plugin yet, so the sandbox can show everything.
  - It needs WordPress 6.6+, WooCommerce 9+ and PHP 8.1+.
- **The zip:** `npm ci && npm run build && npm run plugin-zip` produces `simplified-admin-for-woocommerce.zip` (224 KB, 72 files). Built and checked on 13 December 2026.
- **A demo store script:** `bin/seed.php`. It is not in the zip. It creates "Studio Basics":
  - 3 variable products: Essential Organic T-Shirt (3 colours × 4 sizes), Heavyweight Hoodie and Relaxed Chino Shorts
  - Canvas Tote Bag, Organic Crew Socks and a Gift Card
  - a `shopmanager` user
  - 45 orders over 60 days, from 10 customers
  - swatch colours

## Recommendation

**WordPress Playground** runs a full WordPress site inside the visitor's browser, from a setup file called a *blueprint*.

- **Free to run,** whatever the number of visitors. Nothing runs on our server.
- **Each visitor has a private store** that disappears when they close the tab. No abuse, no cleanup.
- **The same blueprint becomes the "Live Preview" button** on the WordPress.org plugin page once the plugin is approved.
- **No Pro code to protect** for now, because there is one free plugin. If a Pro add-on comes later, it gets its own hosted sandbox (see the end of this plan).

## Tested: the blueprint works

On 13 December 2026 the blueprint was run with the Playground command-line tool, against the freshly built zip. Result:

- WooCommerce and Simplified Admin installed and activated.
- `seed.php` ran (through Playground's WP-CLI step) and built the demo store.
- The visitor lands logged in as **shopmanager** on Products.
- The simplified menu, product editor (cards, Insights panel), orders and Home dashboard all show.
- No JavaScript errors.

Draft blueprint: `web/sandbox/blueprint.json`. Things the test turned up:

1. **The dashboard figures show €0.** WooCommerce fills its sales stats in a background job, and that job did not run during setup. Fix: one more step that runs the queue (`wp action-scheduler run`), then check again.
2. **Load time in a real browser is not measured yet.** The command-line run on this 4-CPU test machine is not representative. Measure on playground.wordpress.net on a laptop and a phone before launch. Show a "Setting up your demo store" screen during the wait.
3. **Usage data is off** in the sandbox (`SAWC_USAGE_ENDPOINT` empty), so demo sites never send reports to simplified-admin.com.

## Build steps

| Step | What | Who |
|---|---|---|
| 1 | **Host the files on simplified-admin.com:** the plugin zip, plus a small demo add-on (step 3). They need a header that allows Playground to fetch them (`Access-Control-Allow-Origin`). Rebuild the zip with each plugin release. | Me |
| 2 | **Finish the blueprint:**<br>• point it at the hosted files<br>• add the stats step<br>• land on the T-shirt edit screen<br>• test in the browser | Me |
| 3 | **Demo add-on** (`sa-demo`, a separate small plugin, only used in the sandbox). It contains:<br>• the seed script<br>• a banner: "Demo store. Changes disappear when you close this tab."<br>• a switch between the shop manager view and the admin view<br>• the guided checklist below | Me |
| 4 | **Website:**<br>• `/demo/` page with what to try and a "Start the demo" button<br>• "Try it now" next to "Get it free" on Home, Features and For agencies<br>• "Try the demo" in the phone menu's small links<br>Built draft-first, previewed, then published. | Me |
| 5 | **WordPress.org Live Preview:** place the same blueprint in the plugin's WordPress.org assets once the plugin is approved. | You (SVN access) |

## Guided first minute

A small checklist inside the demo admin, which can be dismissed. Each item ticks off when done:

1. Change the price of the T-shirt in its variations card.
2. Select all Black variations and lower their price together.
3. Open the newest order and mark it completed.
4. Switch to the admin view, then to "Full WordPress menu", and back.

When all four are done: "Get it free" (the waitlist until launch).

## Demo content and the website

The website's pictures show a "Linen shirt" with 30 variations. The demo store has an "Essential Organic T-Shirt" with 12. Two options:

- **A.** Keep the demo store as it is (it is the plugin's own test store, so it is always up to date).
- **B.** Rename and extend the products in the demo add-on so they match the pictures.

Recommendation: **A**, plus one sentence on `/demo/`: "a small clothing store, Studio Basics".

## Later: a hosted sandbox

Only needed if a paid add-on comes whose code should not be public, or to show several client stores side by side for agencies. A server creates a fresh demo store per visitor and deletes it after an hour or two. Either a sandbox service (InstaWP, TasteWP; compare current prices) or our own multisite on `try.simplified-admin.com`. Safeguards:

- no outgoing email
- no plugin installs
- shop manager role
- rate limits
- a reset timer in the banner

## Decisions (13 Dec 2026)

1. **Version:** show v0.11.2 for now. Replace the zip in `web/sandbox/` after the beta.
2. **Demo content:** match the website pictures (option B). The Linen shirt has 30 variations
   (6 colours x 5 sizes) at €49, with a colour photo for each colour.
3. **For agencies:** "Try the demo" sits next to "Talk to us".

## Built (13 Dec 2026)

Files in `web/sandbox/`:

- `blueprint.json`: installs WooCommerce, the plugin and the demo add-on, seeds the store,
  logs in as `shopmanager` and opens the Linen shirt.
- `simplified-admin-for-woocommerce.zip`: v0.11.2, built from the plugin branch.
- `sa-demo/` and `sa-demo.zip`: the demo add-on.
  - `seed.php`: the plugin's `bin/seed.php`, changed to match the pictures.
  - `sa-demo.php`: the corner panel (Simple view / Standard view switch, a four-step
    checklist that ticks off from the store's own data, "Get it free"). It also adds
    `FIND_IN_SET` to SQLite, so the dashboard shows real sales.

The link: `https://playground.wordpress.net/?mode=seamless&blueprint-url=` + the raw GitHub
URL of `blueprint.json`, url-encoded. The files are served from this repo's branch for now;
move them to `main` or to simplified-admin.com before the link is shared widely.

Tested in a local Playground: the store builds, the panel starts at 0/4, all four steps tick
off, the dashboard shows €2,035.60 over 30 days, no JS errors, and the panel works on a phone.

The `/demo/` page (draft, page 97) explains the demo and links to it.

## Live (13 Dec 2026)

- `/demo/` (page 97) published.
- "Try the demo" (outline button, links to `/demo/`) added to the hero of Home, Features and
  For agencies (next to "Talk to us"). Speed Optimizer cache purged.
- Checked on desktop and phone: all four pages load, the buttons show, no JS errors.

## Phone layout (13 Dec 2026)

The demo's four steps now work on a phone (tested at iPhone 13 size, 0/4 to 4/4, no errors).

Plugin changes (in `web/sandbox/plugin-mobile.patch`, built into the demo zip; also pushed to the plugin branch `claude/exciting-lamport-j6xwpb` as 185c0a1):
- Variations: each row becomes a small card with labelled Price, Sale price, SKU, Stock and Status fields; inputs are full width, 40px tall and 16px text, so phones don't zoom in.
- Bulk edit: the popups (Set price and the rest) open as a bottom sheet instead of running off the card.
- Products and Orders lists: the title gets its own line, and status, stock, price, total and the Complete button show under each row.
- Order screen: item rows keep image, name, price and total readable.

Demo changes:
- The "Demo store" pill sits in the corner and hides while a bulk-edit popup is open.
- Seed: past orders no longer leave a variation with negative stock.

Note: the demo plugin zip is v0.11.2 plus this patch. The beta, built from the plugin branch, will include it.

## Variation groups start closed (13 Dec 2026)

- In the Variations card each colour group starts closed and opens on click; Open all / Close all sits in the toolbar.
- Searching or filtering opens the matching groups; clearing it closes them again.
- One group, or "Group by: Nothing", always shows its rows.
- Demo step 1 now reads "Open a colour in the Variations card, change the stock of one size, then Update."
- Tested: desktop open/close/search, and the phone walkthrough 0/4 to 4/4 with no errors.
- Plugin change saved as `web/sandbox/plugin-groups-closed.patch`, built into the demo zip, and pushed to the plugin branch `claude/exciting-lamport-j6xwpb` as 23ac8f0.

## Panel fits phone screens (13 Dec 2026)

- The demo panel spans the screen width minus 10px each side and scrolls inside itself when the screen is short.
- `#wpwrap { overflow-x: clip }` on phones: WooCommerce's hidden activity panel and WordPress's Screen Options/Help buttons stick out past the right edge, which let iPhone Safari scroll the page sideways and drag the panel off screen.
- The "someone else is editing" lock dialog no longer appears when switching from the simple to the standard view.
- Tested at iPhone 13, iPhone SE and a 480px-tall screen; no sideways scroll on any.
- Same sideways-scroll fix added to the plugin's simplified view (`body.sawc-simplified #wpwrap { overflow-x: clip }` under 782px), pushed to the plugin branch as e05c8b7; patch in `web/sandbox/plugin-no-sideways-scroll.patch`, built into the demo zip. The WordPress mobile menu still opens normally.
