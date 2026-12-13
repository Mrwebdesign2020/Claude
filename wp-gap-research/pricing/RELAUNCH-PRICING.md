# Relaunch: business models and pricing (13 December 2026)

Question: does dynamic pricing (price per migration, based on store size) work
for Relaunch? Or credits, or yearly subscriptions? Below: what the market does,
five models run through the same assumptions, and a recommendation.

**Everything in the model is an assumption to test in the January pilot.** The
script is `relaunch_pricing_model.py`; change the constants and rerun it.

## 1. What the market already accepts

| Tool | Model | Price |
|---|---|---|
| **Cart2Cart** | Per migration, priced by entity count (products + customers + orders) | Starts around $69 (third-party listings). Assisted: $99 plus entities; about $999 for 60,000 entities with 25 engineer-hours ([FAQ](https://www.shopping-cart-migration.com/faq/2-how-much-does-the-service-cost), [packages](https://www.shopping-cart-migration.com/migration-package)) |
| **LitExtension** | Per migration, entity-based **pricing calculator**, free demo of 100 entities | From about $79, according to a third-party review ([plugin page](https://wordpress.org/plugins/litextension-data-migration-to-woocommerce/), [pricing](https://litextension.com/pricing)) |
| **WP All Import** | Licence (lifetime moving to annual); add-ons sold separately | See [pricing](https://www.wpallimport.com/pricing/). Reviews complain about "nickel and diming" for add-on packs |
| **WP Migrate** | **Per developer**, not per site ("like PhpStorm") | Current prices not confirmed ([archived pricing](https://webcf.waybackmachine.org/web/20210226091108/https://deliciousbrains.com/wp-migrate-db-pro/pricing)) |

**Conclusion: dynamic, size-based pricing is the norm for store migration.**
Agencies already know it from Cart2Cart and LitExtension. Relaunch has one
advantage over both: **the free scan counts every product, variation, order and
customer exactly**, so the price is a fact rather than an estimate.

## 2. The value anchor

- Doing a WooCommerce relaunch migration by hand (CSV tools, fixing, checking) takes an agency **about 2–5 days**. At €75–100 an hour, that's **€1,200–4,000** of time (an assumption: measure it in the pilot).
- Relaunch's goal is half a day.
- Pricing at €79–399 per migration captures 5–15% of that value. **There is room to go higher, especially for large stores.**
- **Agencies pass migration cost on to their client.** "Store migration: €179" fits on a relaunch quote as its own line. A subscription, by contrast, is overhead the agency carries itself. That argues for per-migration pricing being at least *available*.

## 3. Five models, the same assumptions

Assumptions: 100 paying accounts, 45% freelancers (1.5 migrations a year), 40%
small agencies (4 a year), 15% mid-sized agencies (12 a year), with a mix of
small, medium and large stores. Each buyer picks the cheapest option.

| Model | How it works | Year 1 | Years 1+2 | Recurring |
|---|---|---|---|---|
| **A. Pay per migration (dynamic)** | The scan sets the price: S €79 (<5k entities), M €179 (5k–50k), L €399 (50k–250k) | €61.5k | €100k | No |
| **B. Credit packs** | S=1, M=2, L=4 credits. Packs of 5/15/40 credits at €70/60/50 per credit, valid 24 months | €67.6k | €109k | No (upfront cash) |
| **C. Annual, unlimited** | Solo €299 (up to M), Studio €699, Agency €1,499 (incl. L) | €47.9k | €81k | Yes |
| **D. Hybrid** | Yearly plan with credits that refill (Solo €249/4, Studio €699/14, Agency €1,490/40), top-ups €55; one-offs pay A | €41.0k | €68k | Yes |
| **E. Unlimited per developer seat** | €399 per developer per year | €51.9k | €88k | Yes |

Per account per year:

| Segment | Migrations | A | B | C | D | E |
|---|---|---|---|---|---|---|
| Freelancer | 1.5 | €180 | €349 | €299 | €180 (pays per migration) | €399 |
| Small agency | 4 | €584 | €698 | €299 | €392 | €399 |
| Mid-sized agency | 12 | **€2,004** | €1,597 | €1,499 | €1,150 | €1,197 (3 seats) |

### What the numbers say

1. **Usage-based models (A, B) earn the most,** because revenue scales with the work. Mid-sized agencies, the customers who use it most, pay €1,600–2,000 instead of €1,150–1,500.
2. **Unlimited models (C, E) leave money with the heaviest users.** A mid-sized agency doing 12 relaunches pays as little as €1,197, and large stores, the most support-heavy, are included free. Avoid unlimited.
3. **Subscriptions only win on retention,** and they need a year 2 to show it. This model assumes 70% of subscriptions renew and 65% of pay-as-you-go buyers return when they have a migration. If pay-as-you-go buyers return less, or forget the tool, C and D catch up. **The pilot must measure how often agencies come back.**
4. **The hybrid scored lowest because my plan prices give too big a discount.** That's the real design question: not "which model" but "how big is the subscription discount". 15–25% below pay-per-migration is the normal range; this test used about 35–50%.

## 4. Recommendation: three layers

**1. Free on wordpress.org.** Scan report (a "store audit") and a trial run, plus real migration of up to 100 products (like LitExtension's free demo). This is the lead magnet and the price calculator in one.

**2. Pay per migration (dynamic), for freelancers and one-off projects.**
- After the scan, the plugin shows the exact price: "This store has 2,340 products, 18,200 orders and 9,100 customers = size M, €179".
- **Fix the price at the moment of the trial run,** so new orders during go-live sync never raise the price.
- Reruns, delta sync and undo are **free for 60 days** after purchase. Otherwise dynamic pricing punishes exactly the safety features we're selling.
- Use tiers, not a per-entity formula. Agencies need a number they can put in a quote.
- Consider an **XL tier (€699+) or "price on request"** for stores over 250k entities. Cart2Cart charges about $999 for 60k entities with assistance.

**3. Credits for agencies (prepaid, discounted), plus the agency kit for recurring revenue.**
- Credit packs of 5, 15 or 40 at €70, €60 or €50 per credit, valid 24 months. They suit uneven relaunch work: no penalty for quiet years, and cash comes in upfront.
- **Recurring revenue comes through the bundle:** the Simplified Admin agency tiers include a number of Relaunch credits per year (for example Studio 6, Agency 20), with credit top-ups at the bundle rate. Simplified Admin is used daily, so it carries the renewal; Relaunch credits make the bundle worth renewing. Relaunch's spec already proposes this.
- **Don't offer "unlimited migrations"**, not even at the top tier. Use a high credit count plus fair use.

## 5. Can it be built? Yes

- **Freemius** (already used for Simplified Admin) supports subscriptions *and* one-time credit top-ups, with refunds limited to unused credits ([docs](https://freemius.com/help/documentation/saas/usage-based-billing-credits/), [refund policy](https://freemius.com/changelog/refund-policies-for-usage-based-pricing-now-support-unused-credits/)). The credit balance itself is your own code: Freemius gives a pricing ID per purchase, and you add the credits.
- **Charge the credit at "Migrate", never at scan or trial run.** Show the price in the scan report.
- **Count credits on your own server**, not only in the plugin, because GPL code can be edited. Relaunch 1.0 already plans an optional server for AI mapping; the same server can keep the credit balance and issue the signed check-report PDF. Server features (AI mapping, signed report, support) are the real reason to pay; the credit check only needs to stop casual misuse.

## 6. What the January pilot must measure

1. **Migrations per agency per year,** split by store size. This decides the credit-pack sizes.
2. **Hours saved per migration** compared with how they did it before. This decides the price headroom.
3. **Would they rather pay per migration or prepay?** Ask after the first migration, with real prices.
4. **Do they pass the cost on to the client?** If most do, push per-migration pricing harder.
5. **Return rate:** of the pilot agencies, how many start a second migration within 6 months?
