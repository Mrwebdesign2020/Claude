# WordPress plugin gap research

Automated market research on the wordpress.org plugin directory: find niches
where users install plugins to solve a real problem but leave unhappy reviews.

- `CRITERIA.md`: the niche filters, scoring model and complaint themes
- `wp_gap_finder.py`: the scanner (Python 3, standard library only)
- `results/`: scan output (`.json` with every review, `.md` summary)
- `TEST-REPORT.md`: first test run and the gaps it surfaced

## Run

```bash
python3 wp_gap_finder.py booking invoice membership
```

Options: `--plugins 20` (plugins per niche), `--deep 5` (how many of the biggest
plugins get their reviews read), `--reviews 15` (1–3★ reviews per plugin),
`--min-installs 1000`, `--tag` (treat input as wordpress.org tags),
`--delay 1.0` (seconds between requests; keep it polite).

## Workflow

1. Scan many niches broadly (`--deep 3 --reviews 9`) and sort by score.
2. Rescan the top niches deeply (`--deep 8 --reviews 30`).
3. Give the JSON to Claude to cluster complaints into concrete
   "users want X, plugins give Y" gaps, and check them against step 5 of `CRITERIA.md`.
