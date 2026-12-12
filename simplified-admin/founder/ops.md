# Operations: how one founder, Claude and some automation run it

**Status: agreed on 12 Dec 2026.**

*12 Dec 2026. Setup as agreed in `cfo.md`:*
- *Development with Claude (vibe coding).*
- *Support automated by email.*
- *Only the founder's time; no staff and no marketing cash.*

*There is no shop floor here. The "7am Monday" for this business is **WooCommerce shipping a release**, or **a client store breaking**. Prices were checked on 12 Dec 2026 where linked; everything else is marked as an estimate. None of the real prices found differs enough from `numbers.json` to change it, so the CFO numbers stand.*

## 1. The daily cycle

★ = the customer sees this step.

| # | Step | When | Who / what | Time |
|---|---|---|---|---|
| 1 | Overnight automated tests: WooCommerce stable + beta + WordPress stable, on a test site, through Playwright: save, variations, bulk edit, switch back, import | Every night | GitHub Actions | 0 |
| 2 | Read the test report; anything red becomes today's first task | Morning, 5 min | Founder | 5 min |
| 3 | Support inbox: the AI assistant has already answered how-to questions ★. The founder reads only the queue marked *data, billing, refund, bug or angry* ★ | Morning, 15 min | Assistant + founder | 15 min |
| 4 | WordPress.org support forum: answer new threads within a working day ★ (the forum is public and drives reviews and trust) | Morning | Founder (assistant drafts) | 10 min |
| 5 | Freemius dashboard: new sales, refunds, failed renewals | Morning | Founder | 2 min |
| 6 | Development block: fixes first, then the roadmap, with Claude. A human review of anything that saves product data (the board's condition) | 1–2 h, most days | Founder + Claude | 1–2 h |
| 7 | Marketing block from `marketing.md`: outreach, demos, a post ★ | 30–60 min | Founder | 30–60 min |
| 8 | Release when ready: changelog ★, WordPress.org SVN (free) and Freemius deploy (paid) ★, compatibility log entry ★ | Weekly or every two weeks | Founder | 30 min |

**Normal week after launch:** about 10–12 hours, in line with the CFO estimate of about 20 hours a month for the product plus the 10 hours a week of marketing in the first month. **Launch month:** 20–25 hours a week.

## 2. Suppliers

There are no physical inputs. The "suppliers" are the services the CFO's costs rest on.

| Input (from `numbers.json`) | Options | Published price | Terms | Pick |
|---|---|---|---|---|
| **Sales, licences, VAT** (10% est.) | [Freemius](https://freemius.com/help/documentation/getting-started/our-pricing/) as merchant of record. Alternatives: [Lemon Squeezy](https://www.lemonsqueezy.com/pricing), Easy Digital Downloads + Software Licensing on your own site (you then handle VAT yourself) | Freemius pages cite 7% for WordPress products plus gateway fees, and newer pages 3.8% + 50¢ ([2026 update](https://freemius.com/blog/new-freemius-pricing-2026/)); payment fees on top | No monthly fee; payouts monthly; refunds return Freemius' share but not the gateway fee | **Freemius:** built for WordPress plugins (licensing, updates, lifetime, coupons), and it handles EU VAT |
| **Development** (€100/month est.) | [Claude Max](https://support.claude.com/en/articles/11049744-how-much-does-the-max-plan-cost): $100 (5×) or $200 (20×) a month; Claude Pro is cheaper with lower limits | $100/month ≈ €92 | Monthly, no annual discount | Max 5×. **Matches the estimate.** If you already pay for it for agency work, the extra cost is about €0 |
| **Automated email support** (€40/month + €0.10 per licence est.) | (a) a helpdesk with an AI assistant: [Help Scout](https://www.helpscout.com/pricing/), [Freshdesk](https://www.freshworks.com/freshdesk/pricing/) (has a free tier), [Crisp](https://crisp.chat/en/pricing/); (b) a small inbox agent you build with Claude on the Claude API, reading a docs folder | Check each pricing page; not verified here | Monthly | Start with (b) or a free tier. Escalation rules matter more than the tool (see SOP 3) |
| **Test sites and CI** (part of the €40 est.) | [wp-env](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/) (free, local and in CI); GitHub Actions (free minutes on public repos; a quota on private ones); [InstaWP](https://instawp.com/pricing) for demo and staging sites to share in agency demos | InstaWP: free tier, paid usage-based plans (verify) | Monthly | wp-env + GitHub Actions for the nightly tests; InstaWP for demos |
| **Settings-sync server** (Agency+) | [Hetzner Cloud](https://www.hetzner.com/cloud/cost-optimized) small VPS; or run sync through Freemius licence data + WordPress REST between sites (no server) | ≈ €4–6/month (sources disagree, check the page) | Hourly billing | Design sync without a server if possible; otherwise Hetzner. **Within the estimate** |
| **Bookkeeping** (€25/month est.) | [Moneybird](https://www.moneybird.com/pricing/) (≈ €3–41/month), or the agency's existing package | From ≈ €15/month for most small firms | Monthly / yearly | Run it in the agency's existing administration if the product sits inside the agency |
| **Domain** | Any registrar (simplified-admin.com and simplifiedadmin.nl looked free; see `brand.md`) | ≈ €10–15/year | Yearly | Register before you announce anything |

**Open questions (need a quote or a check):**
- Freemius' live rate and payout terms.
- Helpdesk AI pricing.
- Whether GitHub's free CI minutes cover a nightly matrix for a private repo.

## 3. People

There is one person: you, plus Claude for code and the support assistant for how-to replies.

**Weekly rota, launch month (≈ 22 h):**

| | Mon | Tue | Wed | Thu | Fri |
|---|---|---|---|---|---|
| Morning (30 min) | tests, inbox, forum, Freemius | same | same | same | same |
| Block 1 (1.5 h) | fixes / dev | demos | fixes / dev | demos | release + compatibility log |
| Block 2 (1–1.5 h) | outreach | posts / communities | outreach | posts | weekly review (3 numbers) |

**Normal week, from month 3 (≈ 10–12 h):** morning routine every day (2.5 h/week), development 4–5 h, marketing 3–4 h, release and review 1 h.

**Wages:** none paid. If you count your own time, the CFO used €60/hour internally in the first version; that's for your own decision, not a cash cost. Payroll only matters if you hire, and then talk to your accountant first.

**Cover when you're away** (no one else can):
- The nightly tests keep running.
- The assistant keeps answering how-to questions, with an auto-reply on the escalation queue: "back on [date]; data or billing issues: [what to do now, e.g. switch back]".
- **Don't take a holiday in the week of a major WooCommerce release.** The compatibility promise is 5 working days.

## 4. Routines (one page each)

### SOP 1: Morning (15–30 min)
1. Open the nightly test report. Green? Go to 3.
2. Red: check whether it's a WooCommerce beta or stable. Stable red = **SOP 2 now**. Beta red = add it to this week's dev block.
3. Open the escalation queue in support (data, billing, refund, bug, angry). Answer the oldest first.
4. WordPress.org forum: reply to every new thread (the assistant drafts, you send).
5. Freemius: note sales, refunds and failed renewals in the weekly sheet.
6. Done. Don't read the how-to queue unless a reply got a thumbs-down.

### SOP 2: A WooCommerce release (the compatibility promise)
1. Release day, or a red test on stable: start a 5-working-day clock and note the date in the compatibility log.
2. Reproduce on the test site. Write the failing test first, with Claude.
3. Fix with Claude. **Read every change to code that saves product data yourself**, and run the full test suite.
4. Ship to WordPress.org (free) and Freemius (paid) at the same version.
5. Compatibility log ★: "WooCommerce X.Y: [no changes needed / fixed in vA.B on date]."
6. Missed day 5 for a paid feature? Give every affected paid licence a free month in Freemius (coupon or extension) **without them having to ask**, and say so in the log.
7. **Before** a major release, run the beta in the nightly tests from the day it is announced, so day 1 rarely starts from zero.

### SOP 3: A complaint or a problem (the support promise)
1. **The assistant answers alone only** how-to questions found in the docs. It always says it is an assistant and offers "reply 'person' to reach the founder".
2. **It escalates to you immediately**: anything about lost or wrong data, a broken store, billing, a refund, a security issue, or an angry tone.
3. **You reply within one working day** using the template in `brand.md` §6:
   - Data is untouched; here is the switch back.
   - We're on it.
   - Here's what the compatibility promise gives you.
4. Bug confirmed: add a failing test, fix, follow SOP 2 steps 3–5.
5. **Refund asked within 30 days: refund in Freemius the same day, no questions, and no "are you sure".** Ask one optional question: "what would have made it work?" Log the answer; that's research.
6. **Public bad review on WordPress.org:** reply once, calmly, with the fix or the switch back. Never argue, never ask for it to be removed.

### SOP 4: Security report (EU Cyber Resilience Act)
1. Have a public way to report: a `SECURITY.md` and a security@ address, or a vulnerability programme such as Patchstack's ([CRA reporting for maintainers](https://patchstack.com/articles/launching-managed-cra-article-14-reporting-for-open-source-maintainers/)).
2. Report received: confirm it within 24 hours, reproduce it, rate it.
3. **Actively exploited?** Since 11 September 2026, manufacturers must report actively exploited vulnerabilities through the EU's single reporting platform: an early warning **within 24 hours** ([European Commission](https://digital-strategy.ec.europa.eu/en/policies/cra-reporting)). Do this before anything else.
4. Fix, release (SOP 2 step 4), and tell users in the changelog and by email to paid licences.
5. Write down what happened and when, for the record the CRA expects.

### SOP 5: Weekly release and review (Friday, 1 h)
1. Merge the week's fixes. Full test run. Bump the version, write the changelog in plain words.
2. Deploy: WordPress.org SVN + Freemius.
3. Post the compatibility log entry ★ and one line on LinkedIn.
4. Fill in the three numbers from `marketing.md` (installs, new paid licences, demo → paid) plus refunds. Below a "change something" level? Decide one change for next week.
5. Back up: the repository is on GitHub; export Freemius sales monthly into the bookkeeping.

## 5. Tools: the smallest stack

| Job | Tool | Price | Why |
|---|---|---|---|
| Code + review | Claude (Max 5×) + GitHub | ≈ €92/month + free/low | How you build |
| Tests | wp-env + Playwright + GitHub Actions | Free / CI minutes | What makes the compatibility promise cheap to keep |
| Free distribution | WordPress.org plugin directory | Free | Reach and reviews |
| Payments, licences, paid updates, VAT | Freemius | Revenue share (§2) | One tool instead of five |
| Support | Inbox agent or helpdesk with AI (§2) | ≈ €0–40/month | Automates how-to questions |
| Demo sites | InstaWP | Free tier → usage | Agency demos on a staging copy |
| Website | A simple page on WordPress (your own hosting) | Existing | Plans, compatibility log, docs |
| Bookkeeping | The agency's existing tool or Moneybird | ≈ €15/month or existing | Freemius payouts in, costs out |
| Weekly numbers | One spreadsheet | Free | Three numbers, a level to act on |

## 6. Licences, rules and insurance (Netherlands / EU)

Rules differ by place and change over time. Confirm each item with the authority or a professional. This is not legal or tax advice.

| Item | What to check | Where |
|---|---|---|
| Business registration | Run the plugin inside your existing agency, or set up a separate entity. Your accountant decides; it affects liability and a later sale | [KVK](https://www.kvk.nl/) |
| VAT | Freemius as merchant of record sells to the customer and charges their VAT. You invoice Freemius, a foreign company. Ask your accountant how to treat these payouts (likely reverse-charged or outside Dutch VAT) | [Belastingdienst](https://www.belastingdienst.nl/), accountant |
| Privacy (GDPR) | A privacy policy; data processing agreements with Freemius and the helpdesk/AI provider; usage data **opt-in only** (also a WordPress.org rule); support emails kept no longer than needed | [Autoriteit Persoonsgegevens](https://www.autoriteitpersoonsgegevens.nl/) |
| WordPress.org rules | No locked features or licence checks in the free plugin, no "phoning home" without consent, GPL-compatible licence, no trademark at the start of the name | [Plugin guidelines](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/) |
| **EU Cyber Resilience Act** | Reporting of actively exploited vulnerabilities applies from 11 Sep 2026; most other obligations from 11 Dec 2027 (security by design, updates, documentation, CE marking). A plugin sold commercially is probably in scope; the GPL licence doesn't exempt it. **Plan the 2027 obligations into the roadmap** | [European Commission: CRA](https://digital-strategy.ec.europa.eu/en/policies/cra-reporting), [NCSC Ireland explainer](https://ncsc.gov.ie/cra/) |
| EU product liability for software | The new EU Product Liability Directive explicitly covers software. Check with a lawyer whether your terms and insurance cover it | Lawyer / insurer |
| Terms of sale | Licence terms, the refund, compatibility and sunset promises written down exactly as marketed. Freemius has its own customer terms; yours sit on top | Lawyer (one-off check) |
| Trademarks | Your name check (`brand.md` §3); Woo's trademark guidelines for "for WooCommerce" | BOIP / EUIPO, woocommerce.com |
| Insurance | Does the agency's professional liability (*beroepsaansprakelijkheid*) and cyber policy cover a software product sold to third parties worldwide? Often not by default. Ask your broker | Insurer |

## 7. Risk register

| # | Risk | Likely | Impact | Plan |
|---|---|---|---|---|
| 1 | **A WooCommerce release breaks a paid feature and the 5-day fix is missed** | Medium | High: a month of revenue, trust | Nightly tests on WooCommerce beta (SOP 2 step 7); no holidays in major release weeks; free month given without being asked |
| 2 | **A save bug in AI-written code corrupts product data** | Low–medium | Very high: the brand promise is "your data never moves" | Tests for save/undo/switch-off before 1.0; read every data-saving change yourself; the board's code reviewer for 1.0; one-click switch back always works |
| 3 | **The founder is ill, busy with agency work, or burns out** | Medium | High: support and the promise stall | Automation keeps the basics going; keep weekly hours capped (≈ 12); the sunset promise covers the worst case |
| 4 | **Too few paying licences** (the CFO's main risk) | Medium–high | Medium: cash risk is small, time is wasted | The three weekly numbers with "change something" levels (`marketing.md`); review at month 3 and month 6 |
| 5 | **WooCommerce ships its own simpler admin** (DataViews catalog work) | Medium | High | Build on top of WooCommerce's own components where possible; lean on the agency layer (white label, handover, sync), which core won't build |
| 6 | **The AI support assistant gives a wrong or harmful answer** | Medium | Medium | Strict escalation list; it only answers from the docs; it says it is an assistant; spot-check 10 answers a week |
| 7 | **WordPress.org review delays or rejects the plugin** | Medium | Medium: launch slips | Submit by 25 Jan; follow the guidelines checklist; shift the campaign dates as one block |
| 8 | **Security vulnerability reported or exploited** | Low–medium | High (CRA 24 h reporting, trust) | SOP 4; security address live before launch; consider a vulnerability programme |
| 9 | **Freemius changes terms or has an outage** | Low | Medium | Export sales monthly; licences keep working offline for a grace period (check Freemius settings) |
| 10 | **A competitor copies the agency features for free** (BrikPanel, others) | Medium | Medium | Speed plus trust: compatibility log, promises in writing, import from more plugins; settings sync builds switching costs |

## Changes to the numbers

None. The real prices found are within the estimates in `numbers.json`:
- Claude Max ≈ €92 a month against €100 estimated.
- A small server ≈ €4–6 a month, inside the €40 for test sites and tools.
- Bookkeeping from ≈ €15 a month against €25 estimated.

Two costs are **not yet** in the model and should be added once known:
- A one-off legal check of the terms (estimate €300–750).
- Any extra insurance premium if the agency policy doesn't cover the product.

Neither changes the picture: break-even stays around 30 paying licences.

Next: `/founder-launch` to turn the build plan, `marketing.md` and these routines into one dated launch plan.
