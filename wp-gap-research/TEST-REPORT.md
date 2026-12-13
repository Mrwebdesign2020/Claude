# Test report: 13 December 2026

**Question:** can we do automated gap research on the wordpress.org plugin
directory by analysing reviews?

**Answer: yes.** Everything needed is public and reachable without a login or API key:

- The Plugins API gives installs, the star distribution, support-thread stats, the last update date and "tested up to" for up to 250 plugins per query.
- Review listings can be **filtered by star rating**, so we can pull only 1–3★ reviews.
- Each review page gives the full text, the date, and whether the developer replied.

One run of 6 niches × 5 plugins × ~15 low-star reviews took 404 requests
and about 7 minutes at 1 request per second. It collected **310 negative reviews** (plus 386 in the first, unfiltered run).

## What the test changed

The first run (`results/scan-v1-unfiltered.*`) exposed two flaws, which are now fixed:

1. **Generic plugins skewed the niches.** Keyword search returns WooCommerce, Jetpack and Contact Form 7 for "membership" and "donation". The scanner now drops plugins with ≥ 1M installs and plugins whose name or short description lacks the keyword (`--keep-generic` turns this off).
2. **The neglect rule was too strict.** WordPress 7.2 had just shipped, so almost every plugin counted as "outdated". A plugin now counts as outdated only when it is two or more minor versions behind.

## Niche scores (corrected run, `results/scan-20261213-1659.*`)

| Niche | Score | Gates | Top-plugin installs | Leader share | Main complaint themes |
|---|---|---|---|---|---|
| booking | **46.7** | pass | 354k | 25% | paywall, missing features, support |
| membership | **46.0** | pass | 841k | 36% | paywall, bugs, missing features |
| job board | 35.9 | pass | 144k | 49% | missing features, paywall |
| invoice | 34.0 | pass | 466k | 64% | missing features, bugs |
| donation | 31.5 | pass | 170k | 59% | paywall, missing features |
| restaurant menu | 29.4 | fail (demand) | 17k | 29% | paywall, missing features |

None of the niches crosses 60. These are mature categories with
well-maintained leaders (neglect is 0 everywhere). **The more interesting
output is the specific gaps in the review text,** below.

## Concrete gaps found in the reviews

Each gap is backed by several independent reviews.

### 1. A simple avatar plugin (strongest signal)
`wp-user-avatar` has **100k installs and a 3.1★ rating** (47% of its ratings are 1–3★).
Users installed a simple "user avatar" plugin, and an update turned it into
ProfilePress, a full membership suite. Recurring review lines: "used to be a simple
plugin", "bait and switch", "bloatware", "I just needed a user avatar".
→ **Gap:** a lightweight, single-purpose local-avatar plugin, plus an importer for WP User Avatar data.
→ *Validate:* check existing alternatives (for example Simple Local Avatars, Basic User Avatars) and their reviews.

### 2. Booking for multi-staff, gap-free scheduling
Across Amelia, Bookly and Events Manager:
- "Doesn't support multiple employees per appointment" (cleaners, crews)
- "Not smart enough to fill or prevent gaps" when services have different durations
- "Can't pick a day first and see which services are free"
- Google Calendar sync that loses or double-books appointments
→ **Gap:** a booking plugin built around smart slot packing and multi-resource bookings, or an add-on for an existing one.

### 3. Event ticketing that handles payments correctly
Events Manager reviews: "Managing events: yes, selling tickets: NO". Cancelled
PayPal payments still block seats; there is no simple refund or cancel flow.
→ **Gap:** a reliable ticket and payment layer for events.

### 4. EU-compliant invoices in the free tier
PDF invoice plugin reviews: no VAT per line (required in France), no separate
invoice date (required in Germany), missing translations (Dutch, German, Czech,
Bengali), broken Unicode fonts, no page numbers or repeating headers. Delivery
Notes v7 broke everyone's custom templates.
→ **Gap:** a WooCommerce invoice plugin that is legally compliant per EU country out of the box. You could sell country packs.

### 5. Donations without a platform fee
GiveWP charges a hidden **2% fee** on Stripe donations in the free version, and its
annual price went from $79 to $350. Small charities say they can't afford it.
→ **Gap:** a donation plugin with honest pricing (no transaction cut, one-time licence), including UK Gift Aid done properly.

### 6. Restaurant ordering with delivery
Food and Drink Menu, including its premium version: "no address input for
delivery, no delivery charges, no delivery or collection slots". Orderable is
called a "paid beta" at $249.
→ **Gap:** affordable delivery and collection ordering for small restaurants. Demand on wordpress.org is low (17k), so validate elsewhere first.

### Cross-niche patterns
- **Undismissable review nags** are a 1★ trigger in at least 5 plugins (Members, Business Profile, Food & Drink Menu, WebToffee invoices, Germanized). "No nags" is a cheap differentiator.
- **Support quality after purchase** is the most common reason paying customers give 1★.
- **Updates that break sites** (Events Manager 7.3, Delivery Notes 7.0, Profile Builder removing admin approval) push users to look for alternatives.

## Limitations

- The theme rules are keyword-based; about 20% of reviews land in "other", including non-English reviews. A Claude classification pass would fix both.
- Only the 5 biggest plugins per niche get their reviews read. Smaller plugins can hide gaps.
- Reviews skew negative by nature. The support forums hold more feature requests and are not scanned yet.
- The scores are relative. Calibrate the thresholds after scanning 30–50 niches.

## Suggested next steps

1. Scan a broad list of 30–50 niches (`--deep 3 --reviews 9`) to find outliers.
2. Add a Claude API pass that turns each niche's reviews into ranked "users want X" statements.
3. Add support-forum scraping (`/support/plugin/{slug}/` with unresolved threads) for feature requests.
4. Validate gap #1 (avatar) and gap #4 (EU invoices) manually using step 5 of `CRITERIA.md`.
