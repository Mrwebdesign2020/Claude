# Veralio – plan for the feedback of 9 December 2026

Source: two emails from Mucahid (Codelogix), "Alle overige ontbrekende punten Veralio" and the follow-up "Re: …" (both 9 Dec). Attachments: the price-sheet screenshot and "Veralio Meetinstructie screens.pdf".

Store: eqnqmw-rw.myshopify.com. All theme work goes into the live theme "Veralio – feedback 30-11". It is saved as a version but not published until we decide to.

## 1. What the client asked for

| # | Feedback | Status before | Action |
|---|----------|---------------|--------|
| 1 | Email address: info@veralio.nl | Already on the site (footer, contact card) | Check all pages and the PDF link. Nothing else to do. |
| 2 | Somfy Jet LT prices: €57 and €239 | Jet LT costs €57 with no control or a surface switch, and €86 with a flush switch (57 + 29). €239 is the radio motor (Sunilus IO). | The screenshot from the client confirms the current prices row by row: switch rows have a €57 motor, and the wall-transmitter row has a €239 motor. **No price change.** The email says "inbouw 57 / opbouw 239", which contradicts the client's own screenshot, so we ask them to confirm (see 4). |
| 3 | Measuring instructions as a full page, like zonwering-fabriek.nl/inmeten/rolluik, linking to the PDF | The button in the configurator is hidden because it has no content | New page **/pages/meetinstructies**: choose your placement (wall, frame, between the walls), 3 steps per placement with worked examples, a checklist, the measuring guarantee, an FAQ and a PDF download. Upload the PDF to Files. Turn the configurator accordion back on with a short version and a link to the page. |
| 4 | Accessory photos | Placeholders | The client says this can stay for now. No action. |
| 5 | Measuring guarantee terms ("zie bijlage") | The configurator has a short text only | Terms come from page 5 of the PDF. Put them on the measuring-instructions page with their own anchor (#inmeetgarantie), and link to them from the configurator and the warranty page. |
| 6 | "A clear manual for business customers and business use" | B2B is set up (3 catalogs: group A/B/C, 2 test companies), with no manual | Write a Dutch manual for Veralio (internal: create a company, assign a price group, invite, order, VAT) plus a public **Zakelijk** page that explains business ordering to customers. |
| 7 | **The site is bare / very simple apart from the configurator** (examples: zonwering-online accessories category and product page, zonwering-fabriek blog) | Accessories page: title and 4 cards. Accessory product page: buy box and contact card only. Blog "Nieuws": empty. | See section 2. |

## 2. Fixing the "empty site" (main point)

What the example pages do that ours don't (from analysing all three links):

- Trust and USP strip on every page, with structured microcopy on product cards (compatibility, delivery time).
- A product page with USPs in the buy box, a description, **specifications and downloads**, a help or advisor card, related products and an FAQ.
- An editorial **blog/knowledge base** (buying guides, colour advice, installation, maintenance) that also cross-sells.
- Help content: measuring guides, FAQs, PDFs.

Plan (original Veralio layout in the existing house style; nothing copied):

### 2a. Accessories category (/collections/accessoires)
- Intro with a short explanation and a link to the configurator.
- Product cards with an extra line for compatibility ("Geschikt voor Somfy io", "Voor solar-motoren", and so on), taken from a product metafield or tag.
- USP and icon bar (5-year warranty, delivered for free, advice, showroom).
- "Which accessory do I need?" block: 3 cards (control, smart home, installation).
- FAQ about accessories (compatibility, ordering later, batteries and chargers).
- Help block (showroom and customer service) and a CTA to the configurator.

### 2b. Accessory product page (template product.accessoire)
- USP lines under the price (5-year warranty, free delivery, delivery time).
- Tabs or collapsibles: **Description**, **Specifications**, **Compatibility**, **Downloads**.
- Write real product descriptions for TaHoma Switch, Montageset, Oplader Degalux and Oplader Somfy (no invented technical figures; specifications only where they are certain).
- Related products ("Andere accessoires") and a CTA "Combine with your zip screen".
- FAQ block.

### 2c. Blog / knowledge base
- Rename the blog "Nieuws" to **"Kennisbank"** (handle stays `news` so links keep working), and add it to the main menu and footer.
- Write 6 original articles in Dutch with a featured image from the store:
  1. Ritsscreen op netstroom of op zonne-energie: wat past bij jou?
  2. Op de muur, op het kozijn of tussen de muren: zo kies je de juiste plaatsing
  3. Welke doekkleur en openheid kies je voor je ritsscreen?
  4. Somfy of Brel: welke motor en bediening kies je?
  5. Je ritsscreen zelf inmeten in drie stappen
  6. Ritsscreen onderhouden: zo blijft hij jaren mooi
- Richer blog overview: intro, cards with an excerpt and reading time, and a CTA block underneath.
- A richer article template: reading time, related articles and a CTA to the configurator.
- Homepage: a "Uit de kennisbank" section with the latest 3 articles.

## 3. Order of work
1. Upload the PDF and create the measuring-instructions page, then re-enable the configurator accordion (items 3 and 5).
2. Enrich the accessories collection and product template, and write the product descriptions (2a and 2b).
3. Set up the knowledge base and articles, the menu, and the homepage section (2c).
4. Build the Zakelijk page and the B2B manual (item 6).
5. Screenshot check on desktop and mobile, commit the theme, update this plan.

## 4. Open questions for the client (not blocking)
- **Somfy Jet LT:** the email says "inbouw 57, opbouw 239", but the screenshot shows €57 for both the flush and the surface switch, and €239 only with a wall transmitter (a radio motor). We are keeping the screenshot prices. Should a wall transmitter also be offered with the Jet LT, or does that stay with the Sunilus IO, as it does now?
- **Business price groups:** the discounts are now 10%, 20% and 30% as placeholders. Which percentages are final?
- **Accessory specifications:** if there are product sheets or manuals (PDFs), we add them under "Downloads".
- **Blog:** should Veralio write articles itself later? The manual will explain how to do that.

## 5. Result (10 December 2026)

Theme work is saved as versions of "Veralio – feedback 30-11" and is **awaiting publish**. Store data (products, pages, blog, menus) is already live.

| # | Done |
|---|------|
| 1 | Checked: info@veralio.nl is on every page, in the contact card and in the footer. |
| 2 | No price change. The current prices match the client's screenshot. The question is listed in section 4. |
| 3 | PDF uploaded to Files. Page **/pages/meetinstructies** created: placement tabs (wall, frame, between the walls), 3 steps each with diagrams from the PDF, a check step, a PDF download, an FAQ and a CTA. The configurator accordion "Meetinstructies" is back, with a short summary and links to the page and the PDF. |
| 4 | No action (as agreed). |
| 5 | Measuring guarantee terms from page 5 of the PDF are on the measuring page under #inmeetgarantie. The configurator block is now called "Inmeetgarantie" and links to the instructions and the terms. |
| 6 | Internal manual: `veralio-handleiding-zakelijk.md`. Public page **/pages/zakelijk** ("Zakelijk bestellen"): created but **hidden**, because the B2B configurator prices are still only in the concept theme. |
| 7a | Accessories collection: USP bar, a "Welk accessoire heb ik nodig?" block, an accessories FAQ, 3 knowledge-base articles and a CTA. |
| 7b | Accessory product page: USP bar, description and specifications tabs (now filled), a "Bij Veralio zit je goed" block, an FAQ, a CTA and related products (shown when Shopify has recommendations). All 4 accessories have a description, specifications, card bullets and a short description. |
| 7c | Blog renamed to "Kennisbank" with 6 articles. Blog page: benefits block and CTA. Article page: "Meer uit de kennisbank" and a CTA. Homepage: "Uit de kennisbank" section. |
| Menus | Main menu: + Meetinstructies, + Kennisbank. Footer "Ritsscreen": + Accessoires, + Meetinstructies. Footer "Service": + Kennisbank. |

Additional open points:
- **Charger mapping:** we assumed Oplader Degalux = Brel Solaris and Oplader Somfy = Somfy RS100 IO Solar. Please confirm.
- **Menus are live before the theme:** until the theme is published, the Meetinstructies menu link opens the page with the default template (an empty page). Publish the theme soon after review.
- **Second theme:** "Veralio – contact redesign (test)" was changed on 9 Dec by someone else and was not touched.

## 6. Merge with Mucahid's redesign (10 December 2026)

When we tried to publish, Shopify refused: Mucahid (Codelogix) had changed the same theme on 9 Dec, 17:59–18:03 (Amsterdam time). His design changes take priority, so they are taken over 1:1 into our version:

- New sections `vl-subhero` (page header with breadcrumb and light-orange gradient), `vl-contact` (new contact page), `vl-faq` (FAQ with topic tiles) and snippet `vl-icon`.
- `subhero-banner` (header on the policy pages) in the same style.
- Templates about-us, contact, faq, visit-showroom, delivery-information, order-pickup, right-of-withdrawal and warranty-complaints.

Our new pages (Meetinstructies, Zakelijk bestellen) now use his `vl-subhero` header instead of a photo banner, so all content pages look the same.

### 6a. Homepage redesign (Mucahid, 9 Dec)

Mucahid's new homepage was only in the test theme "Veralio - contact redesign (test)" and is now taken over 1:1 into the live theme:

- New sections `vl-home-hero` (navy hero with price, USPs and photo), `vl-home-pricebar` (width/height/drive → configurator), `vl-home-tiles` (three mounting types), `vl-home-products` (product cards with "from" price) and `vl-home-content` (steps, benefits, FAQ, closing block).
- Snippet `vl-config-preset` plus one line in `layout/theme.liquid`: on product pages it preselects the configurator from the homepage links (`?uitvoering=` and `?motor=`).
- `templates/index.json` follows his order. The only addition: our "Uit de kennisbank" block (3 articles) between "Bij Veralio zit je goed" and the FAQ. The old homepage sections are still in the template but switched off.

All files are checked against his version (md5) and published on 10 Dec.

### 6b. Kennisbank styled in the redesign style (10 Dec)

- **Overview page** (`/blogs/news`, section `vl-blog`):
  - Mucahid's light-orange header with breadcrumb and an intro.
  - Topic buttons (tags), a large featured article, and cards with a label, reading time and "Lees verder".
  - Below that, "Bij Veralio zit je goed" and the closing block from the homepage.
- **Article page** (section `vl-article`):
  - Breadcrumb, label, date and reading time, title with intro, and a large rounded cover photo.
  - Readable text column (max. 720px) with styled lists, steps and links.
  - Sticky side column with "Configureer je ritsscreen" and "Persoonlijk advies".
  - At the bottom, "Meer uit de kennisbank" (3 other articles) and the closing block.
- Shared: card snippet `vl-article-card` and stylesheet `vl-kennisbank.css`.
