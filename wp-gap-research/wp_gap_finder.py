#!/usr/bin/env python3
"""
WordPress.org plugin gap finder.

For each niche keyword: fetch the top plugins, scrape their 1-3 star reviews,
tag the complaints by theme and score the niche (see CRITERIA.md).

Usage:
    python3 wp_gap_finder.py booking invoice membership
    python3 wp_gap_finder.py booking --plugins 10 --reviews 20 --out results

Standard library only. Requests are throttled (default 1 per second).
"""
import argparse
import datetime as dt
import html
import json
import math
import os
import re
import sys
import time
import urllib.parse
import urllib.request

UA = "wp-gap-research/0.1 (market research script)"
API = "https://api.wordpress.org/plugins/info/1.2/"

# --- complaint themes -------------------------------------------------------
THEMES = {
    "missing_feature": (True, [
        r"no (option|way|setting|support) (to|for)", r"\bcan(no|')?t\b", r"\bunable to\b",
        r"wish (it|there)", r"would be (nice|great)", r"doesn'?t (support|allow|have|let)",
        r"does not (support|allow|have|let)", r"(doesn'?t|does not|didn'?t) .{0,15}support", r"\blacks?\b", r"\bmissing\b", r"not possible",
        r"\bno .{0,20}(feature|integration|support)\b", r"please add",
    ]),
    "paywall_pricing": (True, [
        r"\bpro version\b", r"\bpremium\b", r"\bupsell", r"\bpaid\b", r"\bpay (for|to)\b",
        r"\bsubscription\b", r"\bexpensive\b", r"\bpricing\b", r"\blicen[cs]e\b",
        r"\bfreemium\b", r"\bad(s|vert)", r"nag",
    ]),
    "complexity_ux": (True, [
        r"confus", r"complicated", r"hard to (use|set|understand|configure)", r"not intuitive",
        r"unintuitive", r"bloat", r"overkill", r"learning curve", r"too many (options|settings)",
        r"clunky", r"user[- ]unfriendly", r"messy",
    ]),
    "abandoned_support": (True, [
        r"no (reply|response|answer)", r"never (replied|answered|responded)", r"abandon",
        r"no updates?", r"not (updated|maintained)", r"\bdead\b", r"ignored", r"poor support",
        r"bad support", r"terrible support", r"support is",
    ]),
    "performance": (True, [
        r"\bslow", r"\bheavy\b", r"performance", r"too many (queries|requests)", r"database",
        r"\bload(ing)? time", r"\bmemory\b", r"\bcpu\b", r"page ?speed",
    ]),
    "bugs_compat": (False, [
        r"\bbug", r"broke", r"broken", r"\berror", r"crash", r"conflict", r"after (the )?update",
        r"white screen", r"fatal", r"doesn'?t work", r"not working", r"stopped working",
        r"incompatib",
    ]),
}
FIXABLE = {k for k, (fix, _) in THEMES.items() if fix}
THEME_RE = {k: re.compile("|".join(p), re.I) for k, (_, p) in THEMES.items()}


def tag_themes(text):
    text = text.replace("\u2019", "'").replace("\u2018", "'")
    tags = [k for k, rx in THEME_RE.items() if rx.search(text)]
    return tags or ["other"]


# --- HTTP -------------------------------------------------------------------
class Fetcher:
    def __init__(self, delay, cache_dir=None):
        self.cache_dir = cache_dir
        if cache_dir:
            os.makedirs(cache_dir, exist_ok=True)
        self.delay = delay
        self.last = 0.0
        self.count = 0

    def get(self, url, retries=3):
        cpath = None
        if self.cache_dir:
            import hashlib
            cpath = os.path.join(self.cache_dir, hashlib.sha1(url.encode()).hexdigest())
            if os.path.exists(cpath) and time.time() - os.path.getmtime(cpath) < 7 * 86400:
                with open(cpath, encoding="utf-8") as fh:
                    return fh.read()
        body = self._get(url, retries)
        if cpath and body:
            with open(cpath, "w", encoding="utf-8") as fh:
                fh.write(body)
        return body

    def _get(self, url, retries):
        for attempt in range(retries):
            wait = self.delay - (time.time() - self.last)
            if wait > 0:
                time.sleep(wait)
            self.last = time.time()
            try:
                req = urllib.request.Request(url, headers={"User-Agent": UA})
                with urllib.request.urlopen(req, timeout=30) as r:
                    self.count += 1
                    return r.read().decode("utf-8", "replace")
            except Exception as e:  # noqa: BLE001
                if attempt == retries - 1:
                    print(f"  ! failed {url}: {e}", file=sys.stderr)
                    return ""
                time.sleep(2 ** attempt * 2)


