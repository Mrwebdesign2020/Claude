# Launch plan: Simplified Admin for WooCommerce

**Status: agreed on 12 Dec 2026.**

*12 Dec 2026. Compiled from the agreed offer, CFO, marketing, brand and ops documents. **Target launch: Tuesday 16 February 2027.** The build starts Monday 14 December (about 7 weeks with Claude Code, as in the build plan), followed by a short beta. Owner of every task: **you (the founder)**, with Claude for code. "Reviewer" means the WooCommerce-experienced developer from the build plan who reviews data-saving code.*

## 1. Test before you spend

Little money is at risk; the money risk in `cfo.md` is about €1,250. **The real stake is about 8 weeks of your time.** So test willingness to pay *while* building, before the expensive part: the Pro features, the import and the launch campaign.

**The test: a founding-seat page with real prices, from Monday 4 January.**
- One page on the domain (positioning A from `marketing.md`): the five plans and prices, the promises, the founding offer.
- One button: **"Reserve a founding seat"**.
- Best version: **paid up front** through Freemius, with a full refund at any time until 30 days after 1.0 ships. First check whether Freemius can sell a plan before the plugin is released.
- If it can't: a reservation form where the agency picks a plan and confirms "charge me at launch at the founding price". That's weaker evidence, so the success line below doubles for it.
- Traffic comes from your network (20 agencies), then 20 more Dutch/Belgian agencies through LinkedIn and email, each offered a 20-minute look at the build.

**Success line, written before the test starts:**

| Result by Friday 29 January | Means | Action |
|---|---|---|
| **≥ 5 paid founding seats** (or ≥ 10 "charge me at launch" reservations) from ≥ 40 agencies contacted, at least 2 on Agency or Unlimited | Real demand at the planned price | Launch on 16 Feb as planned |
| 2–4 paid seats (5–9 reservations) | Interest, but weaker than the panel | Launch, but hold the campaign for the free plugin only until you've done 5 more demos and know why the others said no |
| 0–1 paid seats (0–4 reservations) | Real buyers fall well short of the panel | **Trust the buyers, not the panel.** Ship the free plugin to WordPress.org anyway (reach and reviews cost nothing), pause the paid launch and go back to `/founder-offer` or `/founder-pricing` with the no's |

**Compared with the panel:** the offer re-test had 3 of 20 simulated buyers paying (15%). 5 of 40 real agencies is 12.5%, a fair real-world bar for a figure that was an upper bound.

**Rules for the test:**
- A real launch date on the page ("planned: 16 February 2027").
- The full refund promise in plain words.
- No fake seat counter; the founding counter starts at the true number.
- Selling before a product exists is allowed in the EU if the delivery date and refund are clear, but have your terms checked first (`ops.md` §6). This is not legal advice.

## 2. The countdown (weekly, with the critical path)

**CP** = critical path: if it slips, the launch date slips.

