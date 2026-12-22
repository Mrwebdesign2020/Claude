#!/usr/bin/env python3
"""Pull GA4 + Google Search Console data for clients in clients.json.

Credentials: a Google service account key, read from (first match wins)
  - GOOGLE_SA_KEY_JSON   env var: the key file's JSON, raw or base64-encoded
  - GOOGLE_APPLICATION_CREDENTIALS env var: path to the key file

Usage:
  python3 fetch_data.py --check                 # verify access for every client
  python3 fetch_data.py                         # fetch all clients (last 28 days vs previous 28)
  python3 fetch_data.py --client mrwebdesign --days 90

Output: seo-reporting/data/<slug>/<end-date>.json (git-ignored; contains client data).
"""
import argparse
import base64
import datetime as dt
import json
import os
import sys
from pathlib import Path

import requests
from google.auth.transport.requests import Request
from google.oauth2 import service_account

ROOT = Path(__file__).resolve().parent
SCOPES = [
    "https://www.googleapis.com/auth/analytics.readonly",
    "https://www.googleapis.com/auth/webmasters.readonly",
]
GA4 = "https://analyticsdata.googleapis.com/v1beta/properties/{pid}:runReport"
GSC = "https://searchconsole.googleapis.com/webmasters/v3/sites/{site}/searchAnalytics/query"


# ---------- auth ----------
def load_credentials():
    raw = os.environ.get("GOOGLE_SA_KEY_JSON", "").strip()
    if raw:
        if not raw.startswith("{"):
            raw = base64.b64decode(raw).decode()
        info = json.loads(raw)
        return service_account.Credentials.from_service_account_info(info, scopes=SCOPES)
    path = os.environ.get("GOOGLE_APPLICATION_CREDENTIALS")
    if path and Path(path).exists():
        return service_account.Credentials.from_service_account_file(path, scopes=SCOPES)
    sys.exit("No service account key found. Set GOOGLE_SA_KEY_JSON in the environment.")


class Api:
    def __init__(self, creds):
        self.creds = creds
        self.s = requests.Session()

    def post(self, url, body):
        if not self.creds.valid:
            self.creds.refresh(Request())
        r = self.s.post(url, json=body, headers={"Authorization": f"Bearer {self.creds.token}"}, timeout=60)
        if r.status_code >= 400:
            raise RuntimeError(f"{r.status_code} {url}: {r.text[:500]}")
        return r.json()


# ---------- periods ----------
def periods(days):
    end = dt.date.today() - dt.timedelta(days=3)  # GSC data lags ~2-3 days
    start = end - dt.timedelta(days=days - 1)
    prev_end = start - dt.timedelta(days=1)
    prev_start = prev_end - dt.timedelta(days=days - 1)
    return {"current": (start, end), "previous": (prev_start, prev_end)}


# ---------- GA4 ----------
def ga4_report(api, pid, dims, metrics, p, limit=25, order_metric=None):
    body = {
        "dateRanges": [
            {"startDate": str(p["current"][0]), "endDate": str(p["current"][1]), "name": "current"},
            {"startDate": str(p["previous"][0]), "endDate": str(p["previous"][1]), "name": "previous"},
        ],
        "dimensions": [{"name": d} for d in dims],
        "metrics": [{"name": m} for m in metrics],
        "limit": limit,
    }
    if order_metric:
        body["orderBys"] = [{"metric": {"metricName": order_metric}, "desc": True}]
    res = api.post(GA4.format(pid=pid), body)
    dnames = [h["name"] for h in res.get("dimensionHeaders", [])]
    mnames = [h["name"] for h in res.get("metricHeaders", [])]
    rows = []
    for row in res.get("rows", []):
        rec = {n: v["value"] for n, v in zip(dnames, row.get("dimensionValues", []))}
        rec.update({n: float(v["value"]) for n, v in zip(mnames, row.get("metricValues", []))})
        rows.append(rec)
    return rows


def fetch_ga4(api, pid, p):
    core = ["sessions", "totalUsers", "newUsers", "engagedSessions", "engagementRate",
            "averageSessionDuration", "keyEvents", "screenPageViews"]
    return {
        "totals": ga4_report(api, pid, [], core, p),
        "by_channel": ga4_report(api, pid, ["sessionDefaultChannelGroup"],
                                 ["sessions", "engagementRate", "keyEvents"], p, order_metric="sessions"),
        "top_landing_pages": ga4_report(api, pid, ["landingPagePlusQueryString"],
                                        ["sessions", "engagementRate", "keyEvents", "bounceRate"], p,
                                        limit=30, order_metric="sessions"),
        "by_device": ga4_report(api, pid, ["deviceCategory"],
                                ["sessions", "engagementRate", "keyEvents"], p),
        "key_events": ga4_report(api, pid, ["eventName"], ["keyEvents"], p, order_metric="keyEvents"),
        "top_sources": ga4_report(api, pid, ["sessionSourceMedium"],
                                  ["sessions", "keyEvents"], p, limit=20, order_metric="sessions"),
    }


