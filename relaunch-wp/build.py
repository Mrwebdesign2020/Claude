#!/usr/bin/env python3
"""Build the Relaunch WordPress block theme and page block markup from the HTML prototype.

Usage: python3 build.py
Reads ../relaunch-prototype, writes ./theme (the theme files) and ./pages (block markup per page + manifest.json).
"""
import json, re, shutil
from pathlib import Path
from bs4 import BeautifulSoup, Comment, NavigableString, Tag

HERE = Path(__file__).resolve().parent
SRC = HERE.parent / 'relaunch-prototype'
THEME = HERE / 'theme'
PAGES = HERE / 'pages'
THEME_SLUG = 'relaunch'
ASSET_BASE = f'/wp-content/themes/{THEME_SLUG}/assets/img/'

# slug, title, source file, template, parent slug, legal doc
PAGE_LIST = [
    ('home', 'Home', 'index.html', None, None, None),
    ('how-it-works', 'How it works', 'how-it-works.html', None, None, None),
    ('verified', 'Verified report', 'verified.html', None, None, None),
    ('works-with', 'Works with', 'works-with.html', None, None, None),
    ('pricing', 'Pricing', 'pricing.html', None, None, None),
    ('guarantee', 'Guarantee terms', 'guarantee.html', None, None, None),
    ('agencies', 'For agencies', 'agencies.html', None, None, None),
    ('pilot', 'Pilot programme', 'pilot.html', None, None, None),
    ('docs', 'Docs', 'docs.html', None, None, None),
    ('mapping-fields', 'Mapping fields', 'docs-mapping-fields.html', None, 'docs', None),
    ('getting-started', 'Getting started', 'docs-getting-started.html', None, 'docs', None),
    ('scan-and-pricing', 'The scan and pricing', 'docs-scan-and-pricing.html', None, 'docs', None),
    ('trial-runs', 'Trial runs and undo', 'docs-trial-runs.html', None, 'docs', None),
    ('sync', 'Sync until go-live', 'docs-sync.html', None, 'docs', None),
    ('check-report', 'The check report', 'docs-check-report.html', None, 'docs', None),
    ('wp-cli', 'WP-CLI reference', 'docs-wp-cli.html', None, 'docs', None),
    ('troubleshooting', 'Troubleshooting', 'docs-troubleshooting.html', None, 'docs', None),
    ('runbook', 'Go-live runbook', 'runbook.html', None, None, None),
    ('changelog', 'Changelog', 'changelog.html', None, None, None),
    ('about', 'About', 'about.html', None, None, None),
    ('contact', 'Contact', 'contact.html', None, None, None),
    ('security', 'Security and data', 'security.html', None, None, None),
    ('terms', 'Terms of service', 'legal.html', None, None, 'terms'),
    ('privacy', 'Privacy policy', 'legal.html', None, None, 'privacy'),
    ('dpa', 'Data processing agreement', 'legal.html', None, None, 'dpa'),
    ('download', 'Download the plugin', 'download.html', None, None, None),
    ('check', 'Check a report', 'check.html', 'page-blank', None, None),
]

LINKS = {
    'index.html': '/', '404.html': '/', 'docs-mapping-fields.html': '/docs/mapping-fields/',
    'docs-getting-started.html': '/docs/getting-started/',
    'docs-scan-and-pricing.html': '/docs/scan-and-pricing/',
    'docs-trial-runs.html': '/docs/trial-runs/',
    'docs-sync.html': '/docs/sync/',
    'docs-check-report.html': '/docs/check-report/',
    'docs-wp-cli.html': '/docs/wp-cli/',
    'docs-troubleshooting.html': '/docs/troubleshooting/',

    'legal.html': '/privacy/',
}
for slug in ['how-it-works', 'verified', 'works-with', 'pricing', 'guarantee', 'agencies', 'pilot', 'docs',
             'runbook', 'changelog', 'about', 'contact', 'security', 'download', 'check']:
    LINKS[f'{slug}.html'] = f'/{slug}/'


MEDIA = 'https://abc17842.sg-host.com/wp-content/uploads/2026/12/'
MEDIA_MAP = {  # binary assets live in the media library, not the theme
    'assets/relaunch-loop-720p.mp4': MEDIA + 'relaunch-loop-720p.mp4',
    'assets/relaunch-loop-720p.webm': MEDIA + 'relaunch-loop-720p-webm.webm',
    'assets/relaunch-loop-square.mp4': MEDIA + 'relaunch-loop-square.mp4',
    'assets/relaunch-loop-square.webm': MEDIA + 'relaunch-loop-square-webm.webm',
    'assets/relaunch-loop-poster.jpg': MEDIA + 'relaunch-loop-poster.jpg',
    'assets/relaunch-loop-square-poster.jpg': MEDIA + 'relaunch-loop-square-poster.jpg',
}


