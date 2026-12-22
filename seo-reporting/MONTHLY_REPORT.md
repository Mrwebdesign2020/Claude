# Monthly SEO report: instructions for the scheduled Claude session

A scheduled task starts a fresh Claude session on the 4th of every month and points it here.
Follow these steps for every client in `clients.json` that has `"monthly_report": true`.

## 0. Preconditions
- The environment variable `GOOGLE_SA_KEY_JSON` must be set (service account key, raw or base64).
  If it is missing, stop and report: "GOOGLE_SA_KEY_JSON is not set in the cloud environment".
  Never ask for the key in chat and never write it to a file in the repository.
- Install dependencies: `pip install -r seo-reporting/requirements.txt`.

## 1. Pull the data
```bash
cd seo-reporting
python3 build_report.py --client <slug>
```
This writes CSVs for the previous calendar month vs the month before to
`seo-reporting/data/<slug>/report-<end-date>/`, plus `period.json`. Client data stays out of git
(`data/` is git-ignored). Read every CSV before writing anything.

## 2. Make the dashboard
Each month gets its **own new dashboard**, so earlier months stay available.

1. Create it with the claude-artifacts `create_from_type`, type slug
   `7dfcf06e-b15d-4b48-aeaf-1d6edfc6d7a0` (Data / dashboard), title
   `<website domain> SEO report, <Month YYYY>` (e.g. "mrwebdesign.nl SEO report, January 2027").
   Follow the type's instructions it returns.
2. Upload the 10 CSVs with `upload_asset`, then write `dash/meta`, one `datasets/<id>` per CSV
   (`kind: "file"`, `format: "csv"`, `fixed: true`, `updated: {at, by}`), and `files/index.html`.
   Dataset ids are the CSV names without `.csv`.
3. Start the page from the client's template dashboard (`report_template_artifact` in
   `clients.json`): read its `files/index.html` with `db_get`. Then:
   - Replace the period row labels the scripts look up (`Last 4 weeks` / `Previous 4 weeks`)
     with the labels in `period.json` (`Last period` / `Previous period`) everywhere in the scripts
     and `data-where` attributes. Card labels shown to readers should say the month, e.g.
     "Search clicks · November 2026" and "vs October 2026".
   - Rewrite every sentence that depends on the numbers: the subtitle (dates), the lede, the
     section intros, the chart captions, the caveats and the **recommendations**. Base them on
     this month's data only; don't copy last month's conclusions. Note what changed since last
     month and whether earlier recommendations show results: read `seo-reporting/changes/<slug>.md`
     for what was changed on the site and when.
   - Keep the page in English unless the client's `language` says otherwise (then write in that
     language).
4. After writing, read `data/users/<your id>/check` and `runs` (see the type's instructions) and
   fix anything that fails.

## 3. Hand-over
End the session with a short message:
- the dashboard link per client,
- 3–5 bullet headlines per client (clicks, impressions, position, conversions, biggest change),
- the top 3 recommended actions, with a rough hour estimate each (for upselling),
- anything that failed (missing key, API errors, permission errors).

Don't send e-mails, don't share the dashboard and don't change any website. The people at
Mr. Webdesign review the report first and share it themselves.
