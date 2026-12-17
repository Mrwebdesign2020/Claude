"""Copy theme/ and pages/ to deploy/, filling the site-specific post IDs from site-ids.json."""
import json, pathlib, shutil
root = pathlib.Path(__file__).parent
ids = json.loads((root / 'site-ids.json').read_text())
out = root / 'deploy'
shutil.rmtree(out, ignore_errors=True)
for src in ('theme', 'pages'):
    for f in (root / src).rglob('*'):
        if f.is_dir():
            continue
        dst = out / src / f.relative_to(root / src)
        dst.parent.mkdir(parents=True, exist_ok=True)
        if f.suffix in ('.html', '.php', '.json', '.css', '.js'):
            t = f.read_text()
            for k, v in ids.items():
                t = t.replace(k, str(v))
            assert '__NAV_' not in t and '__CTA_REF__' not in t, f
            dst.write_text(t)
        else:
            shutil.copy2(f, dst)
print('ok')
