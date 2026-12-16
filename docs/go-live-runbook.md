# Go-live runbook: from sync to the domain switch

Version 1, 13 December 2026. **The board asked for this:** a written, tested plan for the riskiest hour of a relaunch, the handover from "old store live, sync running" to "new store live on the real domain".

- The plugin's **go-live checklist** (Relaunch → Sync) is the short version of this runbook. Its steps tick themselves where Relaunch can see that they are done.
- This document adds who does what, the timings, the things outside Relaunch (DNS, payments, SSL), and how to go back.

> **Status:** tested end to end on the two local test stores (`dev/test-e2e.sh`, section "Go-live", and the timed dry run at the bottom). It has **not been used on a real client store yet**. Run it on both January pilot relaunches and fill in the pilot log for each.

---

## Roles

| Role | Who | During the go-live window |
|---|---|---|
| **Lead** | The agency developer running Relaunch | Runs every step below and decides go / no-go |
| **Host access** | Whoever controls DNS and hosting (often the lead) | Switches DNS or the domain mapping; installs SSL |
| **Client contact** | The store owner or their manager | Reachable by phone; places the real test order; gets the "we're live" message |

One person can hold more than one role. The lead and the client contact must be reachable for the whole window.

## Pick the window

- **When:** a weekday morning with low traffic, never on a Friday or the day before a holiday. That way problems come up while everyone is around.
- **How long:** plan **90 minutes**. The switch itself takes about 45 minutes, and the rest is buffer.
- **Agree the go / no-go criteria up front** (below) and send them to the client with the date.

---

## T-7 days: prepare

- [ ] **Migration done and verified.** The check screen says "Everything matches". Run the full field-level check once from the command line: `wp relaunch check --sample=all`. It compares every product, customer and order field by field (about 15 seconds per 500 items).
- [ ] **Mapping frozen.** No mapping changes from here on. If one is needed after all, rerun the migration, check again, and restart sync.
- [ ] **DNS TTL lowered** to 300 seconds (5 minutes) on the records you will change, at least 48 hours ahead. This makes both the switch and a roll-back fast.
- [ ] **SSL for the real domain on the new host** is ready, or you know exactly how it gets issued after the switch (for example Let's Encrypt from the host's panel).
- [ ] **Payments on the new store:** the gateway plugins are installed and configured, but still in test mode. Write down every webhook URL the providers call (Mollie, Stripe, PayPal and so on). They point at the domain, so after the switch they reach the new store.
- [ ] **Connections listed:** everything that talks to the old store by URL or API key. For example: shipping (Sendcloud, MyParcel), accounting or ERP, marketplace feeds (Google Merchant, Bol, Beslist), email marketing, review widgets. For each one, note what changes and who changes it.
- [ ] **Email sending on the new host** works: SMTP or an email API, with SPF, DKIM and DMARC for the domain. Emails stay off while sync runs, so test this with a test address, not a customer.
- [ ] **Real server cron** on the new store, so sync runs every 15 minutes without waiting for visitors to trigger WP-Cron.
- [ ] **Backups** of both stores, files and database, outside the hosts.
- [ ] **Client informed:** the date, the window, the old store being closed for up to an hour, and no changes in the old store's admin after the freeze.

## T-1 day: sync running, dress rehearsal

- [ ] **Sync on for at least 24 hours** (Relaunch → Sync → Switch sync on). No conflicts open. If there are any, resolve them per order: take the old store's version, or make the change by hand.
- [ ] **Redirects downloaded and tried on the new store** (check screen → Download redirects). Open three old product URLs and one old category URL on the new store and see them land on the right page.
- [ ] **Freeze snippet ready:** `docs/old-store-freeze.php`, with FTP or SSH access to the old store's `wp-content/mu-plugins/`.
- [ ] **Pending payments:** look at the old store's orders with status "Pending payment" or "On hold". Payments for these can still arrive by webhook after the switch, when the webhook goes to the new store, where the order has a different internal ID. Tomorrow at T-15, finish or cancel the ones that are still open.

## Go / no-go criteria

Go only when **all** of these hold at T+10:

