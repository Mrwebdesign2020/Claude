#!/usr/bin/env python3
"""Build the CSV datasets behind the monthly SEO report dashboard.

Default period: the previous full calendar month, compared with the month before.

Usage:
  python3 build_report.py --client mrwebdesign                 # last full month vs the month before
  python3 build_report.py --client mrwebdesign --days 28       # last 28 days (ending 3 days ago) vs previous 28

Output: seo-reporting/data/<slug>/report-<end-date>/  (git-ignored; contains client data)
  gsc_totals.csv, gsc_weekly.csv, keyword_groups.csv, keyword_drops.csv, page1_no_clicks.csv,
  striking_distance.csv, new_keyword_pages.csv, ga4_totals.csv, ga4_channels.csv, ga4_events.csv,
  period.json (dates and labels, for the report text)

Credentials: same as fetch_data.py (GOOGLE_SA_KEY_JSON or GOOGLE_APPLICATION_CREDENTIALS).
"""
import argparse
import csv
import datetime as dt
import json
import urllib.parse
from collections import Counter, defaultdict
from pathlib import Path

from fetch_data import GA4, GSC, Api, load_credentials

ROOT = Path(__file__).resolve().parent
NOW_LABEL, PREV_LABEL = "Last period", "Previous period"


def month_periods(today):
    first_this = today.replace(day=1)
    end = first_this - dt.timedelta(days=1)
    start = end.replace(day=1)
    prev_end = start - dt.timedelta(days=1)
    prev_start = prev_end.replace(day=1)
    return (start, end), (prev_start, prev_end)