def strip_html(s):
    s = re.sub(r"<(script|style)\b.*?</\1>", " ", s, flags=re.S)
    s = re.sub(r"<[^>]+>", " ", s)
    return re.sub(r"\s+", " ", html.unescape(s)).strip()


# --- wordpress.org data -----------------------------------------------------
def latest_wp_major(f):
    try:
        v = json.loads(f.get("https://api.wordpress.org/core/version-check/1.7/"))["offers"][0]["current"]
        return ".".join(v.split(".")[:2])
    except Exception:  # noqa: BLE001
        return None


def search_plugins(f, term, n, by_tag=False):
    q = {"action": "query_plugins", "request[per_page]": n, "request[page]": 1,
         "request[fields][description]": 0, "request[fields][sections]": 0,
         "request[fields][icons]": 0, "request[fields][banners]": 0}
    q["request[tag]" if by_tag else "request[search]"] = term
    data = json.loads(f.get(API + "?" + urllib.parse.urlencode(q)) or "{}")
    return data.get("plugins", [])


TOPIC_LINK = re.compile(r'class="bbp-topic-permalink" href="(https://wordpress\.org/support/topic/[^"]+)"')


def review_links(f, slug, stars, limit):
    """Most recent review URLs with the given star rating."""
    links, page = [], 1
    while len(links) < limit and page <= 5:
        base = f"https://wordpress.org/support/plugin/{slug}/reviews/"
        url = (base if page == 1 else f"{base}page/{page}/") + f"?filter={stars}"
        found = TOPIC_LINK.findall(f.get(url))
        if not found:
            break
        links += [u for u in found if u not in links]
        if len(found) < 30:
            break
        page += 1
    return links[:limit]


def read_review(f, url, stars):
    s = f.get(url)
    if not s:
        return None
    title = re.search(r"<h1[^>]*>(.*?)</h1>", s, re.S)
    body = re.search(r'<div class="bbp-topic-content">(.*?)</div>\s*<!-- \.bbp-topic-content -->', s, re.S)
    if not body:
        body = re.search(r'<div class="bbp-topic-content">(.*?)</div>', s, re.S)
    text = strip_html(body.group(1)) if body else ""
    text = re.sub(r"This topic was modified .*$", "", text).strip()
    date = re.search(r'bbp-topic-post-date"><a [^>]*title="([^"]+)"', s)
    dev_replied = bool(re.search(r"hentry by-plugin-(support-rep|author|contributor)", s))
    return {
        "url": url,
        "stars": stars,
        "title": strip_html(title.group(1)) if title else "",
        "text": text[:3000],
        "date": date.group(1) if date else "",
        "dev_replied": dev_replied,
    }


# --- scoring ----------------------------------------------------------------
def months_since(s):
    try:
        d = dt.datetime.strptime(s.split(" ")[0], "%Y-%m-%d")
        return (dt.datetime.utcnow() - d).days / 30.4
    except Exception:  # noqa: BLE001
        return 0


def plugin_metrics(p, wp_major):
    r = p.get("ratings") or {}
    total = sum(int(v) for v in r.values()) or 0
    low = sum(int(r.get(k, 0)) for k in ("1", "2", "3"))
    threads = p.get("support_threads") or 0
    unresolved = (threads - (p.get("support_threads_resolved") or 0)) / threads if threads else 0
    stale_months = months_since(p.get("last_updated", ""))
    tested = ".".join(str(p.get("tested", "")).split(".")[:2])
    outdated = bool(wp_major and tested and _minor_index(wp_major) - _minor_index(tested) >= 2)
    flags = []
    installs = p.get("active_installs") or 0
    stars = (p.get("rating") or 0) / 20
    if installs >= 10000 and stale_months >= 24:
        flags.append("orphaned_demand")
    if installs >= 50000 and total >= 20 and stars < 4.0:
        flags.append("popular_but_disliked")
    return {
        "slug": p["slug"], "name": html.unescape(p.get("name", "")),
        "installs": installs, "stars": round(stars, 2), "num_ratings": total,
        "low_star_ratings": low, "low_share": round(low / total, 3) if total else 0,
        "unresolved_share": round(unresolved, 3), "months_since_update": round(stale_months, 1),
        "tested": p.get("tested"), "outdated": outdated,
        "stale": stale_months >= 12 or outdated, "flags": flags,
        "url": f"https://wordpress.org/plugins/{p['slug']}/",
    }