| Week | Dates | Build (with Claude) | Money, legal, ops | Brand and marketing |
|---|---|---|---|---|
| **1** | 14–18 Dec | Repo, wp-env, Playwright and the **nightly test job** first (save, switch back) **CP**. Write the two experience scripts from the board conditions (store owner's first 5 minutes; agency install → brand → handover) | Register simplified-admin.com and simplifiedadmin.nl. Check whether Freemius allows pre-launch sales. Ask your accountant: inside the agency or separate; VAT on Freemius payouts | Claim handles (LinkedIn page, YouTube, X) |
| **2** | 21–24 Dec | **Variations editor**: templates, table, bulk edit, plus tests for every save path **CP** | Ask your insurance broker whether the agency policy covers a software product | — |
| **3** | 28 Dec–1 Jan | Holiday week, reduced. Menu and switch-back | — | Draft the founding-seat page |
| **4** | 4–8 Jan | Product editor, Products list. **Test page live on Mon 4 Jan** | Freemius account: the 5 plans, lifetime, founding coupon (40%, 2 years, max 100) | **Test starts:** 20 network emails (hook 4) |
| **5** | 11–15 Jan | Paid layer: white label, **client handover mode** + printable sheet **CP** | Terms of sale + privacy policy: one-off legal check. security@ address and SECURITY.md live | 20 more agencies (LinkedIn/email); short calls on staging builds |
| **6** | 18–22 Jan | **One-click import** (menu editor, white label, swatches) **CP**; settings sync. **Reviewer checks all data-saving code CP** | Helpdesk / inbox assistant set up with escalation rules (SOP 3) | WordPress.org readme (position B), screenshots, GIF |
| **7** | 25–29 Jan | **Submit the free plugin to WordPress.org on Mon 25 Jan CP**. Beta on 3–5 stores (from the test agencies); measure what was agreed in advance | Freemius deploy pipeline for the paid add-on tested end to end (buy → licence → activate → update) | **Fri 29 Jan: test verdict** (§1). Go / hold / back to the offer |
| **8** | 1–5 Feb | Beta fixes. Compatibility log page with the first entry | — | **L-14 starts Tue 2 Feb** (calendar in `marketing.md`): Pro site live Wed 3 Feb, clips recorded Thu 4 Feb |
| **9** | 8–12 Feb | Release candidate; full test suite green on WooCommerce stable + beta. **WordPress.org approval needed by Tue 9 Feb CP** | Freemius in live mode; refund tested once | Early-look demos. **Soft launch Fri 12 Feb:** founding seats open to the beta stores and test agencies through a private link |
| **10** | 15–16 Feb | Version 1.0 tagged Mon 15 Feb | — | L-1 waitlist email Mon 15 Feb. **Launch Tue 16 Feb** |

**What moves the date:**
- **The nightly tests and the save tests** (weeks 1–2). Without them, the compatibility promise and the "your data never moves" promise are bluffs.
- **The import** (week 6). Every real buyer in the re-test made it their condition.
- **The reviewer's check of data-saving code** (week 6). This is the board's condition.
- **WordPress.org submission on 25 Jan and approval by 9 Feb.** Review times vary. If approval is late, move weeks 8–10 as one block. Never launch paid plans before the free plugin is listed.

**The board's beta condition**, "a beta that proves, with numbers set in advance, that setup is at least twice as fast and support calls drop":
- **Setup time can be measured in week 7.** Time to set up a 6 × 5 variable product: default WooCommerce vs Simplified Admin. Pass = at least twice as fast.
- **Support calls can't be measured in a 2-week beta.** Measure them over the first 30 days on the beta stores and report at day 30.
- If setup isn't at least twice as fast in the beta, **hold the launch** and fix the editor first.

## 3. Launch day run sheet (Tuesday 16 February, CET)

| Time | What | Channel | Notes |
|---|---|---|---|
| 07:30 | Nightly tests green? Free plugin visible on WordPress.org? Freemius checkout works (test purchase + refund)? | — | Any red: hold the announcements, fix first (risk 1/7) |
| 08:30 | Morning routine (SOP 1) so the queue is empty before traffic | Support, forum | |
| 09:30 | Founding counter set to the **true** number (soft-launch seats already taken) | Pro site | Never round up |
| 10:00 | **Founding seats open.** Waitlist email | Email | Hooks 2 and 3 |
| 10:15 | LinkedIn launch post with the 60-second handover clip | LinkedIn | Position A |
| 10:30 | Personal note to the 40 test agencies: "it's live; your founding seat is waiting" | Email | Not a newsletter: short and personal |
| 11:00–12:00 | Answer every reply, comment and forum thread | All | The day's main job |
| 13:00 | Check: installs, sales, errors in the support queue, Freemius webhooks | Dashboards | |
| 14:00 | Book demos from the replies for L+6–L+10 | Calendar | |
| 16:00 | Second pass on replies; fix anything small and release a patch if needed (SOP 2 steps 3–4) | — | No big changes on launch day |
| 17:30 | Note the day's numbers in the weekly sheet; queue L+1 posts | Sheet | |

**If something breaks:**

| Problem | Do this |
|---|---|
| A save bug on a real store (risk 2) | Tell the store to switch back (one click); pull the release on WordPress.org if more than one store is affected; fix with a failing test first; post the cause openly |
| Freemius checkout fails (risk 9) | Pause the announcement; set a "seats open at 14:00" note; contact Freemius support |
| WordPress.org listing not live | Don't announce the paid plans; announce "this week" instead |
| Too many support emails | The assistant handles how-to questions; you take only the escalation queue; reply to the rest by tomorrow |

## 4. The first 30 days

**Track every Monday:**

| Number | Source | Healthy by day 30 | Change something if |
|---|---|---|---|
| Paying licences (total) | Freemius | **≥ 30, the CFO's cash break-even** (at founding prices) | < 15 by day 30: more agency demos, fewer posts; re-read the no's |
| New paying licences per week | Freemius | ≥ 3 by week 4 | < 1 for three weeks |
| New WordPress.org installs per week | WordPress.org stats | ≥ 80 by week 4 | < 40 for two weeks: rewrite the readme around the variations editor |
| Demo → paid (agencies) | Your sheet | ≥ 20% | < 10% after 10 demos |
| Refund rate | Freemius | < 10% | ≥ 10%: the pitch over-promises; read every refund answer |
| Escalated tickets answered within 1 working day | Helpdesk | 100% | Any miss |
| WooCommerce compatibility: days to fix | Compatibility log | ≤ 5 working days | Any miss: give the free month (SOP 2) |

**Reviews:**

**Day 7 (Tue 23 Feb):**
1. Did the founding seats from the test convert into payments? How many of the 40 test agencies bought?
2. Which channel brought the installs, and which brought the paid licences?
3. What did the first 10 support tickets ask? Write the docs page that would have answered each.
4. Anything in the "if something breaks" table that happened? Was it handled within the promise?

**Day 14 (Tue 2 Mar):**
1. Paying licences against the ramp in `cfo.md` (≈ 3–7 in months 1–2). Ahead or behind?
2. Demo → paid: which objection came up most in the no's? Is it trust, habit or "free is enough" (the panel's three)?
3. Is the import working on real client stores? Which plugin failed to import, if any?
4. Hours spent this fortnight against the 20–25 h/week budget. Sustainable?

**Day 30 (Tue 16 Mar):**
1. Paying licences against cash break-even (30). Above, at or below?
2. Support calls on the beta stores: did they drop compared with the month before (the board's second beta number)?
3. Real buy rate from outreach (paid ÷ agencies contacted) against the panel's 15%. Write the real figure into `consumer-findings` and stop quoting the panel.
4. Founding seats used out of 100, and is the close date of 30 June still right?
5. Keep going as planned, change the offer (`/founder-offer`), change the price (`/founder-pricing`), or change the channel (`/founder-marketing`)? Decide one.

Next: `/founder-plan` compiles everything into the business plan.