1. The check after the final sync says **Everything matches**: counts, order totals per year, links, the 10-order spot check, and the field-level check.
2. Sync shows **no open conflicts**.
3. The order placed last on the old store before the freeze **is on the new store**.
4. The lead has been able to log in to the new store as a migrated customer and sees their order history. (With the source agent, the old password works. With API keys only, use "lost password".)

Anything else is a **no-go**. Open the old store again (roll-back step A) and pick a new date. Nothing is lost: sync can simply carry on.

---

## Go-live day: minute by minute

The times are a guide. The checklist in Relaunch → Sync shows which step you are on.

| Time | Step | Where | Relaunch checklist |
|---|---|---|---|
| **T-30** | Fresh backup of both stores. Confirm sync is on, last synced under 15 minutes ago, no conflicts. | Hosts, Relaunch → Sync | |
| **T-15** | Finish or cancel open "Pending payment" orders on the old store (see T-1). Tell the client: "We're closing the shop in 15 minutes." | Old store admin | |
| **T+0** | **Close the old store:** upload `docs/old-store-freeze.php` to the old store's `wp-content/mu-plugins/`. Check in a private browser window: the shop shows "back soon", and adding to the cart doesn't work. **Don't use WordPress's own maintenance mode:** it also blocks the API, so the final sync can't read the old store (tested: it fails with "Briefly unavailable for scheduled maintenance"). | Old store (FTP or SSH) | Tick **Close the old store** |
| **T+2** | **Final sync:** Relaunch → Sync → Sync now. | Relaunch → Sync | **Final sync** ticks itself |
| **T+5** | **Check:** Relaunch → Check → Check again. On the command line, for small and medium stores: `wp relaunch check --sample=all`. | Relaunch → Check | **Check report** ticks itself when everything matches |
| **T+10** | **Go / no-go** against the criteria above. No-go: roll-back step A. | Lead | |
| **T+12** | **Redirects live:** import the download into Redirection or Rank Math on the new store, or add the `.htaccess` or nginx rules. | New store | Tick **Put the redirects live** |
| **T+15** | **Domain switch.** Point DNS (A and AAAA records, or the host's domain mapping) at the new server. On the new store, change the staging address to the real domain: first `wp search-replace 'https://staging.example.nl' 'https://www.example.nl' --all-tables --dry-run`, then without `--dry-run`. Then make sure SSL is active. | DNS, new host | Tick **Switch the domain** |
| **T+25** | **Verify on the real domain** (use a hosts-file entry if DNS is still propagating): homepage, a product, the cart, logging in as a migrated customer, and three old URLs that should redirect. | Browser | |
| **T+30** | **Switch off sync.** Emails come back on: the new store is the live shop now. Do this only after the domain points at the new store, so no order can still land on the old one. | Relaunch → Sync | **Switch off sync** ticks itself |
| **T+32** | **Let search engines in:** Settings → Reading, untick "Discourage search engines". Check `/robots.txt`, and submit the sitemap in Search Console. | New store | **Let search engines in** ticks itself |
| **T+35** | **Payments live:** switch the gateways to live keys and update the webhook URLs at each provider if they changed. | New store, provider dashboards | |
| **T+40** | **Real test order:** the client contact orders one cheap product with a real payment. Check that the order email reaches the customer and the shop, that stock went down, and that the payment shows in the provider's dashboard. Then refund it. | New store | Tick **Place a real test order** |
| **T+45** | **Connections:** update the shipping, accounting, feed and email marketing connections from the T-7 list. | Each service | |
| **T+50** | **Tell the client:** "We're live." Send the Relaunch Verified PDF (check screen → Download PDF report). | Email | |

**The old store stays closed after go-live.** Leave the freeze in place and take it off the public domain, and keep it, plus the backup, for 30 days. It is the reference if a customer or the accountant asks about an old order.

---

## Roll-back

Decide quickly. The longer the new store is live, the more new orders have to be moved back by hand.

**A. Before the domain switch (T+0 to T+15): nothing to undo.**
1. Remove `relaunch-freeze.php` from the old store's `mu-plugins`. The shop is open again.
2. Untick "Close the old store" in Relaunch → Sync, and leave sync on. It carries on from where it was.
3. Tell the client the new date.

**B. After the domain switch, before any real order on the new store.**
1. Point DNS back to the old server (with the TTL at 5 minutes, this works within minutes for most visitors).
2. Remove the freeze from the old store.
3. On the new store, switch sync back on. It picks up everything the old store gets in the meantime.
4. Untick "Switch the domain" and "Close the old store".

**C. After real orders on the new store.**
1. Do B.
2. Then list the orders placed on the new store after the switch. These are the orders without the `_relaunch_old_id` field. In HPOS: WooCommerce → Orders, sorted by date, everything after T+15.
3. Enter them on the old store by hand, or ask the customers to order again. **Relaunch does not sync back from the new store to the old one.**

That is why roll-back C is the last resort. The real test order at T+40 is the latest point to find a payment problem.

---

## After go-live

| When | What |
|---|---|
| T+1 day | Check the 404 log (Redirection plugin, or the host's logs) for old URLs without a redirect, and add them. Check that orders from the past day have emails, stock changes and payments as expected. |
| T+7 days | Search Console: coverage and redirect errors. Reconcile the payment provider's payouts with the orders on both stores for the week around the switch. |
| T+30 days | Remove the old store and its backup once the client agrees. Keep the Relaunch Verified PDF. |

---

## Pilot log (fill in for each pilot relaunch)

Store: ___   Date: ___   Lead: ___   Size: ___ products / ___ customers / ___ orders

| Step | Planned | Started | Done | What went wrong / what to change in this runbook |
|---|---|---|---|---|
| Freeze | T+0 | | | |
| Final sync | T+2 | | | |
| Check (`--sample=all`? yes/no, how long) | T+5 | | | |
| Go / no-go | T+10 | | | |
| Redirects live | T+12 | | | |
| Domain switch (DNS + search-replace + SSL) | T+15 | | | |
| Verify on the real domain | T+25 | | | |
| Sync off | T+30 | | | |
| Search engines in | T+32 | | | |
| Payments live + webhooks | T+35 | | | |
| Real test order | T+40 | | | |
| Connections | T+45 | | | |
| "We're live" + PDF | T+50 | | | |

Total time: ___ minutes. Roll-back needed: yes / no. Hours of agency time for the whole relaunch: ___ (against the last comparable project without Relaunch: ___).

---

## Dry run on the test stores (13 December 2026)

The Relaunch steps were run in order on the two local test stores (`dev/setup.sh`): 62 products, about 120 customers and 360 orders.

| Step | Result | Seconds from start |
|---|---|---|
| Sync on | First sync in 1 s | 0 |
| Baseline check, every field (`--sample=all`) | Everything matches | 1 → 16 |
| A last order placed on the old store | | 16 |
| Freeze snippet in place; "Close the old store" ticked | Shop answers 503; Store API checkout 503; REST API for Relaunch still open | 16 |
| Final sync | 1 s; the last order arrived | 18 |
| Check, every field: 62 products, 122 customers, 362 orders (19,242 fields) | Everything matches | 19 → 33 |
| Redirects, domain, sync off, search engines in, test order | All eight checklist steps ticked, in order | 33 → 38 |

Also tested:
- **WordPress's own maintenance mode blocks the final sync** ("Briefly unavailable for scheduled maintenance"). That is why the runbook uses the freeze snippet.
- **Removing the freeze opens the old shop again** (roll-back A).
- **Data in the wrong field is caught.** A customer's billing city written into the shipping city, an order's postcode and a mapped SEO title were changed on the new store. All counts still matched, and the field-level check failed on exactly those fields. For the city it said "value found in: Shipping city". The PDF names the fields but not the values.

All of this is repeated on every push in `dev/test-e2e.sh` (sections "Field-level check" and "Go-live"), for both order storage types.

**Not tested here (outside Relaunch):** DNS and SSL, `search-replace` of the domain, payment gateways and webhooks, outside connections. Those are the steps the pilot log has to cover.