def _minor_index(v):
    t = _ver(v) + (0, 0)
    return t[0] * 10 + t[1]


def _ver(v):
    try:
        return tuple(int(x) for x in v.split("."))
    except ValueError:
        return (0,)


def score_niche(plugins, reviews):
    inst = [m["installs"] for m in plugins]
    total_inst = sum(inst) or 1
    w = [i / total_inst for i in inst]

    demand = min(1.0, max(0.0, (math.log10(total_inst) - 4) / 2.5))  # 10k -> 0, ~3M -> 1
    low_share = sum(m["low_share"] * wi for m, wi in zip(plugins, w))
    unresolved = sum(m["unresolved_share"] * wi for m, wi in zip(plugins, w))
    dissatisfaction = min(1.0, low_share / 0.35) * 0.7 + min(1.0, unresolved / 0.6) * 0.3
    neglect = sum(wi for m, wi in zip(plugins, w) if m["stale"])
    strong = any(m["stars"] >= 4.5 and m["installs"] >= 100000 for m in plugins)
    leaders = sorted(plugins, key=lambda m: -m["installs"])[:3]
    leader_avg = sum(m["stars"] for m in leaders) / len(leaders) if leaders else 5
    weak = (0.0 if strong else 0.5) + (0.5 if leader_avg < 4.3 else 0.0)
    fixable = (sum(1 for r in reviews if FIXABLE & set(r["themes"])) / len(reviews)) if reviews else 0

    parts = {
        "demand": round(25 * demand, 1),
        "dissatisfaction": round(25 * dissatisfaction, 1),
        "neglect": round(15 * neglect, 1),
        "weak_incumbents": round(15 * weak, 1),
        "fixable_pain": round(20 * fixable, 1),
    }
    leader_share = max(inst) / total_inst if inst else 1
    total_low = sum(m["low_star_ratings"] for m in plugins)
    gates = {
        "M1_demand>=50k": total_inst >= 50000,
        "M2_leader_share<80%": leader_share < 0.8,
        "M3_low_star_reviews>=20": total_low >= 20,
    }
    return {
        "score": round(sum(parts.values()), 1), "parts": parts, "gates": gates,
        "passes_gates": all(gates.values()), "total_installs": total_inst,
        "leader_share": round(leader_share, 3), "total_low_star_ratings": total_low,
        "avg_leader_stars": round(leader_avg, 2),
    }


# --- report -----------------------------------------------------------------
def theme_counts(reviews):
    c = {}
    for r in reviews:
        for t in r["themes"]:
            c[t] = c.get(t, 0) + 1
    return dict(sorted(c.items(), key=lambda kv: -kv[1]))


def write_markdown(results, path):
    L = ["# Plugin gap scan", "", f"Generated {dt.datetime.utcnow():%Y-%m-%d %H:%M} UTC", ""]
    L += ["| Niche | Score | Gates | Installs (top) | Leader share | Low-star ratings |", "|---|---|---|---|---|---|"]
    for n in sorted(results, key=lambda x: -x["score"]["score"]):
        s = n["score"]
        L.append(f"| {n['niche']} | **{s['score']}** | {'pass' if s['passes_gates'] else 'fail'} | "
                 f"{s['total_installs']:,} | {s['leader_share']:.0%} | {s['total_low_star_ratings']} |")
    for n in results:
        s = n["score"]
        L += ["", f"## {n['niche']}: {s['score']}/100", ""]
        L.append("Score parts: " + ", ".join(f"{k} {v}" for k, v in s["parts"].items()))
        L.append("")
        L.append("Gates: " + ", ".join(f"{k} {'✓' if v else '✗'}" for k, v in s["gates"].items()))
        L += ["", "| Plugin | Installs | Stars | 1–3★ share | Unresolved | Months since update | Flags |",
              "|---|---|---|---|---|---|---|"]
        for m in n["plugins"]:
            L.append(f"| [{m['name']}]({m['url']}) | {m['installs']:,} | {m['stars']} | {m['low_share']:.0%} | "
                     f"{m['unresolved_share']:.0%} | {m['months_since_update']} | {', '.join(m['flags'])} |")
        L += ["", "Complaint themes in sampled 1–3★ reviews: " +
              ", ".join(f"{k} {v}" for k, v in theme_counts(n["reviews"]).items()), ""]
        L.append("Sample complaints:")
        L.append("")
        for r in [r for r in n["reviews"] if FIXABLE & set(r["themes"])][:12]:
            snippet = (r["text"][:220] + "…") if len(r["text"]) > 220 else r["text"]
            L.append(f"- {r['stars']}★ **{r['plugin']}** · [{r['title']}]({r['url']}) · "
                     f"_{', '.join(r['themes'])}_: {snippet}")
    with open(path, "w", encoding="utf-8") as fh:
        fh.write("\n".join(L) + "\n")


