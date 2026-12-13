#!/usr/bin/env python3
"""Relaunch pricing models: revenue per segment and over two years.

Every number here is an ASSUMPTION to test in the January pilot.
Change the constants and rerun:  python3 relaunch_pricing_model.py
"""
import itertools
import math

ACCOUNTS = 100            # paying accounts acquired in year 1
SIZES = ("S", "M", "L")   # S < 5k entities, M 5k-50k, L 50k-250k (from the scan)

# share of accounts, average migrations per year, size mix (S, M, L)
SEGMENTS = {
    "freelancer":   dict(share=0.45, per_year=1.5, mix=(0.70, 0.25, 0.05)),
    "small agency": dict(share=0.40, per_year=4,   mix=(0.55, 0.35, 0.10)),
    "mid agency":   dict(share=0.15, per_year=12,  mix=(0.45, 0.40, 0.15)),
}

# Credits: one unit of migration work, sized by the scan
CREDITS = dict(S=1, M=2, L=4)

# A. Pay per migration, price quoted from the scan
A_PRICE = dict(S=79, M=179, L=399)

# B. Credit packs, valid 24 months
B_PACKS = [(5, 349), (15, 899), (40, 1999)]          # (credits, EUR) = 70, 60, 50 per credit

# C. Annual plan, unlimited migrations up to a size cap (L needs Agency)
C_PLANS = [("Solo", 299, "M", 1), ("Studio", 699, "M", 5), ("Agency", 1499, "L", 25)]  # name, EUR, max size, seats

# D. Hybrid: yearly plan with credits that refill (rollover up to 1 year), top-ups at plan rate
D_PLANS = [("Solo", 249, 4), ("Studio", 699, 14), ("Agency", 1490, 40)]
D_TOPUP = 55

# E. Unlimited per developer seat (the WP Migrate / WP All Import style)
E_SEAT = 399

# Retention assumptions for year 2
SUB_RENEWAL = 0.70        # subscriptions renew (they keep it ready for the next project)
REPEAT_IF_NEEDED = 0.65   # pay-as-you-go buyers who come back when they have a migration


def need(seg):
    s = SEGMENTS[seg]
    return {z: s["per_year"] * m for z, m in zip(SIZES, s["mix"])}


def credits(n):
    return sum(n[z] * CREDITS[z] for z in SIZES)


def price_a(n):
    return sum(n[z] * A_PRICE[z] for z in SIZES)


def price_b(n):
    c, best = credits(n), None
    for combo in itertools.product(range(5), repeat=len(B_PACKS)):
        got = sum(k * p[0] for k, p in zip(combo, B_PACKS))
        cost = sum(k * p[1] for k, p in zip(combo, B_PACKS))
        if got >= c and (best is None or cost < best):
            best = cost
    return best


def price_c(n, seg):
    needs_l = n["L"] >= 0.5
    for name, price, cap, _ in C_PLANS:
        if needs_l and cap != "L":
            continue
        if seg == "mid agency" and name == "Solo":
            continue  # several developers: needs more than one seat
        return name, price


def price_d(n):
    c = credits(n)
    best = ("pay per migration", price_a(n))
    for name, price, inc in D_PLANS:
        cost = price + max(0, c - inc) * D_TOPUP
        if cost < best[1]:
            best = (name, cost)
    return best


def p_has_migration(per_year):
    return 1 - math.exp(-per_year)  # chance of at least one migration in a year


print("Year 1, per account (EUR) — each buyer picks the cheapest option in the model")
print(f"{'segment':14s}{'migr/yr':>8s}{'credits':>8s}{'A per migr':>11s}{'B packs':>9s}{'C unlimited':>16s}{'D hybrid':>27s}{'E seat':>8s}")
tot1 = dict.fromkeys("ABCDE", 0.0)
tot2 = dict.fromkeys("ABCDE", 0.0)
for seg, s in SEGMENTS.items():
    n, accts = need(seg), ACCOUNTS * s["share"]
    a, b = price_a(n), price_b(n)
    cn, c = price_c(n, seg)
    dn, d = price_d(n)
    e = E_SEAT if seg != "mid agency" else E_SEAT * 3  # 3 developers
    print(f"{seg:14s}{s['per_year']:8.1f}{credits(n):8.1f}{a:11.0f}{b:9.0f}{c:>10.0f} ({cn}){d:>15.0f} ({dn}){e:8.0f}")
    y1 = dict(A=a, B=b, C=c, D=d, E=e)
    repeat = p_has_migration(s["per_year"]) * REPEAT_IF_NEEDED
    # pay-as-you-go models only earn in year 2 if the buyer has a migration and comes back
    y2 = dict(A=a * repeat, B=b * repeat,
              C=c * SUB_RENEWAL, E=e * SUB_RENEWAL,
              D=d * (SUB_RENEWAL if dn != "pay per migration" else repeat))
    for k in "ABCDE":
        tot1[k] += y1[k] * accts
        tot2[k] += (y1[k] + y2[k]) * accts

names = {"A": "A pay per migration", "B": "B credit packs", "C": "C annual, unlimited",
         "D": "D hybrid (plan + credits)", "E": "E unlimited seat"}
print(f"\n{ACCOUNTS} paying accounts (" + ", ".join(f"{k} {v['share']:.0%}" for k, v in SEGMENTS.items()) + ")")
print(f"{'model':28s}{'year 1':>10s}{'years 1+2':>12s}{'recurring?':>12s}")
for k in "ABCDE":
    rec = "yes" if k in "CDE" else "no"
    print(f"{names[k]:28s}{tot1[k]:>10,.0f}{tot2[k]:>12,.0f}{rec:>12s}")
