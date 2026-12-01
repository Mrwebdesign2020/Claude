"""Audit the <head> of every page: one title/description/canonical/og set, robots, JSON-LD types."""
import json, re, sys, urllib.request, html

BASE = "https://abc15574.sg-host.com"
paths = sys.argv[1:]

def get(url):
    req = urllib.request.Request(url, headers={"User-Agent": "Mozilla/5.0 (seo-audit)"})
    with urllib.request.urlopen(req, timeout=30) as r:
        return r.status, r.read().decode("utf-8", "replace")

rows, problems = [], []
for p in paths:
    url = BASE + p
    st, body = get(url)
    head = body.split("</head>")[0]
    titles = re.findall(r"<title>(.*?)</title>", head, re.S)
    descs = re.findall(r'<meta name="description" content="([^"]*)"', head)
    canon = re.findall(r'<link rel="canonical" href="([^"]*)"', head)
    robots = re.findall(r'<meta name=["\']robots["\'] content=["\']([^"\']*)', head)
    ogt = re.findall(r'<meta property="og:title"', head)
    ogi = re.findall(r'<meta property="og:image" content="([^"]*)"', head)
    lds = re.findall(r'<script type="application/ld\+json"[^>]*>(.*?)</script>', body, re.S)
    types = []
    for ld in lds:
        try:
            d = json.loads(ld)
            for n in d.get("@graph", [d]):
                t = n.get("@type")
                types += t if isinstance(t, list) else [t]
        except Exception as e:
            types.append("INVALID JSON")
    t = html.unescape(titles[0]) if titles else ""
    d = html.unescape(descs[0]) if descs else ""
    issue = []
    if len(titles) != 1: issue.append(f"{len(titles)} titles")
    if len(descs) > 1: issue.append(f"{len(descs)} descriptions")
    if len(canon) > 1: issue.append(f"{len(canon)} canonicals")
    if len(ogt) > 1: issue.append(f"{len(ogt)} og:title")
    if len(lds) > 1: issue.append(f"{len(lds)} JSON-LD blocks")
    if "INVALID JSON" in types: issue.append("invalid JSON-LD")
    rows.append((p, st, t, len(d), (robots[0] if robots else "-"), ",".join(sorted(set(x for x in types if x))), "; ".join(issue)))
    if issue: problems.append((p, issue))

for r in rows:
    print(f"{r[0]:<58} {r[1]} | {r[2][:62]:<62} | desc {r[3]:>3} | {r[4][:40]:<40} | {r[5]}" + (f"  !! {r[6]}" if r[6] else ""))
print("\nPROBLEMS:", problems or "none")