def rewrite_urls(html):
    for a, b in MEDIA_MAP.items():
        html = html.replace(f'"{a}"', f'"{b}"')
    def href(m):
        q, url = m.group(1), m.group(2)
        file, _, frag = url.partition('#')
        if file == 'legal.html' and frag in ('terms', 'privacy', 'dpa'):
            return f'href={q}/{frag}/{q}'
        if file in LINKS:
            return f'href={q}{LINKS[file]}{("#" + frag) if frag else ""}{q}'
        return m.group(0)
    html = re.sub(r'href=(["\'])([a-z0-9-]+\.html(?:#[^"\']*)?)\1', href, html)
    html = re.sub(r'(src|href)=(["\'])assets/', lambda m: f'{m.group(1)}={m.group(2)}{ASSET_BASE}', html)
    html = html.replace('url(assets/', f'url({ASSET_BASE}')
    return html


# ---------- HTML -> blocks ----------
INLINE = {'a', 'span', 'strong', 'em', 'b', 'i', 'br', 'code', 'small', 'sup', 'sub', 'mark', 's'}
CONTAINERS = {'section', 'div', 'article', 'aside', 'header', 'footer'}


def attrs_ok(el, allowed=('class', 'id')):
    return all(k in allowed for k in el.attrs)


def inline_only(el):
    for d in el.descendants:
        if isinstance(d, Tag):
            if d.name not in INLINE:
                return False
            if any(k not in ('class', 'href', 'title') for k in d.attrs):
                return False
    return True


def cls(el):
    return ' '.join(el.get('class', []))


def jattrs(d):
    return (' ' + json.dumps(d, ensure_ascii=False, separators=(',', ':'))) if d else ''


def inner(el):
    return ''.join(str(c) for c in el.contents)


def html_block(el):
    return f'<!-- wp:html -->\n{str(el).strip()}\n<!-- /wp:html -->'


def convert(el):
    """Return (markup, is_rich). Rich = a real editable block (not wp:html)."""
    name = el.name
    if re.fullmatch(r'h[1-6]', name) and attrs_ok(el) and inline_only(el):
        lvl = int(name[1])
        a = {}
        if lvl != 2:
            a['level'] = lvl
        if el.get('id'):
            a['anchor'] = el['id']
        if cls(el):
            a['className'] = cls(el)
        klass = ' '.join(['wp-block-heading'] + el.get('class', []))
        idattr = f' id="{el["id"]}"' if el.get('id') else ''
        return f'<!-- wp:heading{jattrs(a)} -->\n<{name} class="{klass}"{idattr}>{inner(el)}</{name}>\n<!-- /wp:heading -->', True
    if name == 'p' and attrs_ok(el, ('class',)) and inline_only(el):
        a = {'className': cls(el)} if cls(el) else {}
        c = f' class="{cls(el)}"' if cls(el) else ''
        return f'<!-- wp:paragraph{jattrs(a)} -->\n<p{c}>{inner(el)}</p>\n<!-- /wp:paragraph -->', True
    if name in CONTAINERS and attrs_ok(el):
        # direct text inside a container can't live in a group
        if any(isinstance(c, NavigableString) and c.strip() for c in el.children):
            return html_block(el), False
        kids = [convert(c) for c in el.children if isinstance(c, Tag)]
        if not kids or not any(rich for _, rich in kids):
            return html_block(el), False
        a = {}
        if name != 'div':
            a['tagName'] = name
        if el.get('id'):
            a['anchor'] = el['id']
        if cls(el):
            a['className'] = cls(el)
        a['layout'] = {'type': 'default'}
        klass = ' '.join(['wp-block-group'] + el.get('class', []))
        idattr = f' id="{el["id"]}"' if el.get('id') else ''
        body = '\n\n'.join(m for m, _ in kids)
        return f'<!-- wp:group{jattrs(a)} -->\n<{name}{idattr} class="{klass}">{body}</{name}>\n<!-- /wp:group -->', True
    return html_block(el), False


def strip_comments(soup):
    for c in soup.find_all(string=lambda s: isinstance(s, Comment)):
        c.extract()


