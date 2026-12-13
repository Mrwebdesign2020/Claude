#!/usr/bin/env python3
"""Relaunch v2 pricing (board-driven): price per relaunch by store size,
prepaid balance with a bonus for agencies, and a 'verified or you don't pay'
guarantee. Same segment assumptions as relaunch_pricing_model.py.
Every number is an ASSUMPTION to test in the January pilot.
"""
import contextlib, io
with contextlib.redirect_stdout(io.StringIO()):  # the old model prints on import
    from relaunch_pricing_model import SEGMENTS, SIZES, need, REPEAT_IF_NEEDED, p_has_migration

ACCOUNTS = 100
OLD = dict(S=79, M=179, L=399)
PRICE_SETS = {
    "v2 launch (149/349/749)": dict(S=149, M=349, L=749),
    "v2 high test (249/549/1190)": dict(S=249, M=549, L=1190),
}
# prepaid balance: pay X, get X * (1 + bonus) to spend, valid 24 months
PREPAID = [(1500, 0.20), (4000, 0.30)]
REFUND_RATE = 0.05   # share of relaunches refunded under the guarantee (assumption)


def per_account(n, price):
    spend = sum(n[z] * price[z] for z in SIZES)
    best = spend
    for pay, bonus in PREPAID:
        # buy as many prepaid blocks as needed, rest pay as you go
        k = 0
        while True:
            cover = k * pay * (1 + bonus)
            cost = k * pay + max(0, spend - cover)
            best = min(best, cost)
            if cover >= spend:
                break
            k += 1
    return spend, best


def run(price, label, refund=REFUND_RATE, prepaid=True):
    y1 = y12 = 0.0
    rows = []
    for seg, s in SEGMENTS.items():
        n = need(seg)
        spend, best = per_account(n, price)
        paid = (best if prepaid else spend) * (1 - refund)
        accts = ACCOUNTS * s["share"]
        rep = p_has_migration(s["per_year"]) * REPEAT_IF_NEEDED
        y1 += paid * accts
        y12 += paid * (1 + rep) * accts
        rows.append((seg, s["per_year"], paid))
    print(f"\n{label}")
    for seg, py, paid in rows:
        print(f"  {seg:<13} {py:>4} relaunches/yr  pays ~EUR {paid:,.0f}/yr")
    print(f"  Year 1: EUR {y1:,.0f}   Years 1+2: EUR {y12:,.0f}")
    print(f"  Paying accounts needed for EUR 60k in year 1: {60000 / (y1 / ACCOUNTS):.0f}")
    return y1


print(f"Assumptions: {ACCOUNTS} accounts, segment mix as before, {REFUND_RATE:.0%} of revenue refunded under the guarantee.")
run(OLD, "Old spec prices (79/179/399), pay per migration, no refunds", refund=0, prepaid=False)
for label, p in PRICE_SETS.items():
    run(p, label)
