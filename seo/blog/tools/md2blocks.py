"""Tiny article DSL -> Gutenberg block markup for the Mr. Webdesign blog.

Syntax
  ## Heading / ### Heading
  plain lines (blank line separates paragraphs)
  - item / 1. item           lists
  | a | b |                  table (first row = header); a line starting with "caption:" right after = caption
  :::tldr                    "Het korte antwoord" box ... :::
  :::callout Title|/url/|Knop  service block ... :::
  :::example Label           example message ... :::
  :::faq Heading             FAQ; "? Question" then answer paragraphs ... :::
  inline: **bold**, [text](url)
"""
import html, json, re, sys


def inline(t):
    t = html.escape(t, quote=False)
    t = re.sub(r"\*\*(.+?)\*\*", r"<strong>\1</strong>", t)
    t = re.sub(r"\[([^\]]+)\]\(([^)]+)\)", r'<a href="\2">\1</a>', t)
    return t


def para(t, cls=None):
    if cls:
        return f'<!-- wp:paragraph {{"className":"{cls}"}} -->\n<p class="{cls}">{inline(t)}</p>\n<!-- /wp:paragraph -->'
    return f"<!-- wp:paragraph -->\n<p>{inline(t)}</p>\n<!-- /wp:paragraph -->"


def heading(t, level):
    slug = re.sub(r"[^a-z0-9]+", "-", t.lower().replace("ë", "e").replace("é", "e")).strip("-")[:60]
    attrs = {"anchor": slug} if level == 2 else {}
    if level != 2:
        attrs["level"] = level
    a = (" " + json.dumps(attrs, ensure_ascii=False)) if attrs else ""
    idattr = f' id="{slug}"' if level == 2 else ""
    return f'<!-- wp:heading{a} -->\n<h{level} class="wp-block-heading"{idattr}>{inline(t)}</h{level}>\n<!-- /wp:heading -->'


def lst(items, ordered):
    lis = "\n".join(f"<!-- wp:list-item -->\n<li>{inline(i)}</li>\n<!-- /wp:list-item -->" for i in items)
    if ordered:
        return f'<!-- wp:list {{"ordered":true}} -->\n<ol class="wp-block-list">{lis}</ol>\n<!-- /wp:list -->'
    return f'<!-- wp:list -->\n<ul class="wp-block-list">{lis}</ul>\n<!-- /wp:list -->'


def table(rows, caption):
    cells = [[c.strip() for c in r.strip().strip("|").split("|")] for r in rows]
    head = "".join(f"<th>{inline(c)}</th>" for c in cells[0])
    cells = [cells[0]] + [r for r in cells[1:] if not all(re.fullmatch(r"-+:?|:?-+:?", c or "-") for c in r)]
    body = "".join("<tr>" + "".join(f"<td>{inline(c)}</td>" for c in r) + "</tr>" for r in cells[1:])
    cap = f'<figcaption class="wp-element-caption">{inline(caption)}</figcaption>' if caption else ""
    return f'<!-- wp:table {{"hasFixedLayout":false}} -->\n<figure class="wp-block-table"><table><thead><tr>{head}</tr></thead><tbody>{body}</tbody></table>{cap}</figure>\n<!-- /wp:table -->'


def group(cls, inner):
    return f'<!-- wp:group {{"className":"{cls}","layout":{{"type":"default"}}}} -->\n<div class="wp-block-group {cls}">' + "\n\n".join(inner) + "</div>\n<!-- /wp:group -->"


def button(label, url, ghost=False):
    c = ' {"className":"is-style-ghost"}' if ghost else ""
    cls = " is-style-ghost" if ghost else ""
    return f'<!-- wp:buttons -->\n<div class="wp-block-buttons"><!-- wp:button{c} -->\n<div class="wp-block-button{cls}"><a class="wp-block-button__link wp-element-button" href="{url}">{html.escape(label)}</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->'


def blocks_from(lines):
    """Paragraphs, headings, lists and tables from a run of lines."""
    out, buf, items, ordered, rows, i = [], [], [], False, [], 0

    def flush():
        nonlocal buf, items, rows
        if buf:
            out.append(para(" ".join(buf)))
            buf = []
        if items:
            out.append(lst(items, ordered))
            items = []
        if rows:
            out.append(table(rows, None))
            rows = []

    while i < len(lines):
        l = lines[i].rstrip()
        if not l.strip():
            flush()
        elif l.startswith("### "):
            flush(); out.append(heading(l[4:], 3))
        elif l.startswith("## "):
            flush(); out.append(heading(l[3:], 2))
        elif l.startswith("- "):
            if buf or (items and ordered): flush()
            ordered = False; items.append(l[2:])
        elif re.match(r"\d+\. ", l):
            if buf or (items and not ordered): flush()
            ordered = True; items.append(re.sub(r"^\d+\. ", "", l))
        elif l.startswith("|"):
            if buf or items: flush()
            rows.append(l)
            if i + 1 < len(lines) and lines[i + 1].startswith("caption:"):
                out.append(table(rows, lines[i + 1][8:].strip())); rows = []; i += 1
        else:
            if items or rows: flush()
            buf.append(l.strip())
        i += 1
    flush()
    return out


def convert(src):
    lines = src.strip("\n").split("\n")
    out, i = [], 0
    run = []
    while i < len(lines):
        l = lines[i]
        if l.startswith(":::") and l.strip() != ":::":
            out += blocks_from(run); run = []
            kind, _, arg = l[3:].partition(" ")
            j = i + 1
            body = []
            while lines[j].strip() != ":::":
                body.append(lines[j]); j += 1
            i = j + 1
            if kind in ("tldr", "example", "callout"):
                spaced = []
                for b in body:
                    spaced += [b, ""]
                body = spaced
            if kind == "tldr":
                out.append(group("mw-tldr", [para("Het korte antwoord", "is-style-eyebrow")] + blocks_from(body)))
            elif kind == "example":
                out.append(group("mw-example", [para(arg, "is-style-eyebrow")] + blocks_from(body)))
            elif kind == "callout":
                title, url, label = [x.strip() for x in arg.split("|")]
                inner = [para(title, "mw-callout__title")] + blocks_from(body) + [button(label, url)]
                out.append(group("mw-callout", inner))
            elif kind == "faq":
                items, q, ans = [], None, []
                for b in body + ["? END"]:
                    if b.startswith("? "):
                        if q:
                            a = "\n\n".join(blocks_from(ans))
                            items.append(f'<!-- wp:details {{"className":"mw-faq__item"}} -->\n<details class="wp-block-details mw-faq__item"><summary>{html.escape(q)}</summary>{a}</details>\n<!-- /wp:details -->')
                        q, ans = b[2:].strip(), []
                    else:
                        ans.append(b)
                out.append(group("mw-faq", [heading(arg, 2)] + items))
            continue
        run.append(l)
        i += 1
    out += blocks_from(run)
    return "\n".join(out)


if __name__ == "__main__":
    print(convert(open(sys.argv[1]).read()))
