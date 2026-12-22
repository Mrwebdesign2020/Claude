# Automated SEO reporting (GA4 + Search Console)

Pulls GA4 and Google Search Console data for each client with **one Google service account**.
Claude then turns that data into an analysis report with recommendations.

Pilot: **mrwebdesign.nl**.

---

## One-time setup (agency level, ~15 min)

### 1. Google Cloud project + service account
1. Go to <https://console.cloud.google.com/> and sign in with the Mr. Webdesign Google account.
2. Create a project, e.g. `mrwebdesign-reporting`.
3. Go to **APIs & Services → Library** and enable:
   - **Google Analytics Data API**
   - **Google Search Console API**
4. Go to **IAM & Admin → Service Accounts → Create service account**.
   - Name: `seo-reporting`
   - Skip the optional role steps (it needs no Cloud permissions).
   - Note the email: `seo-reporting@<project-id>.iam.gserviceaccount.com`
5. Open the service account → **Keys → Add key → Create new key → JSON**. A `.json` file downloads.
   Keep it safe and **never** commit it, email it or paste it into a chat.

> If key creation is blocked ("Disable service account key creation" policy), an org admin must
> allow it for this project under **IAM & Admin → Organization Policies**.

### 2. Store the key in the Claude cloud environment
In Claude Code: cloud environment menu (session title bar) → **Edit** → **Environment variables**:

```
GOOGLE_SA_KEY_JSON=<the full contents of the .json file>
```

If the field won't accept multi-line text, paste the base64 version instead (the script accepts both):

```bash
base64 -w0 seo-reporting-key.json
```

On macOS:

```bash
base64 -i seo-reporting-key.json
```

The environment is personal, so only your sessions can read it. The key is read-only and has
no access beyond what you grant it in GA4 and GSC.

---

## Per client (~3 min, part of onboarding)

### GA4
**Admin → Property → Property access management → + → Add users**
- Email: the service account email
- Role: **Viewer**, with "Notify new users" switched off
- Copy the **Property ID** (Admin → Property details, a number like `412345678`).

### Search Console
**Settings → Users and permissions → Add user**
- Email: the service account email
- Permission: **Restricted** (read-only)
- Note the property format: a domain property is `sc-domain:example.nl`, a URL-prefix property is `https://www.example.nl/`.

### Add the client to `clients.json`
```json
{
  "slug": "client-x",
  "name": "Client X",
  "website": "https://client-x.nl",
  "ga4_property_id": "412345678",
  "gsc_site": "sc-domain:client-x.nl",
  "language": "nl"
}
```

---

## Running it

```bash
pip install -r requirements.txt
```

Test access for every client:

```bash
python3 fetch_data.py --check
```

Fetch data (last 28 days compared with the 28 days before):

```bash
python3 fetch_data.py --client mrwebdesign
```

Output goes to `data/<slug>/<date>.json`, which is git-ignored because it holds client data.

### What gets fetched
- **GA4**: totals, channels, top landing pages, devices, key events, source/medium
- **GSC**: totals, top 100 queries, top 50 pages (with the previous period's clicks and position),
  devices, countries, plus two ready-made lists:
  - `opportunities_page2`: queries ranking 4.5–20 with ≥20 impressions (quick wins)
  - `low_ctr_page1`: queries in the top 5 with CTR under 3% (title/meta rewrite candidates)


## Monthly report (automated)

`build_report.py` builds the datasets for the monthly report dashboard: the previous calendar month
compared with the month before.

```bash
python3 build_report.py --client mrwebdesign
```

A scheduled task starts a fresh Claude session on the 4th of every month. That session follows
[`MONTHLY_REPORT.md`](MONTHLY_REPORT.md) for every client with `"monthly_report": true` in
`clients.json`: it pulls the data, builds a new private dashboard for the month from the client's
template dashboard (`report_template_artifact`), writes the analysis and recommendations, and
reports back. Nothing is shared or sent automatically.

The scheduled session needs `GOOGLE_SA_KEY_JSON` set in the cloud environment (step 2 above).

## Troubleshooting
| Error | Cause |
|---|---|
| `403 ... User does not have sufficient permissions` | The service account wasn't added to that GA4 property or GSC site, or the property ID/site format is wrong |
| `403 ... API has not been used in project` | An API from step 1.3 isn't enabled |
| `invalid_grant` | The key is wrong or was deleted; create a new key |
