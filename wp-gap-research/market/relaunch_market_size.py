#!/usr/bin/env python3
"""How many WooCommerce relaunches (old store -> new install, data moved) happen a year?

Two independent estimates: top-down from live store counts, bottom-up from an
agency survey. Sourced numbers are marked SOURCE, everything else ASSUMPTION.
Run: python3 relaunch_market_size.py
"""

# SOURCE: StoreLeads "State of WooCommerce in 2026", updated 11 Dec 2026
LIVE_STORES = 4_302_967
NL_STORES = 103_999
BY_PRODUCTS = {  # products sold -> live stores
    "1-9": 1_200_349, "10-24": 681_828, "25-49": 429_362, "50-99": 324_126,
    "100-249": 369_234, "250-999": 317_095, "1000-4999": 157_017,
    "5000-9999": 49_448, "10000-24999": 24_911, "25000-99999": 53_053,
}
LOST_90D, WON_90D = 44_444, 27_343   # SOURCE: merchants leaving / joining Woo, last 90 days

STORES_100 = sum(v for k, v in BY_PRODUCTS.items() if k not in ("1-9", "10-24", "25-49", "50-99"))
STORES_250 = STORES_100 - BY_PRODUCTS["100-249"]

# ASSUMPTIONS per scenario
SCEN = {
    #        stores base, years between redesigns, stays on Woo, new install + data move, done by agency/freelancer
    "low":  (STORES_250, 4.0, 0.80, 0.25, 0.50),
    "base": (STORES_100, 3.0, 0.85, 0.40, 0.65),
    "high": (STORES_100, 2.5, 0.90, 0.50, 0.80),
}

print(f"Live WooCommerce stores: {LIVE_STORES:,}; with 100+ products: {STORES_100:,} "
      f"({STORES_100/LIVE_STORES:.1%}); with 250+: {STORES_250:,}")
print(f"Leaving Woo: ~{LOST_90D*4:,}/yr ({LOST_90D*4/LIVE_STORES:.1%} of stores); joining: ~{WON_90D*4:,}/yr\n")

print("TOP-DOWN: agency-led WooCommerce relaunches into a new install, per year")
results = {}
for name, (base, cycle, stay, fresh, agency) in SCEN.items():
    n = base / cycle * stay * fresh * agency
    rate = n / LIVE_STORES
    results[name] = n
    print(f"  {name:<5} {base:>9,} stores / {cycle} yrs x {stay:.0%} stay x {fresh:.0%} new install "
          f"x {agency:.0%} agency = {n:>8,.0f} worldwide   NL ~{rate*NL_STORES:>5,.0f}")

# BOTTOM-UP: The Admin Bar 2026 survey (622 WP agencies/freelancers, 263 offer eCommerce).
# Website projects/yr estimated per respondent as revenue x (1 - recurring share) / avg project
# price (band midpoints). Upper bound: counts all non-recurring revenue as builds.
SURVEY = {  # SOURCE (derived): median and p75/p90 projects per year
    "eCommerce-offering, median": 12.7,
    "eCommerce-offering, p90": 44.0,
    "eCommerce-offering, team of 3+, median": 17.7,
}
WOO_SHARE = (0.20, 0.30, 0.60)       # ASSUMPTION: share of their builds that are Woo stores (generalist, typical, Woo specialist)
REBUILD_SHARE = 0.50                 # ASSUMPTION: Woo builds that replace an existing Woo store (vs new shop / other platform)
FRESH = SCEN["base"][3]              # same as top-down base

print("\nBOTTOM-UP: Woo relaunches per agency per year (from The Admin Bar 2026 survey)")
for label, projects in SURVEY.items():
    vals = [projects * w * REBUILD_SHARE * FRESH for w in WOO_SHARE]
    print(f"  {label:<40} {projects:>5} projects -> generalist {vals[0]:.1f} | typical {vals[1]:.1f} | Woo specialist {vals[2]:.1f}")

# What it means for revenue at v2 launch prices
PRICE = dict(S=149, M=349, L=749)
MIX = dict(S=0.55, M=0.35, L=0.10)   # ASSUMPTION, same as the pricing model
avg = sum(PRICE[k] * MIX[k] for k in PRICE)
target = 60_000
need = target / avg
print(f"\nAverage relaunch at v2 prices: EUR {avg:.0f}. EUR {target:,} a year needs {need:.0f} paid relaunches:")
for name, n in results.items():
    print(f"  {name:<5} = {need/n:.2%} of all agency-led Woo relaunches worldwide")
