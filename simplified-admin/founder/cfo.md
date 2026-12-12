# CFO: Simplified Admin for WooCommerce

**Status: agreed on 11 Dec 2026** (founder-only setup: development with Claude, automated email support, own time, no marketing cash).

*11 Dec 2026, revised. Offer agreed (Client-Proof Agency Kit). The one-click import is assumed built and working. **Setup as stated by the founder:** all development is done with Claude (vibe coding), support is automated by email, and the only investment is the founder's own time, with no other people or money. So this model counts **cash costs only**. The founder's hours sit outside it, as the price of the bet. Most inputs are estimates; see `cfo-sources.md`. Prices are before VAT; Freemius, as merchant of record, adds and remits it. This is not financial, tax or legal advice. An accountant should check the structure and tax before money moves.*

**How to read the tables:** one unit is one paying licence for one month. The tool counts in days, so it was run with one "day" per month: every "a month" volume below is a count of **paying licences**. €8.72 is the blended year-1 price per licence per month (€104.60 a year), with the founding 40% off on every agency plan. The mix is Store 35%, Studio 35%, Agency 22%, Unlimited 8%.

## The CFO's note

**The margin.** Each paying licence leaves **€6.98 a month (80%)** after Freemius, refunds, the compatibility promise, staging leakage and AI support replies. Fixed cash costs are only **€205 a month**: the Claude subscription, helpdesk and AI tooling, test sites and the sync server, and accounting. **Break-even is 30 paying licences** at founding prices, or 18 at list prices.

**Year 1 (estimated ramp to 80 licences):**
- Revenue: about **€3,600**.
- Operating profit: **+€437**, profitable from month 7.
- After the €650 startup spend: **-€213**. Payback slips just past month 12; at list prices it comes in month 10.
- **Cash needed: about €1,250**, the deepest point, in month 6.

The money risk is close to zero. **The real investment is your time.** The thing to track is profit per hour you put in, not cash.

**At the v2 target (235 paying licences at list prices, year 2–3):** about €10.76 contribution per licence × 235 − €205 ≈ **€2,300 a month, or ≈ €28k a year**, at an 80% margin. If you spend 20 hours a month on it (an estimate; track it), that is **≈ €115 per hour**. A yearly figure like that only holds if the ramp holds.

**The line to watch: the ramp, not costs.**
- Halve sales: year 1 goes to **-€1,000** and cash needed to €1,770. Still small.
- Price -10%: year 1 is +€75.
- Unit costs +15%: year 1 is +€328.
- With fixed costs this low, nearly every risk is "too few paying licences". That makes `/founder-marketing` the most important next step.

**What vibe coding and automated support change, and what they don't:**
- **Cash:** about €2,700 a month of dev and support time leaves the model. That is the difference between -€29,800 and +€437 in year 1.
- **The compatibility promise** (a fix within 5 working days or a free month) now depends on you plus Claude turning fixes round quickly every WooCommerce release. Keep an automated test suite (Playwright on a WooCommerce test site, run against WooCommerce betas). That suite is what makes the promise cheap. Without it, one missed week costs about a month of revenue.
- **Board risk "one broken save loses trust":** the plugin edits product data. Generated code needs tests for save, undo and switch-off before 1.0. That is founder time, not cash.
- **Automated support:** fine for how-to questions. Anything about lost data, billing or refunds should go to you within a working day; that is what the pitch promises.
- **Claude subscription:** if you already pay for it for agency work, the real extra cost here is about €0, and break-even drops to about 15 licences.

**Three ways to improve the margin (what-ifs run):**
1. **End the founding 40% after two years.** Price per licence €8.72 → €13.38. Break-even 30 → **18**, year 1 +€437 → **+€2,371**, payback in month 10.
2. **Push agency plans over Store plans.** Every 10 points of mix moved from Store to Agency adds about €1.25 a licence-month at list prices, so the target needs fewer licences. Not run separately.
3. **Sell lifetime licences in the Black Friday week.** Not modelled. Each one brings about 2.5 years of revenue up front, which cuts the €1,250 cash need to zero, but it lowers renewals later. Keep it to one week a year, as planned.

**Board money conditions** (`board.md`):
- [x] *Guarantee affordable.* Refund plus compatibility promise ≈ €0.68 a licence-month.
- [~] *Install-to-paid share and the cost of the first 100 agencies.* The model assumes about 2% of installs pay; this is unverified. With €0 marketing cash, the first 100 agencies cost **founder hours**, not money: WordPress.org listing, content, agency outreach.
- [ ] *Date on the founding offer.* Proposed: closes at 100 agencies or 30 June 2027, discount lasts two years.
- [ ] *Prepaid annual plans during the beta.* Not needed for cash anymore. Still useful as proof of demand.

**Verdict.** Financially this is a low-risk bet: about €1,250 of cash at worst, profitable on operations in year 1 if the ramp holds, and ≈ €28k a year at the v2 target. What can still go wrong is not money. It is whether enough agencies pay (marketing) and whether quality holds with AI-built code (tests). Both cost your time.

---


Every number below comes from the input file. Nothing is looked up or guessed.

## One paying licence-month

| line | per paying licence-month |
| --- | ---: |
| Price | €8.72 |
| Freemius share + gateway fees (est. 10%; Freemius cites 7% for WP + gateway, newer 3.8% + 50c) | -€0.87 |
| Refunds under 30-day money-back (est. 5%) | -€0.44 |
| Compatibility promise free months (est. 1 miss every 3 years = 2.8%) | -€0.24 |
| Free staging-use leakage (est. 1%) | -€0.09 |
| AI support replies (API usage, est. €0.10 per licence-month) | -€0.10 |
| **Contribution** (what each paying licence-month leaves to pay the fixed costs) | **€6.98** (80%) |

## The margin that matters

Fixed costs: €205 a month (Claude subscription for development (est., Max plan) €100, Automated email support: helpdesk + AI tooling (est.) €40, Test sites, CI, sync server, domain, email (est.) €40, Accounting share (est.) €25).

- **Break-even: 30 paying licences.** Below that you lose money every month.
- **Profit margin at your plan** (235 paying licences, the v2 revenue shape): **70%** of every sale, after every cost.

## Year 1, month by month

| month | paying licences that month | revenue | profit | cumulative (after €650 startup) |
| ---: | ---: | ---: | ---: | ---: |
| 1 | 3 | €26 | -€184 | -€834 |
| 2 | 7 | €61 | -€156 | -€990 |
| 3 | 12 | €105 | -€121 | -€1,111 |
| 4 | 17 | €148 | -€86 | -€1,198 |
| 5 | 23 | €201 | -€44 | -€1,242 |
| 6 | 29 | €253 | -€3 | -€1,245 |
| 7 | 35 | €305 | €39 | -€1,206 |
| 8 | 41 | €358 | €81 | -€1,124 |
| 9 | 47 | €410 | €123 | -€1,001 |
| 10 | 53 | €462 | €165 | -€836 |
| 11 | 68 | €593 | €270 | -€567 |
| 12 | 80 | €698 | €353 | -€213 |

- **Year 1 operating profit: €437** on €3,619 of revenue.
- After the €650 startup spend: -€213.
- Startup money earned back: not within year 1.
- Cash you need before it pays for itself: **€1,245**.

## What if

| scenario | margin at plan | break-even a month | year 1 profit |
| --- | ---: | ---: | ---: |
| Base plan | 70% | 30 | €437 |
| Price -10% | 67% | 34 | €75 |
| Volume -20% | 68% | 30 | -€143 |
| Unit costs +15% | 67% | 31 | €328 |

## Red flags

- The startup spend is not earned back within year 1.
