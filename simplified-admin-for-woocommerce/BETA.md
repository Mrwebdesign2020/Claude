# Beta guide: Simplified Admin for WooCommerce 0.11.1

Two weeks on 3–5 client stores before 1.0. This guide is for whoever runs the
beta on a store: what to install, what to try, what to send back and how to
undo it.

## Pick the stores

Good beta stores have:

- variable products (sizes, colours) that someone edits every week;
- a shop manager or owner who is not a developer and will say what confuses them;
- a mix: at least one block theme and one classic theme, and at least one store
  with HPOS (High-Performance Order Storage) on.

Avoid stores that are mid-launch or mid-sale.

## Before you install

1. Check the requirements: WordPress 6.6 or newer, WooCommerce 9 or newer (the
   latest and the two majors before it are tested), PHP 8.1–8.4.
2. Take a full backup (files and database) and check you can restore it.
3. If the store has a staging copy, start there for two days, then move to live.
4. Note the active plugins and the theme (Tools › Site Health › Info ›
   Copy site info to the clipboard). Save it with the store's notes.

## Install

1. Build the zip from this folder: `npm ci && npm run build && npm run plugin-zip`.
   It creates `simplified-admin-for-woocommerce.zip`.
2. On the store: Plugins › Add New Plugin › Upload Plugin, choose the zip,
   Install Now, Activate.
3. Go to Settings › Simplified Admin. Set the logo and brand colour (Branding),
   check who gets the simplified menu (Menu), and leave Swatches on unless the
   store already uses another swatch plugin; the Swatches tab says so if it does.
4. Usage data: the plugin asks once whether it may send anonymous usage data.
   Agree it with the store owner first (it is their store), then click Allow.
   Settings › Simplified Admin › Usage data shows exactly what is sent. The
   first report arrives on the Usage page of simplified-admin.com within the hour
   (WP-Cron runs on the next visit to the store).

Updating to a newer beta build: upload the new zip and choose
"Replace current with uploaded". Settings stay.

## What to try

Ask the person who runs the store to do their normal work for two weeks. On day
one, go through this list with them (30 minutes):

**Menu and branding**

- [ ] The menu shows what they use. Ask what they miss; "Full WordPress menu"
      at the bottom shows everything.
- [ ] The login page and the menu show the store's logo and colour.

**Products list (Products)**

- [ ] Find a product with the search and the filters.
- [ ] The Low stock and Out of stock views show the right products.
- [ ] Double-click a price or stock value, change it, press Enter.

**Product screen**

- [ ] Edit a simple product: price, stock, images, categories. Press Update.
- [ ] Edit a variable product: change a few prices and stock amounts in the
      Variations card, then Update. Reload and check they stayed.
- [ ] Use bulk edit: select a group (for example all Black), adjust the price.
- [ ] Add a size or colour to an existing product and save.
- [ ] Check boxes from their other plugins under More settings still work
      (shipping, SEO, invoices, custom fields).
- [ ] Search engine listing: change the description and save; with Yoast SEO or
      Rank Math it lands in that plugin.

**Orders**

- [ ] The summary above the list matches what they expect for today; try
      7 and 30 days.
- [ ] Find an order with the search, the date filter and the customer filter.
- [ ] Select a few orders and change their status with the buttons.
- [ ] Open an order: the items, totals, customer and addresses are right.
- [ ] Mark an order as completed; add a private note and a note to the customer.
- [ ] Refund one item of a test order (WooCommerce's own refund form opens).
- [ ] Edit a shipping address, save, check it stayed.
- [ ] With a PDF plugin: Print and the packing slip buttons work.

**Dashboard**

- [ ] The to-do cards and the figures match the Orders list and
      Analytics › Revenue.
- [ ] Their usual dashboard widgets are still below the overview.

**Product page (the shop)**

- [ ] Colours show as dots or photos, sizes as buttons; sold-out sizes are
      crossed out.
- [ ] Picking a colour changes the photos; the price and stock update.
- [ ] Add to cart, go through checkout with a test order.
- [ ] On a phone: the swatches are easy to tap and the add to cart bar shows.

## What to send back

Once a week, and straight away for anything that blocks work:

- what they did, what they expected, what happened;
- a screenshot or short screen recording;
- the page URL and the time;
- for an error message or a blank screen: the browser console (F12 › Console)
  and, if you have server access, the PHP error log.

Also collect the soft feedback: what felt slow, which words were unclear, what
they still went to the full menu or the classic screen for. Those are the
things to fix before 1.0.

## If something goes wrong

From the smallest step to the largest:

1. **One product does not save or shows wrong:** on the product screen, use
   More actions › Classic editor. That user gets WordPress's own screen again
   until they switch back. The variations editor has the same "Classic editor"
   link.
2. **The menu is in the way:** the user picks "Full WordPress menu" at the
   bottom of the menu. Or turn the simplified menu off for a role in
   Settings › Simplified Admin › Menu.
3. **An order screen is in the way:** "Classic order screen" at the bottom of
   an order brings back WooCommerce's own Orders list and order screen for that
   user; "Use the simplified order screens" switches back.
4. **Swatches cause trouble on the shop:** turn them off in
   Settings › Simplified Admin › Swatches. Product pages show WooCommerce's
   dropdowns again.
5. **Anything else:** deactivate the plugin in Plugins. Products, prices,
   stock and orders are WooCommerce's own data and are not changed; the store
   works as before at once.

Deleting the plugin removes its settings and each user's choices. Swatch
colours, photos and "Show as" choices stay with the products.

## Known issues in other plugins

Found while testing; they happen with this plugin deactivated too:

- **Custom Product Tabs for WooCommerce** stops the product screen with a fatal
  error on PHP 8. Keep it on PHP 7.4 or replace it.
- **Elementor** (AI features) shows a JavaScript error on Products › Add New.
  Adding the product still works.
- **Yoast SEO** shows the first product's SEO title in its column for every row
  of the Products list.

## After the two weeks

Collect the reports, fix what blocks work and what confuses people, run the
full checks (`npm run lint:js`, `npm run test:unit`, `composer test`,
`npm run test:e2e`) and release 1.0. No new features before 1.0.
