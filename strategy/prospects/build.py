#!/usr/bin/env python3
"""Bouwt de bellijst voor de SDR-belhulp uit Apify-data per regio.

Per regio een map met:
  maps.json    Google Maps-resultaten (compass/crawler-google-places, gefilterd)
  sites.json   mobiele sitecheck per domein (apify/playwright-scraper)
  region.json  zoekvolume en sterkste concurrent in de regio

Gebruik: python3 build.py  -> schrijft ../prospects.json
"""
import json, pathlib, re
from urllib.parse import urlparse

HERE = pathlib.Path(__file__).parent
OUT = HERE.parent / "prospects.json"


def domain(url):
    if not url:
        return None
    return re.sub(r"^www\.", "", urlparse(url).netloc.lower())


def nl(n):
    return f"{n:,.1f}".replace(",", "X").replace(".", ",").replace("X", ".").rstrip("0").rstrip(",")


def tel(p):
    p = (p or "").replace("+31 ", "0").replace("+31", "0")
    return p


def hooks(m, s, comp):
    """Feitelijke haakjes, sterkste eerst. Alleen wat we zelf gemeten hebben."""
    h = []
    rev = m.get("reviews") or 0
    if m.get("category") and not re.search(r"raam|ramen|venster|kozijn|pvc|deur", m["category"], re.I):
        h.append((10, f"Op Google Maps staan jullie in de categorie '{m['category']}', dus wie op kozijnen zoekt vindt jullie minder snel"))
    if not m.get("website"):
        extra = f" ({m['websiteNote'][0].lower()}{m['websiteNote'][1:]})" if m.get("websiteNote") else ""
        h.append((10, f"Jullie hebben geen eigen website{extra}"))
    if m.get("unclaimed"):
        h.append((9, "Jullie Google-bedrijfsprofiel is nog niet geclaimd, dus jullie kunnen er zelf niets aan aanpassen"))
    if m.get("duplicateListing"):
        h.append((7, "Jullie staan twee keer op Google Maps, één keer zonder telefoonnummer en zonder reviews"))
    if s:
        if s.get("words", 999) < 80:
            h.append((9, "Op de homepage staat op een telefoon bijna geen tekst, alleen een paar woorden"))
        if s.get("ctaText") is None:
            h.append((8, "Op mijn telefoon vond ik op de homepage geen duidelijke knop om een offerte aan te vragen"))
        elif (s.get("screensToCta") or 0) >= 2:
            h.append((8, f"Op een telefoon staat de eerste offerteknop pas na zo'n {int(s['screensToCta'])} schermen scrollen"))
        if rev >= 10 and not s.get("reviewsOnSite"):
            h.append((7, f"Jullie hebben {nl(m['score'])} sterren uit {rev} Google-reviews, maar op de site zie je daar niets van terug"))
        if not s.get("telLink"):
            h.append((5, "Op een telefoon kun je het nummer op de site niet aantikken om te bellen"))
    if rev < 10 and comp:
        h.append((6, f"Jullie hebben {rev} Google-reviews, {comp['name']} heeft er {comp['reviews']}"))
    h.sort(key=lambda x: -x[0])
    return h


def build_region(d):
    region = json.loads((d / "region.json").read_text())
    maps = json.loads((d / "maps.json").read_text())
    sites = json.loads((d / "sites.json").read_text())
    comp = region.get("competitor")
    x = sum(region["volume"].values())
    rows, skipped = [], []
    for m in maps:
        if m.get("leadsite"):
            skipped.append({"name": m["title"], "why": m["leadsite"], "website": m.get("website")})
            continue
        s = sites.get(domain(m.get("website")))
        hk = hooks(m, s, comp)
        top = hk[0][0] if hk else 0
        bv = bool(re.search(r"\bB\.?V\.?$", m["title"])) or bool(s and s.get("bv"))
        generic = [e for e in m.get("emails", []) if re.match(r"^(info|offerte|verkoop|contact)@", e, re.I)]
        rows.append({
            "id": m["placeId"],
            "bedrijf": m["title"],
            "plaats": m["city"],
            "regio": region["region"],
            "telefoon": tel(m.get("phone")),
            "website": m.get("website"),
            "email": generic[0] if generic else None,
            "rechtsvorm": "BV (volgens site of naam, check KvK)" if bv else "Onbekend: eerst bellen, niet mailen",
            "mailOk": bv and bool(generic),
            "kvk": s.get("kvk") if s else None,
            "score": m.get("score"),
            "reviews": m.get("reviews"),
            "x": x,
            "xPlaats": region["searchPlace"],
            "concurrent": comp["name"] if comp else None,
            "reden": f"ze {comp['reviews']} Google-reviews hebben met een {nl(comp['score'])}" if comp else None,
            "haakje": hk[0][1] if hk else None,
            "haakje2": hk[1][1] if len(hk) > 1 else None,
            "extraHaakjes": [t for _, t in hk[2:]],
            "prioriteit": "A" if top >= 8 else "B" if top >= 6 else "C",
            "checkEerst": m.get("suspect"),
            "tip": None if hk else "Sterke site en profiel: lage prioriteit. Open met de zoekvraag en vraag of ze leads kopen.",
            "maps": f"https://www.google.com/maps/search/?api=1&query={m['title'].replace(' ', '+')}&query_place_id={m['placeId']}",
        })
    rows.sort(key=lambda r: ("ABC".index(r["prioriteit"]), bool(r["checkEerst"]), -(r["reviews"] or 0)))
    return {"region": region["region"], "scraped": region["scraped"], "volume": region["volume"], "x": x,
            "competitor": comp, "prospects": rows, "leadsites": skipped}


def main():
    regions = [build_region(d) for d in sorted(HERE.iterdir()) if (d / "region.json").exists()]
    OUT.write_text(json.dumps({"regions": regions}, ensure_ascii=False, indent=1))
    for r in regions:
        n = {p: sum(1 for x in r["prospects"] if x["prioriteit"] == p) for p in "ABC"}
        print(f"{r['region']}: {len(r['prospects'])} prospects (A {n['A']}, B {n['B']}, C {n['C']}), {len(r['leadsites'])} leadsites")


if __name__ == "__main__":
    main()
