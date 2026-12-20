import requests, re, sys, json, urllib.parse as up
from collections import defaultdict
TID="210031935831"; BASE="https://www.head-boards.nl"
s=requests.Session(); s.verify="/root/.ccr/ca-bundle.crt"
s.headers["User-Agent"]="Mozilla/5.0 (link-check)"
r=s.get(f"https://hoofdbord.myshopify.com/?preview_theme_id={TID}",allow_redirects=True)
print("start",r.status_code,r.url, "theme id in html:", f'"id":{TID}' in r.text or f"theme_id={TID}" in r.text or TID in r.text)
pages=sys.argv[1:]
out={}; linkstatus={}
def norm(h):
    h=h.split("#")[0]
    if h.startswith("//"): return None
    if h.startswith("http"):
        u=up.urlparse(h)
        if u.netloc not in ("www.head-boards.nl","hoofdbord.myshopify.com","head-boards.nl"): return None
        h=u.path+("?"+u.query if u.query else "")
    if not h.startswith("/") or h.startswith("/cdn") or h.startswith("/checkouts"): return None
    if re.search(r"\.(js|css|png|jpe?g|webp|svg|gif|woff2?|ico)(\?|$)",h): return None
    return h
for p in pages:
    sep="&" if "?" in p else "?"
    r=s.get(BASE+p+sep+"preview_theme_id="+TID)
    html=r.text
    hist=[ (h.status_code,h.headers.get("location")) for h in r.history]
    links=sorted({n for n in (norm(h) for h in re.findall(r'href="([^"]+)"',html)) if n})
    info={"status":r.status_code,"final":r.url,"redirects":hist,"previewed":TID in html,
          "pages_projecten":html.count('/pages/projecten"'),"blogs_projecten":html.count('/blogs/projecten"'),
          "nlinks":len(links),"bad":[]}
    for l in links:
        if l not in linkstatus:
            sep="&" if "?" in l else "?"
            try:
                lr=s.get(BASE+l+sep+"preview_theme_id="+TID,allow_redirects=False,timeout=30)
                st=lr.status_code; loc=lr.headers.get("location","")
                hops=0
                while st in (301,302) and up.urlparse(loc).path.rstrip("/")==up.urlparse(l).path.rstrip("/") and hops<3: # preview self-redirect
                    lr=s.get(up.urljoin(BASE,loc),allow_redirects=False,timeout=30); st=lr.status_code; loc=lr.headers.get("location",""); hops+=1
                linkstatus[l]=(st,loc)
            except Exception as e: linkstatus[l]=("ERR",str(e))
        st,loc=linkstatus[l]
        if st!=200: info["bad"].append((l,st,loc))
    out[p]=info
    print(json.dumps({p:info},ensure_ascii=False))
json.dump({"pages":out,"links":linkstatus},open("linkcheck.json","w"),indent=1,ensure_ascii=False)
