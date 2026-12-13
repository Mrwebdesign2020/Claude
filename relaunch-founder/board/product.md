# Product lens
Score: 6/10 | Vote: FUND IF

## What is strong
- The experience has a clear moment of truth. An agency developer gets to go-live and wants to know nothing was lost. The check report, order totals per year and redirects answer that directly. The product works back from that moment, which is what the Product lens wants.
- The parts nobody sees are taken seriously. It never writes to the old store, blocks customer emails, can be rerun safely, and has undo per run, automated tests and CI. On a data-migration tool, that care is the product.
- The scan report is a strong first five minutes. It shows value before any money changes hands, and it works as a free store audit in sales talks.
- The cuts are explicit. Other platforms, subscriptions, multilingual and multisite are out of version 1. That is focus in practice.
- The founder's own agency is the first user, so the experience gets tested on real relaunches, not on a guess.

## What would kill it (the top 3, most dangerous first)
1. **One bad migration.** Reviews of today's tools show what failure looks like: blank orders, billing data in the wrong fields, broken passwords. If Relaunch does that once to a paying agency's client, the trust is gone. Version 1.0 will have been tested on two copies of real stores. Stores differ a lot. The mapping step, with its transforms and optional AI suggestions, is the most likely place for silent errors.
2. **Too much at once.** Seven steps: connect, scan, map, trial run, migrate, sync, check. Plus a second plugin launching the same week, from the same founder, with no outside money. Every step has to be excellent, because a weak step breaks trust in all the others. The lens asks what the one thing is. Here it is "move a client's data into the rebuilt store and prove nothing was lost." Anything that does not serve that should wait.
3. **Seams in the buying and the handover.** The price needs a formula (products + variations ÷ 5 + customers + orders), five tiers, credits, three pack sizes, an agency kit tied to another plugin, and sync extensions. That takes a paragraph, so it is not clear yet. Other seams: two ways to connect (REST keys or a source agent), billing moving to Freemius in version 1.1, a server-side credit ledger, and the switch from 15-minute sync to the domain change. Each handover between systems is where things go wrong.

## The questions I would ask the founder
- In one sentence, what does Relaunch do for an agency? Can you say it without the word "and"?
- Walk me through the first five minutes on a real client store. Where does the developer get stuck?
- If you could ship only three of the seven steps, which three?
- What happens on the go-live day, minute by minute? Who is watching the sync, and what if it fails during the domain switch?
- How will you find mapping errors that the count check does not catch, such as data in the wrong field but with matching totals?
- Can a buyer understand the price in ten seconds? Have you watched one try?
- With Simplified Admin launching the same week, which product gets your time when both have a problem?
- Open questions nobody can answer yet: how many hours a migration really saves (the pilot answers this); how many WooCommerce relaunches agencies do a year and how big the stores are (/founder-consumer, /founder-competitors); what it costs to win each paying agency and whether the price covers it (/founder-cfo).

## If FUND IF: the conditions
1. Both pilot relaunches meet the spec's own measures: counts and order totals match, 100% of changed URLs redirected, no customer emails sent, no changes to the old store. Add a field-level spot check that catches data in the wrong field.
2. A one-sentence pitch and a price a buyer can understand without the formula. Test it on pilot agencies before Freemius goes in.
3. A written go-live runbook for the sync-to-domain-switch handover, tried end to end in the pilot.
4. A clear rule for which product comes first in January, so Relaunch's quality does not depend on what is left over from Simplified Admin.
5. Hours saved measured in the pilot against the last comparable WP All Import project, not assumed.
