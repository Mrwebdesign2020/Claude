# CFO: Simplified Admin for WooCommerce

*11 Dec 2026. Offer agreed (Client-Proof Agency Kit, `offer.md`). The one-click import is assumed built and working, and its build cost is included. Every number here comes from `numbers.json` or a what-if run of the tool. Most inputs are **estimates** because there are no quotes or invoices yet; see `cfo-sources.md`. Prices are before VAT. Freemius, as merchant of record, adds and remits VAT on top. This is not financial, tax or legal advice. An accountant should check the structure, the internal hourly rate and the tax before money moves.*

**How to read the tables:** one unit is one paying licence for one month. Because the tool counts in days, it was run with one "day" per month, so every "a month" figure below is a count of **paying licences**. Price per unit = €8.72, which is the blended year-1 yearly price per licence (€104.60) divided by 12. That figure assumes this mix of new licences: Store 35%, Studio 35%, Agency 22%, Unlimited 8%, with the founding 40% off on every agency plan in year 1.

## The CFO's note

**The margin.** Each paying licence-month leaves **€7.08 (81%)** after Freemius, refunds, the compatibility promise and staging leakage. The unit economics are healthy. The problem is volume against fixed costs: €2,725 a month, mostly development and support time at an internal rate.
- **Break-even is 385 paying licences** at founding prices.
- **At list prices it is 233 paying licences**, about the v2 revenue shape of 235, which gives a 1% margin.

**Year 1 loses money; it is an investment year.**
- The estimated ramp reaches 80 paying licences by December 2027.
- Year-1 revenue is about **€3,600**; operating result **-€29,800**.
- With the €31,800 build, about **-€61,600** sits on the books before it pays back.
- Most of that is the agency's own time. In cash terms (founder time not paid out), year 1 is **-€2,800**, and the cash needed is about **€5,900**.

**The line to watch: paid licences against development hours.**
- Raising volume 50% barely changes year 1: -€28,300 instead of -€29,800, because licences start from almost nothing.
- Cutting development from 30 to 20 hours a month moves break-even from 385 to 301 licences, and year 1 to -€22,600.
- **Price per licence matters most once the base exists.** At list prices, break-even falls from 385 to 233. That is why the founding discount must end.

**How the ramp was set (estimate).**
- Free installs: 2,000 by month 6 (the panel scenario), about 4,000 by month 12.
- Paid licences at about 2% of active installs. That is low for a plugin where one agency licence covers 10–40 sites, and it is unverified.
- Re-test panel: 3 of 20 bought (15%). That is an upper bound from simulated buyers, so the ramp is set well below it.
- November and December include a Black Friday bump.
- Lifetime licences are not modelled separately. They bring cash forward (about 2.5× a year up front) but lower renewals from year 2.

**Three ways to improve the margin (what-ifs run):**
1. **End the founding 40% after two years, as `offer.md` recommends.** List-price mix is €13.38 a licence-month instead of €8.72. Break-even 385 → **233 licences**; margin at the 235 plan **-52% → +1%**.
2. **Hold development at 20 hours a month after 1.0.** Fixed costs €2,725 → €2,125. Break-even 385 → **301**; year 1 -€29,800 → **-€22,600**. With list prices too: break-even **182**, margin at plan **+20%**.
3. **Sell more agency plans, fewer Store plans.** Each Store licence is €59 a year and costs as much support as an agency one. Shifting the mix toward Studio and Agency raises the price per licence the same way as option 1. Not run separately; use `--price` with the new blend.

**Board money conditions** (`board.md`):
- [~] *Share of free installs that convert, and the cost of the first 100 agencies.* Partly answered. The model assumes about 2% of installs pay; that is an estimate, not a benchmark. Marketing plus launch spend in year 1 is about €4,600 for 80 licences, or about €58 per paying licence. Founder time for content and outreach is not counted.
- [x] *A real guarantee, and confirm it is affordable.* 30-day refund at an estimated 5% and the compatibility promise at an estimated 2.8% cost €0.68 a licence-month together. Affordable.
- [ ] *Date on the founding offer.* Still open. The numbers say cap it at two years from purchase, and close new founding sign-ups at 100 agencies or 30 June 2027, whichever comes first.
- [ ] *Prepaid annual plans during the beta.* Not modelled. Every prepaid founding plan lowers the cash needed.

**Verdict.** As a product, it is profitable per sale. As a business, it needs about 235 paying licences at list prices to cover 30 hours a month of the agency's time, and year 1 will not get there. Plan for a two- to three-year path to break-even, or fund it as agency R&D. At about €5,900 of cash it is a cheap bet if the founder's time is not counted.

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
| **Contribution** (what each paying licence-month leaves to pay the fixed costs) | **€7.08** (81%) |

## The margin that matters

Fixed costs: €2,725 a month (Development + WooCommerce compatibility + import upkeep (est. 30 h at €60 internal cost) €1,800, Support, free forum + paid email (est. 10 h at €45) €450, Marketing: content, small ad tests (est.) €300, Test sites, CI, sync server, domain, email (est.) €100, Accounting share (est.) €75).

- **Break-even: 385 paying licences.** Below that you lose money every month.
- **Profit margin at your plan** (235 paying licences, the v2 revenue shape): **-52%** of every sale, after every cost.

## Year 1, month by month

| month | paying licences that month | revenue | profit | cumulative (after €31,800 startup) |
| ---: | ---: | ---: | ---: | ---: |
| 1 | 3 | €26 | -€2,704 | -€34,504 |
| 2 | 7 | €61 | -€2,675 | -€37,179 |
| 3 | 12 | €105 | -€2,640 | -€39,819 |
| 4 | 17 | €148 | -€2,605 | -€42,424 |
| 5 | 23 | €201 | -€2,562 | -€44,986 |
| 6 | 29 | €253 | -€2,520 | -€47,506 |
| 7 | 35 | €305 | -€2,477 | -€49,983 |
| 8 | 41 | €358 | -€2,435 | -€52,418 |
| 9 | 47 | €410 | -€2,392 | -€54,810 |
| 10 | 53 | €462 | -€2,350 | -€57,160 |
| 11 | 68 | €593 | -€2,244 | -€59,403 |
| 12 | 80 | €698 | -€2,159 | -€61,562 |

- **Year 1 operating profit: -€29,762** on €3,619 of revenue.
- After the €31,800 startup spend: -€61,562.
- Startup money earned back: not within year 1.
- Cash you need before it pays for itself: **€61,562**.

## What if

| scenario | margin at plan | break-even a month | year 1 profit |
| --- | ---: | ---: | ---: |
| Base plan | -52% | 385 | -€29,762 |
| Price -10% | -69% | 439 | -€30,124 |
| Volume -20% | -85% | 385 | -€30,349 |
| Unit costs +15% | -55% | 399 | -€29,864 |

## Red flags

- Year 1 loses money on operations (-€29,762).
- The startup spend is not earned back within year 1.
