# Our own plugins vs the researched ideas (13 December 2026)

This compares **Simplified Admin for WooCommerce** (in beta, launching 4 January
2027) and **Relaunch** (Woo-to-Woo store migration, at 0.95) with the four ideas
validated from wordpress.org reviews. Both own plugins went through the same
lens: wordpress.org competitors, and 1–3★ reviews that show (or don't show) the pain.

Sources for our own plans: branch `nice-goldberg` (Simplified Admin founder pack:
board, CFO, buyer panels), `great-tesla` (Relaunch spec and build plan),
`exciting-lamport` (Simplified Admin code).

## Review evidence for our own two

### Simplified Admin: WooCommerce's own 1–3★ reviews (120 sampled, 2019–2026)
| Theme | Share |
|---|---|
| Complicated / hard to use / bloated | 18% |
| Admin or back end mentioned | 15% |
| Clients, beginners, non-technical users | 10% |
| Compared to Shopify, Wix or Squarespace | 7% |
| **Variations or attributes (our wedge)** | **5%** |

Complexity is a real theme, but reviews are a **weak** signal for the variations
wedge. That fits the product: store owners who struggle rarely review WooCommerce;
their agency absorbs it as support calls. **The proof has to come from beta
support tickets, not from wordpress.org.**

Adjacent plugins show big demand, but it's served free and well:
Admin Menu Editor 300k (4.6★), White Label CMS 200k (4.7★), Admin Site
Enhancements 200k (5.0★), variation swatches 300k (4.8★), bulk editors 10–30k
(4.7–4.9★). This matches the simulated buyer panel: **47% pass because the free
version is enough.**

### Relaunch: import/export plugin reviews (133 sampled across 6 plugins)
| Theme | Share |
|---|---|
| Failed or broken imports | 33% |
| Orders, customers, passwords | 29% |
| Paywall / add-on packs | 16% |
| Migrating to a new site | 8% |
| Lost or missing data | 6% |

The horror stories match Relaunch's goals exactly: "kept loading and created
**1,300+ blank orders**", "**4,500 accounts** had to be reset because billing
information was imported into the wrong fields", "after export and import in the
new site, **all passwords were wrong**". The tools people use today (WP All Import
100k, WebToffee product/order/customer import 50–80k) are generic CSV tools.
**None does Woo-to-Woo migration with field mapping, delta sync until go-live,
a verification report and redirects.** Cart2Cart and LitExtension do
cross-platform migrations, not restructuring.

## Side by side

Scores are judgment on a 1–5 scale, based on the evidence in these reports.

| | Simplified Admin | Relaunch | Accessibility (EAA, agencies) | Shipping labels | Wishlist | Forum |
|---|---|---|---|---|---|---|
| **Demand on wordpress.org** | 5 (around 1M installs in adjacent plugins) | 3 (import tools 50–100k; relaunches are occasional) | 4 (Ally alone has 500k) | 4 (570k on the official plugins) | 4 | 2 |
| **Pain visible in reviews** | 2–3 (complexity yes, variations rarely) | 4 (data loss and broken imports) | 5 (Ally 2.9★) | 5 (2.0★) | 3 | 3 |
| **Gap left by competitors** | 3 (no agency bundle; but each piece is free) | **5 (nobody does this)** | 3 (Equalize Digital is loved) | 2 (SaaS fills it) | 1 | 1 |
| **Willingness to pay** | 2 (panel: 1–15% buy) | 4 (one painful job: €79–399 against €1,200–4,000 of agency time; agencies can bill it to the client) | 4 (compliance budget) | 3 | 1 | 1 |
| **Recurring revenue** | 4 (yearly agency licences) | 3 (prepaid credits and agency licences, like WP All Import; renewals depend on repeat use) | 4 (yearly, per agency) | 4 | — | — |
| **Fit with our agency** | 5 | 5 | 5 | 2 | 2 | 2 |
| **Status** | Beta, launches 4 January | 0.95, pilot in January | Idea | Idea | Dropped | Dropped |
| **Biggest risk** | "Free is enough"; WooCommerce core catches up | Smaller market than generic import tools; one data error is fatal | Equalize Digital adds EAA features | Can't win on rates; money flows through the plugin | — | — |

## What this says

1. **Relaunch has the strongest gap; Simplified Admin has the biggest market.**
   Relaunch solves a pain that is visible and unserved. Its market is smaller
   than generic import tools', but each job is worth more. Simplified Admin addresses a huge audience, but every piece is
   already available free and well rated, and reviews barely mention its wedge.
2. **Neither is weaker than the researched ideas.** Both beat wishlist and forum
   outright. Shipping labels has stronger pain but worse competition and no agency
   fit. Only the EAA accessibility idea matches them, mainly because regulation
   gives it a deadline-driven reason to pay.
3. **All three serious candidates share one buyer: the agency with WooCommerce
   care plans.** That is the real asset. Simplified Admin (daily use, recurring),
   Relaunch (the big project moment, high value) and EAA accessibility (a
   compliance duty for every client site) could form **one agency kit with one
   licence**. Relaunch's spec already proposes including migrations in the Agency
   and Unlimited tiers. That gives Relaunch steady renewals and strengthens
   Simplified Admin's weakest point (Pro extras that don't feel worth a yearly bill).
4. **Use Relaunch's free scan report as a lead magnet.** "Free store audit" on
   wordpress.org reaches agencies at the moment they start a relaunch, the moment
   they also choose the admin they hand over.

## Recommendation

- Launch both as planned in January: the build cost is mostly spent and the beta will produce the missing proof.
- Run Relaunch as a guided pilot in January, then sell it both on its own (pay per migration and credit packs) and inside the agency tiers. See `pricing/RELAUNCH-PRICING.md`.
- For Simplified Admin, measure the board's thresholds in the beta (2× faster setup, fewer support tickets, zero data-loss saves). The review data can't prove this; only the beta can.
- Keep EAA accessibility as the third module candidate. Test it with the same 40 agencies in the January founding-seat outreach: one question costs nothing.

## Correction (13 December): Relaunch is not a one-off business

The first version of this comparison called Relaunch "small and one-off" and
scored its recurring revenue 2/5. That was too pessimistic. Agencies already pay
yearly or lifetime licences for tools they use occasionally (WP All Import; WP
Migrate is licensed per developer), because they want them ready for the next
project, with updates and support. Relaunch can do the same.

What still holds: its market is smaller than a generic import tool's, and renewals
depend on repeat use. Uses between relaunches help: the free scan as a sales audit
for prospects, staging-to-live sync for big redesigns, merging stores. Pricing
models are worked out in `pricing/RELAUNCH-PRICING.md`.