def page_assets(soup):
    css = [l['href'] for l in soup.find_all('link', rel='stylesheet') if l['href'].startswith('css/')]
    js = [s['src'] for s in soup.find_all('script', src=True) if s['src'].startswith('js/') or s['src'] == 'home.js']
    body = soup.body
    data = {k[5:]: v for k, v in body.attrs.items() if k.startswith('data-')}
    return {
        'css': [Path(c).name for c in css],
        'js': [Path(j).name for j in js],
        'data': data,
        'class': body.get('class', []),
    }


def legal_variant(soup, doc):
    """One page per legal document: tabs become links, only that document's article stays."""
    titles = {'terms': 'Terms of service', 'privacy': 'Privacy policy', 'dpa': 'Data processing agreement'}
    soup.find(id='legalTitle').string = titles[doc]
    for t in soup.select('.l-tab'):
        d = t['data-doc']
        t['href'] = f'/{d}/'
        for k in ('role', 'data-doc', 'aria-selected'):
            t.attrs.pop(k, None)
        t['class'] = ['l-tab'] + (['is-active'] if d == doc else [])
        if d == doc:
            t['aria-current'] = 'page'
        if d == 'dpa':
            # Mobile (49:613) labels this tab "DPA"; done in markup since legal.js does not run here
            full = t.get_text()
            t.clear()
            t['aria-label'] = full
            d_span = soup.new_tag('span', attrs={'class': 'd-only'}); d_span.string = full
            m_span = soup.new_tag('span', attrs={'class': 'm-only', 'aria-hidden': 'true'}); m_span.string = 'DPA'
            t.append(d_span); t.append(m_span)
    tabs = soup.select_one('.l-tabs')
    tabs.attrs.pop('role', None)
    for art in soup.select('.l-doc'):
        if art['id'] != doc:
            art.decompose()
        else:
            for k in ('hidden', 'data-title', 'id'):
                art.attrs.pop(k, None)


CTA_MARKER = '<!-- wp:block {"ref":__CTA_REF__} /-->'


def build_page(slug, title, src, template, parent, legal):
    soup = BeautifulSoup(rewrite_urls((SRC / src).read_text()), 'html.parser')
    strip_comments(soup)
    assets = page_assets(soup)
    if legal:
        legal_variant(soup, legal)
        assets['js'] = [j for j in assets['js'] if j != 'legal.js']
    for s in soup.find_all('script'):
        s.decompose()
    for t in soup.select('.toast'):
        t.decompose()
    main = soup.find('main')
    has_chrome = soup.select_one('header.nav') is not None
    if has_chrome and main:
        nodes = [c for c in main.children if isinstance(c, Tag)]
        page = soup.select_one('.page')
        # anything in .page besides announcement/nav/main/footer goes after the main content
        extra = [c for c in page.children if isinstance(c, Tag) and c is not main
                 and not c.select_one('.announcement__bar') and 'announcement' not in c.get('class', [])
                 and not (c.name == 'header' and 'nav' in c.get('class', []))
                 and not (c.name == 'footer' and 'footer' in c.get('class', []))]
        extra += [c for c in soup.body.children if isinstance(c, Tag) and 'page' not in c.get('class', [])]
        nodes += extra
    else:
        nodes = [c for c in soup.body.children if isinstance(c, Tag)]
    out = []
    for n in nodes:
        if n.name == 'section' and n.get('class') == ['cta']:
            out.append(CTA_MARKER)
        else:
            out.append(convert(n)[0])
    return '\n\n'.join(out), assets


def build_cta():
    soup = BeautifulSoup(rewrite_urls((SRC / 'about.html').read_text()), 'html.parser')
    strip_comments(soup)
    return convert(soup.select_one('section.cta'))[0]


# ---------- theme files ----------
def js_fix(text):
    text = re.sub(r'(["\'])assets/', r'window.RL_ASSETS+\1', text)
    text = text.replace('src="${window.RL_ASSETS+"', 'src="${window.RL_ASSETS}')
    # Inside template literals, a quoted src="assets/..." becomes src=window.RL_ASSETS+"...": interpolate instead.
    text = re.sub(r'src=window\.RL_ASSETS\+"', 'src="${window.RL_ASSETS}', text)
    return text