# ---------- GSC ----------
def gsc_query(api, site, start, end, dims, limit=5000):
    url = GSC.format(site=requests.utils.quote(site, safe=""))
    body = {"startDate": str(start), "endDate": str(end), "dimensions": dims, "rowLimit": limit}
    res = api.post(url, body)
    out = []
    for r in res.get("rows", []):
        rec = dict(zip(dims, r.get("keys", [])))
        rec.update({k: r[k] for k in ("clicks", "impressions", "ctr", "position")})
        out.append(rec)
    return out


def merge_periods(cur, prev, key):
    pmap = {tuple(r[k] for k in key): r for r in prev}
    for r in cur:
        old = pmap.get(tuple(r[k] for k in key))
        r["prev_clicks"] = old["clicks"] if old else 0
        r["prev_position"] = round(old["position"], 1) if old else None
    return cur


def fetch_gsc(api, site, p):
    (cs, ce), (ps, pe) = p["current"], p["previous"]
    totals_cur = gsc_query(api, site, cs, ce, [], 1)
    totals_prev = gsc_query(api, site, ps, pe, [], 1)
    queries = merge_periods(gsc_query(api, site, cs, ce, ["query"]),
                            gsc_query(api, site, ps, pe, ["query"]), ["query"])
    pages = merge_periods(gsc_query(api, site, cs, ce, ["page"]),
                          gsc_query(api, site, ps, pe, ["page"]), ["page"])
    # Rank by clicks, then impressions: GSC orders zero-click rows arbitrarily
    rank = lambda r: (r["clicks"], r["impressions"])
    queries.sort(key=rank, reverse=True)
    pages.sort(key=rank, reverse=True)
    # Quick wins: page-2 / lower page-1 rankings with real impressions
    opportunities = sorted(
        [q for q in queries if 4.5 <= q["position"] <= 20 and q["impressions"] >= 20],
        key=lambda q: q["impressions"], reverse=True)[:30]
    # Low CTR on page 1: title/meta rewrite candidates
    low_ctr = sorted(
        [q for q in queries if q["position"] < 5 and q["impressions"] >= 50 and q["ctr"] < 0.03],
        key=lambda q: q["impressions"], reverse=True)[:20]
    return {
        "totals": {"current": totals_cur[0] if totals_cur else {}, "previous": totals_prev[0] if totals_prev else {}},
        "queries": queries[:150],
        "pages": pages[:50],
        "by_device": gsc_query(api, site, cs, ce, ["device"]),
        "by_country": gsc_query(api, site, cs, ce, ["country"], 10),
        "opportunities_page2": opportunities,
        "low_ctr_page1": low_ctr,
    }


# ---------- main ----------
def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--client", help="slug from clients.json (default: all)")
    ap.add_argument("--days", type=int, default=28)
    ap.add_argument("--check", action="store_true", help="only test access")
    args = ap.parse_args()

    clients = json.loads((ROOT / "clients.json").read_text())["clients"]
    if args.client:
        clients = [c for c in clients if c["slug"] == args.client]
        if not clients:
            sys.exit(f"Unknown client: {args.client}")

    creds = load_credentials()
    api = Api(creds)
    print(f"Service account: {creds.service_account_email}")
    p = periods(7 if args.check else args.days)
    failed = False

    for c in clients:
        print(f"\n== {c['name']} ==")
        result = {"client": c, "generated_at": dt.datetime.now().isoformat(timespec="seconds"),
                  "periods": {k: [str(a), str(b)] for k, (a, b) in p.items()}}
        for label, fn, ident in (("GA4", fetch_ga4, c.get("ga4_property_id")),
                                 ("GSC", fetch_gsc, c.get("gsc_site"))):
            if not ident or ident == "FILL_IN":
                print(f"  {label}: skipped (not filled in in clients.json)")
                continue
            try:
                if args.check:
                    if label == "GA4":
                        ga4_report(api, ident, [], ["sessions"], p)
                    else:
                        gsc_query(api, ident, *p["current"], [], 1)
                    print(f"  {label}: OK")
                else:
                    result[label.lower()] = fn(api, ident, p)
                    print(f"  {label}: fetched")
            except Exception as e:  # keep going for other clients
                failed = True
                print(f"  {label}: ERROR - {e}")
        if not args.check:
            out = ROOT / "data" / c["slug"] / f"{p['current'][1]}.json"
            out.parent.mkdir(parents=True, exist_ok=True)
            out.write_text(json.dumps(result, indent=2, ensure_ascii=False))
            print(f"  -> {out.relative_to(ROOT.parent)}")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