def day_periods(today, days):
    end = today - dt.timedelta(days=3)
    start = end - dt.timedelta(days=days - 1)
    prev_end = start - dt.timedelta(days=1)
    return (start, end), (prev_end - dt.timedelta(days=days - 1), prev_end)


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--client", required=True)
    ap.add_argument("--days", type=int, help="rolling window instead of calendar months")
    a = ap.parse_args()

    client = next(c for c in json.loads((ROOT / "clients.json").read_text())["clients"] if c["slug"] == a.client)
    today = dt.date.today()
    N, P = day_periods(today, a.days) if a.days else month_periods(today)
    N, P = tuple(map(str, N)), tuple(map(str, P))
    out = ROOT / "data" / client["slug"] / f"report-{N[1]}"
    out.mkdir(parents=True, exist_ok=True)

    api = Api(load_credentials())
    gsc_url = GSC.format(site=urllib.parse.quote(client["gsc_site"], safe=""))
    ga4_url = GA4.format(pid=client["ga4_property_id"])

    def gsc(s, e, dims, limit=25000):
        rows, start = [], 0
        while True:
            body = {"startDate": s, "endDate": e, "dimensions": dims, "rowLimit": limit, "startRow": start}
            got = api.post(gsc_url, body).get("rows", [])
            rows += got
            if len(got) < limit or not dims:
                return rows
            start += limit

    def ga(body):
        return api.post(ga4_url, body).get("rows", [])

    def w(name, header, rows):
        with open(out / name, "w", newline="") as f:
            x = csv.writer(f)
            x.writerow(header)
            x.writerows(rows)
        print(f"{name}: {len(rows)} rows")

    # Search Console totals
    t = []
    for lab, (s, e) in ((PREV_LABEL, P), (NOW_LABEL, N)):
        r = (gsc(s, e, []) or [{"clicks": 0, "impressions": 0, "ctr": 0, "position": 0}])[0]
        t.append([lab, s, e, r["clicks"], r["impressions"], round(r["ctr"] * 100, 2), round(r["position"], 1)])
    w("gsc_totals.csv", ["period", "start", "end", "clicks", "impressions", "ctr_pct", "avg_position"], t)

    # Weekly trend: full Monday-Sunday weeks over the last ~16 weeks up to the period end
    end_d = dt.date.fromisoformat(N[1])
    wk = defaultdict(lambda: [0, 0, 0.0])
    for r in gsc(str(end_d - dt.timedelta(weeks=16)), N[1], ["date"]):
        d = dt.date.fromisoformat(r["keys"][0])
        acc = wk[d - dt.timedelta(days=d.weekday())]
        acc[0] += r["clicks"]
        acc[1] += r["impressions"]
        acc[2] += r["position"] * r["impressions"]
    w("gsc_weekly.csv", ["week", "clicks", "impressions", "avg_position"],
      [[str(k), v[0], v[1], round(v[2] / v[1], 1) if v[1] else ""]
       for k, v in sorted(wk.items()) if k + dt.timedelta(days=6) <= end_d])

    # Keywords: existing vs new vs no longer shown
    prev = {r["keys"][0]: r for r in gsc(*P, ["query"])}
    now = {r["keys"][0]: r for r in gsc(*N, ["query"])}

    def agg(rows):
        i = sum(r["impressions"] for r in rows)
        pos = round(sum(r["position"] * r["impressions"] for r in rows) / i, 1) if i else 0
        return len(rows), pos, i, sum(r["clicks"] for r in rows)

    both = [k for k in now if k in prev]
    new = [k for k in now if k not in prev]
    lost = [k for k in prev if k not in now]
    w("keyword_groups.csv", ["group", "keywords", "avg_position", "impressions", "clicks"], [
        ["Existing keywords (before)", *agg([prev[k] for k in both])],
        ["Existing keywords (now)", *agg([now[k] for k in both])],
        ["New keywords (now)", *agg([now[k] for k in new])],
        ["Keywords no longer shown (before)", *agg([prev[k] for k in lost])],
    ])

    sig = [k for k in both if prev[k]["impressions"] >= 50]
    drops = sorted((k for k in sig if now[k]["position"] - prev[k]["position"] > 3),
                   key=lambda k: now[k]["position"] - prev[k]["position"], reverse=True)
    w("keyword_drops.csv", ["keyword", "position_before", "position_now", "impressions_before", "impressions_now"],
      [[k, round(prev[k]["position"], 1), round(now[k]["position"], 1), prev[k]["impressions"], now[k]["impressions"]]
       for k in drops[:10]])

    lc = sorted((k for k in now if now[k]["position"] <= 5 and now[k]["impressions"] >= 50 and now[k]["clicks"] == 0),
                key=lambda k: now[k]["impressions"], reverse=True)
    w("page1_no_clicks.csv", ["keyword", "position", "impressions", "clicks"],
      [[k, round(now[k]["position"], 1), now[k]["impressions"], 0] for k in lc[:12]])

    sd = sorted((k for k in now if 5 < now[k]["position"] <= 20 and now[k]["impressions"] >= 25),
                key=lambda k: now[k]["impressions"], reverse=True)
    w("striking_distance.csv", ["keyword", "position", "impressions", "clicks"],
      [[k, round(now[k]["position"], 1), now[k]["impressions"], now[k]["clicks"]] for k in sd[:12]])

    newset, cnt, imp = set(new), Counter(), Counter()
    base = client["website"].rstrip("/")
    for r in gsc(*N, ["query", "page"]):
        q, pg = r["keys"]
        if q in newset:
            p = pg.replace(base, "").replace(base.replace("https://", "https://www."), "") or "/"
            cnt[p] += 1
            imp[p] += r["impressions"]
    w("new_keyword_pages.csv", ["page", "new_keywords", "impressions"], [[p, cnt[p], i] for p, i in imp.most_common(8)])

    # GA4
    dr = [{"startDate": N[0], "endDate": N[1], "name": "now"}, {"startDate": P[0], "endDate": P[1], "name": "prev"}]
    lab = {"now": NOW_LABEL, "prev": PREV_LABEL}
    gt = {}
    for r in ga({"dateRanges": dr, "metrics": [{"name": m} for m in
                 ["sessions", "totalUsers", "screenPageViews", "engagementRate", "keyEvents"]]}):
        v = [float(x["value"]) for x in r["metricValues"]]
        gt[r["dimensionValues"][0]["value"]] = [int(v[0]), int(v[1]), int(v[2]), round(v[3] * 100, 1), int(v[4])]
    w("ga4_totals.csv", ["period", "sessions", "users", "pageviews", "engagement_rate_pct", "key_events"],
      [[lab[k], *gt.get(k, [0, 0, 0, 0, 0])] for k in ("prev", "now")])

    ch = defaultdict(lambda: {"now": 0, "prev": 0})
    for r in ga({"dateRanges": dr, "dimensions": [{"name": "sessionDefaultChannelGroup"}], "metrics": [{"name": "sessions"}]}):
        ch[r["dimensionValues"][0]["value"]][r["dimensionValues"][1]["value"]] = int(r["metricValues"][0]["value"])
    w("ga4_channels.csv", ["channel", "sessions_now", "sessions_before"],
      sorted(([k, v["now"], v["prev"]] for k, v in ch.items()), key=lambda x: -x[1]))

    ev_start = str(end_d - dt.timedelta(days=89))
    ev = ga({"dateRanges": [{"startDate": ev_start, "endDate": N[1]}], "dimensions": [{"name": "eventName"}],
             "metrics": [{"name": "eventCount"}, {"name": "keyEvents"}],
             "orderBys": [{"metric": {"metricName": "eventCount"}, "desc": True}]})
    w("ga4_events.csv", ["event", "count_90d", "key_events_90d"],
      [[r["dimensionValues"][0]["value"], int(r["metricValues"][0]["value"]), int(float(r["metricValues"][1]["value"]))]
       for r in ev])

    (out / "period.json").write_text(json.dumps({
        "client": client["slug"], "current": N, "previous": P, "now_label": NOW_LABEL, "prev_label": PREV_LABEL,
        "events_window": [ev_start, N[1]], "built": today.isoformat()}, indent=2))
    print(f"Done: {out}")


if __name__ == "__main__":
    main()
