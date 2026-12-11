# CFO sources

| Input | Value | Source / reasoning |
|---|---|---|
| Plan prices (Store €59, Studio €129, Agency €249, Unlimited €499) | list | `offer-and-pricing-v2.md`, agreed |
| Founding 40% off on agency plans in year 1 | assumption | `offer.md` (first 100 agencies) |
| New-licence mix: 35/35/22/8 % | **estimate** | Panel segment mix and the six-month flip answers; store owners convert less but are numerous |
| Blended price €104.60/yr → €8.72/month | calculated | 0.35×59 + 0.6×(0.35×129 + 0.22×249 + 0.08×499) |
| List blend €160.50/yr → €13.38/month | calculated | same mix, no founding discount |
| Freemius + gateway 10% | **estimate (conservative)** | Freemius pages cite 7% for WordPress products plus gateway fees; newer pages cite 3.8% + 50c. Check the live page: [Our pricing](https://freemius.com/help/documentation/getting-started/our-pricing/), [2026 pricing update](https://freemius.com/blog/new-freemius-pricing-2026/), [payment processing fees](https://freemius.com/blog/payment-processing-fees/) |
| Refunds 5% | **estimate** | Typical for WP plugins with a 30-day refund; note that Stripe/PayPal fees are not refunded |
| Compatibility promise 2.8% | **estimate** | One missed 5-day fix every 3 years × one free month for all paid users |
| Staging leakage 1% | **estimate** | Some production use under staging licences |
| Ramp 3 → 80 paying licences | **estimate** | ≈2% of active installs (2,000 at month 6, ≈4,000 at month 12); below the 15% panel buy rate, which is an upper bound |
| Setup (revised 11 Dec) | founder only | Founder: development with Claude, automated email support, own time only, no other resources |
| Claude subscription €100/month (also €400 during a 4-month build) | **estimate** | Max-plan level; check the current price. If already paid for agency work, the real extra cost is ≈ €0 |
| Helpdesk + AI tooling €40/month, AI replies €0.10 per licence-month | **estimate** | Small helpdesk plan plus API usage; most tickets are how-to questions |
| Test sites, CI, sync server, domain €40/month | **estimate** | |
| Accounting share €25/month | **estimate** | Freemius as merchant of record handles VAT, so bookkeeping is light |
| Brand assets €100, legal texts €150 | **estimate** | Self-made; template terms checked once |
| Founder hours (20 h/month, for the € per hour figure only) | **estimate, not in the model** | Track real hours from the start |