def build_theme():
    if THEME.exists():
        shutil.rmtree(THEME)
    (THEME / 'assets/css/pages').mkdir(parents=True)
    (THEME / 'assets/js/pages').mkdir(parents=True)
    (THEME / 'assets/img').mkdir(parents=True)
    for d in ('templates', 'parts'):
        (THEME / d).mkdir()
    for svg in (SRC / 'assets').glob('*.svg'):
        shutil.copy(svg, THEME / 'assets/img' / svg.name)
    shutil.copy(SRC / 'styles.css', THEME / 'assets/css/site.css')
    shutil.copy(SRC / 'motion.css', THEME / 'assets/css/motion.css')
    shutil.copy(SRC / 'mobile.css', THEME / 'assets/css/mobile.css')
    shutil.copy(SRC / 'menu.js', THEME / 'assets/js/menu.js')
    for c in (SRC / 'css').glob('*.css'):
        (THEME / 'assets/css/pages' / c.name).write_text(c.read_text().replace('url(../assets/', 'url(../../img/'))
    for j in ['app.js', 'home.js']:
        (THEME / ('assets/js/' if j == 'app.js' else 'assets/js/pages/') / j).write_text(js_fix((SRC / j).read_text()))
    for j in (SRC / 'js').glob('*.js'):
        (THEME / 'assets/js/pages' / j.name).write_text(js_fix(j.read_text()))
    (THEME / 'assets/js/motion.js').write_text(motion_js())
    (THEME / 'assets/css/wp.css').write_text((HERE / 'src/wp.css').read_text())
    for f in (HERE / 'src/theme').rglob('*'):
        if f.is_file():
            dest = THEME / f.relative_to(HERE / 'src/theme')
            dest.parent.mkdir(parents=True, exist_ok=True)
            shutil.copy(f, dest)


def motion_js():
    t = (SRC / 'motion.js').read_text()
    t = t.replace("if (!/\\.html$/.test(url.pathname) || url.pathname === location.pathname) return;",
                  "if (url.origin !== location.origin || url.pathname === location.pathname || /^\\/wp-(admin|login)/.test(url.pathname) || /\\.[a-z0-9]{2,4}$/i.test(url.pathname)) return;")
    t = t.replace("const page = location.pathname.split('/').pop() || 'index.html';\n  if (['docs-mapping-fields.html', 'guarantee.html', 'legal.html', 'security.html', 'runbook.html', 'changelog.html'].includes(page)) {",
                  "const page = document.body.dataset.slug || '';\n  if (['mapping-fields', 'guarantee', 'terms', 'privacy', 'dpa', 'security', 'runbook', 'changelog'].includes(page)) {")
    assert 'dataset.slug' in t and 'url.origin' in t
    return t


def main():
    build_theme()
    PAGES.mkdir(exist_ok=True)
    manifest = {}
    for slug, title, src, template, parent, legal in PAGE_LIST:
        content, assets = build_page(slug, title, src, template, parent, legal)
        (PAGES / f'{slug}.html').write_text(content)
        manifest[slug] = {'title': title, 'template': template, 'parent': parent, **assets}
    (PAGES / 'cta.html').write_text(build_cta())
    (PAGES / 'manifest.json').write_text(json.dumps(manifest, indent=1))
    # 404 template body
    soup = BeautifulSoup(rewrite_urls((SRC / '404.html').read_text()), 'html.parser')
    strip_comments(soup)
    nf = str(soup.select_one('section.nf'))
    (PAGES / '404-section.html').write_text(nf)
    t = THEME / 'templates/404.html'
    t.write_text(t.read_text().replace('__404_SECTION__', nf))
    # per-page asset map for functions.php
    php = ['<?php', '// Generated by build.py: which page styles/scripts each page loads.', 'return array(']
    for slug, m in manifest.items():
        php.append(f"  '{slug}' => array( 'css' => {php_list(m['css'])}, 'js' => {php_list(m['js'])}, "
                   f"'data' => {php_map(m['data'])}, 'class' => {php_list(m['class'])} ),")
    php.append("  '404' => array( 'css' => array( '404.css' ), 'js' => array(), 'data' => array(), 'class' => array( 'nf-body' ) ),")
    php.append(');')
    (THEME / 'inc').mkdir(exist_ok=True)
    (THEME / 'inc/page-assets.php').write_text('\n'.join(php) + '\n')
    rich = {s: (PAGES / f'{s}.html').read_text().count('<!-- wp:heading') + (PAGES / f'{s}.html').read_text().count('<!-- wp:paragraph') for s in manifest}
    htmlb = {s: (PAGES / f'{s}.html').read_text().count('<!-- wp:html') for s in manifest}
    for s in manifest:
        print(f'{s:16} editable text blocks {rich[s]:4}  html blocks {htmlb[s]:3}  size {len((PAGES / f"{s}.html").read_text()):6}')


def php_list(xs):
    return 'array( ' + ', '.join(f"'{x}'" for x in xs) + ' )'


def php_map(d):
    return 'array( ' + ', '.join(f"'{k}' => '{v}'" for k, v in d.items()) + ' )'


if __name__ == '__main__':
    main()