# --- main -------------------------------------------------------------------
def run_niche(f, term, args, wp_major):
    print(f"\n== {term}")
    raw = search_plugins(f, term, args.plugins, by_tag=args.tag)
    raw = [p for p in raw if (p.get("active_installs") or 0) >= args.min_installs]
    if not args.keep_generic:
        words = [w.lower().rstrip("s") for w in term.split()]
        def on_topic(p):
            hay = (p.get("name", "") + " " + p.get("short_description", "")).lower()
            return all(w in hay for w in words)
        dropped = [p["slug"] for p in raw if not on_topic(p) or (p.get("active_installs") or 0) >= args.max_installs]
        raw = [p for p in raw if p["slug"] not in dropped]
        if dropped:
            print(f"  dropped off-topic/generic: {', '.join(dropped)}")
    plugins = [plugin_metrics(p, wp_major) for p in raw]
    print(f"  {len(plugins)} plugins with ≥ {args.min_installs} installs")
    reviews = []
    for m in sorted(plugins, key=lambda m: -m["installs"])[: args.deep]:
        if not m["low_star_ratings"]:
            continue
        per_star = max(1, args.reviews // 3)
        got = 0
        for stars in (1, 2, 3):
            for url in review_links(f, m["slug"], stars, per_star):
                r = read_review(f, url, stars)
                if r and r["text"]:
                    r["plugin"] = m["name"]
                    r["slug"] = m["slug"]
                    r["themes"] = tag_themes(r["title"] + " " + r["text"])
                    reviews.append(r)
                    got += 1
        print(f"  {m['slug']}: {got} low-star reviews")
    return {"niche": term, "plugins": plugins, "reviews": reviews,
            "themes": theme_counts(reviews), "score": score_niche(plugins, reviews)}


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("niches", nargs="+", help="search keywords (or tags with --tag)")
    ap.add_argument("--tag", action="store_true", help="treat niches as wordpress.org tags")
    ap.add_argument("--plugins", type=int, default=20, help="plugins per niche (default 20)")
    ap.add_argument("--min-installs", type=int, default=1000, help="ignore smaller plugins (default 1000)")
    ap.add_argument("--max-installs", type=int, default=1000000,
                    help="drop generic giants at or above this many installs (default 1M)")
    ap.add_argument("--keep-generic", action="store_true",
                    help="keep plugins that don't mention the keyword in name/description")
    ap.add_argument("--deep", type=int, default=5, help="read reviews of the N biggest plugins (default 5)")
    ap.add_argument("--reviews", type=int, default=15, help="low-star reviews per plugin (default 15)")
    ap.add_argument("--delay", type=float, default=1.0, help="seconds between requests (default 1)")
    ap.add_argument("--no-cache", action="store_true", help="don't cache pages (cache lasts 7 days)")
    ap.add_argument("--out", default="results", help="output folder (default results)")
    args = ap.parse_args()

    os.makedirs(args.out, exist_ok=True)
    f = Fetcher(args.delay, None if args.no_cache else os.path.join(args.out, ".cache"))
    wp_major = latest_wp_major(f)
    print(f"Latest WordPress: {wp_major}")
    results = [run_niche(f, t, args, wp_major) for t in args.niches]

    stamp = dt.datetime.utcnow().strftime("%Y%m%d-%H%M")
    jpath = os.path.join(args.out, f"scan-{stamp}.json")
    mpath = os.path.join(args.out, f"scan-{stamp}.md")
    with open(jpath, "w", encoding="utf-8") as fh:
        json.dump({"wp_major": wp_major, "args": vars(args), "results": results}, fh, ensure_ascii=False, indent=1)
    write_markdown(results, mpath)
    print(f"\n{f.count} requests. Wrote {jpath} and {mpath}")
    for n in sorted(results, key=lambda x: -x["score"]["score"]):
        print(f"  {n['score']['score']:5.1f}  {n['niche']}  gates={'pass' if n['score']['passes_gates'] else 'fail'}")


if __name__ == "__main__":
    main()
