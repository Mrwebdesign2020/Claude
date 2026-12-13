# Sandbox plan: let visitors try Simplified Admin

Goal: a visitor clicks "Try it now" and is inside a real WooCommerce admin with Simplified Admin switched on in under a minute. No sign-up and no email, and nothing they do can affect anyone else.

This plan answers open question 4 in `sitemap.md` (booked demo or sandbox).

## Recommendation in one line

Start with **WordPress Playground** for the free plugin. Add a **hosted sandbox** for the Pro and agency features only when Pro is ready to sell.

## Option 1: WordPress Playground (phase 1)

Playground runs a complete WordPress site inside the visitor's browser. A setup file called a *blueprint* installs WooCommerce and Simplified Admin, adds demo products, logs the visitor in and opens the product screen.

**Why it fits:**
- **Free.** Nothing runs on our server, so a hundred visitors at once cost the same as one.
- **Isolated by design.** Each visitor gets their own site, which disappears when they close the tab. No abuse, no cleanup, no spam.
- **The same blueprint also powers the "Live Preview" button** on the WordPress.org plugin page once the plugin is approved. One piece of work, two places.
- It is easy to rebuild whenever the plugin or the demo content changes.

**Limits to accept:**
- **First load is slower** than a normal site, because WordPress and WooCommerce start in the browser. To be measured in step 2. We show a short "Setting up your demo store" screen so the wait feels intentional.
- **Phones work but are heavier.** On a phone the button can open the demo in a new tab with a note that a laptop gives the best view.
- **No emails go out,** and changes are lost when the tab closes. That is fine for a demo, and we say so on the page.
- **Everything in the browser is public,** including the plugin code. Fine for the free plugin. **Pro code should not go into Playground** (see option 2).

## Option 2: hosted sandbox (phase 2, for Pro and agencies)

A real server creates a fresh copy of a demo store for each visitor and deletes it after a set time (for example 1 to 3 hours).

**Why later:**
- It is the only way to show Pro features (white label, saved views across client stores, the variations table) without handing out Pro code.
- It is what an agency would want before buying Agency.

**Ways to build it.** Compare current prices and terms before choosing:
- **A managed sandbox service,** for example InstaWP or TasteWP templates. Least work, with a monthly cost per number of active sandboxes.
- **Our own:** a separate WordPress multisite on a subdomain (for example `try.simplified-admin.com`). It is on its own SiteGround site, so the marketing site is never touched. A demo plugin clones a template store per visitor and deletes expired ones on a schedule. Cheaper over time, but we maintain it.

**Safeguards either way:**
- No real email sending.
- File uploads off, or limited to images.
- Plugin and theme installs off.
- A shop manager role instead of admin.
- Rate limiting per visitor.
- A banner saying "Demo store, resets in 2:41".

## The demo store (shared by both options)

The store should match the website's illustrations so the visitor recognises what they saw:

- **Products:**
  - "Linen shirt" with 30 variations (size × colour). It shows the variations table and bulk edit (€49 → €39).
  - A handful of simple products: coffee, a mug, a tote. Enough to fill the products list without clutter.
- **Two users with a role switch:**
  - "Shop manager", who sees the simple view.
  - "Admin", who sees the standard view.
  - A small link in the demo banner switches between them. This proves the main point: same data, different screen.
- **A clear way back:** the "Switch back to the standard screen" control is visible, so visitors see they are never locked in.
- **Phase 2 only:** a second store, "Northwind Coffee", with white label applied (logo, colours, trimmed menu). It shows the agency story.

### Guided first minute

A small checklist panel in the demo admin, which can be dismissed:

1. Change the price of the Linen shirt.
2. Edit stock for three variations at once.
3. Switch to the admin user and compare the screens.
4. Switch back to the standard screen.

Each item ticks off when done. When the list is complete, it shows "Get it free" (the waitlist until launch).

## On the website

- **A new page `/demo/`** with:
  - one line on what they are about to see
  - a "Start the demo" button
  - what to try (the same four steps)
  - "Nothing to install. Your demo disappears when you close the tab."
- **"Try it now" buttons** next to "Get it free" on:
  - the Home hero
  - Features
  - For agencies, as the second action, replacing "Talk to us" or sitting next to it
- **Menu:** add "Try the demo" to the phone menu's small links. On desktop, keep the main menu at four links.
- **No tracking cookies** in the demo itself. The page click can be measured once GA4 is added.

## Steps

| Step | What | Who | Needs |
|---|---|---|---|
| 1 | **Plugin zip:** a downloadable build of the free plugin that Playground can fetch. Until it is on WordPress.org, host it on simplified-admin.com with a header that lets Playground load it, which we can set. | You (the build) + me (hosting) | The plugin build |
| 2 | **Blueprint:**<br>• WooCommerce + Simplified Admin installed and switched on<br>• demo products imported<br>• both users created<br>• logged in as shop manager<br>• lands on the Linen shirt edit screen<br>Measure load time on laptop and phone. | Me | Step 1 |
| 3 | **Demo extras** inside the sandbox: the banner with role switch, plus the guided checklist. A small companion plugin installed by the blueprint, not part of the real plugin. | Me, or your plugin developer | Step 2 |
| 4 | **`/demo/` page and "Try it now" buttons** on the site, built draft-first as usual. | Me | Step 2 |
| 5 | **WordPress.org Live Preview:** add the same blueprint to the plugin's WordPress.org assets once approved. | You (SVN access) | Plugin approved |
| 6 | **Phase 2 hosted sandbox** for Pro and agencies: choose a service or build our own, then the template stores and safeguards above. | Decide later | Pro ready, Freemius live |

## Decisions needed

1. **Where is the plugin code,** and can I get a build (zip) of the free version? Step 1 depends on it.
2. **Free features only in phase 1?** This is the recommendation, because Pro code in the browser is public.
3. **For agencies:** should "Try the demo" replace "Talk to us", or sit next to it?
4. **Phase 2 timing:** at Pro launch, or only once agencies ask for it?
