# Product lens
Score: 5 | Vote: FUND IF

## What is strong
- **The pain comes from real use.** "Which of 48 variations is black medium?" is a specific, recurring moment. It comes from client support calls, not a whiteboard. That gives the product somewhere to start.
- **The variations editor is a real "one thing".** Finding and changing one variation among dozens in a fast table with batch saves is a sharp, demonstrable job. It is the part a Shopify comparison makes most painful for WooCommerce.
- **The way back is part of the product.** Native data, no own tables, hooks only, a per-user switch, and deactivation that restores the standard admin. Together they remove the biggest fear a buyer has about an admin replacement. The idea is clear, the store stays yours, and it builds trust.
- **Craft where nobody looks.** A WooCommerce-experienced developer reviews every code path that saves product data, and every screen gets Playwright tests. That is quality in exactly the place a buyer cannot inspect and would never forgive.

## What would kill it (the top 3, most dangerous first)
1. **Seams with everyone else's code.** The promise is "Shopify-simple", but every store runs other plugins whose meta boxes, tabs and menu items end up under "More settings" or in the full menu. Each time a client clicks into one of those, they fall out of the simple admin and back into the old one, with a jarring change of look. Then there are WooCommerce core updates and WooCommerce's own block-based product editor moving underneath it. One broken save on a variable product, or one admin that looks half-redesigned, kills the agency's trust and the agency's client's trust at once. Seven weeks, with two of them for testing 15 extensions, is thin for the claim "redesigns the whole admin as one product".
2. **No focus.** v1 is a menu, a variations editor, a product editor, a Products list, branding, swatches and bulk edit. Pro adds per-role menus, a login page, emails, white label and settings sync. v1.1 to v1.2 add orders, dashboard, customers and coupons. That is a whole admin platform, not one thing done brilliantly. The positioning statement takes a paragraph, which is the symptom. Spread this thin, every screen ends up "fine" and none is the reason to install.
3. **Two first experiences, designed for neither.** The agency's first five minutes are installing, branding and handing over. The store owner's first five minutes are adding a size. These are different products with different moments. The brief never describes either moment step by step, so the work so far has gone from features out to the user, not from the user's experience back to features.

## The questions I would ask the founder
- Say it in one sentence, without "unlike" and without a list.
- Walk me through a store owner's first five minutes after the agency installs it. What do they see, what do they click, and when do they first think "oh, that's easy"?
- If you could ship only one screen at 1.0, which one? What would you cut to make it perfect?
- What happens, screen by screen, when a client opens a product that uses three popular extensions? How many times do they leave the simple admin?
- What is your plan when WooCommerce's block product editor becomes the default?
- Does the free version alone feel complete and polished, so it earns WordPress.org reviews, or does it feel like a teaser?
- Beyond the plugin, who owns the whole experience: the WordPress.org listing, onboarding, Freemius checkout, the licence email, support? Where are the hand-offs between systems?
- Whether agencies and store owners will pay at these price points is not known yet. That question belongs to /founder-consumer and /founder-cfo, not to this lens.

## If FUND IF: the conditions
1. **Cut 1.0 to the variations editor and Products list**, plus the minimum menu and the way back. Ship branding, swatches and the full product editor only once those two are clearly better than anything else.
2. **Write the experience first.** Before more code, write down the first five minutes for the store owner and the handover moment for the agency. Every 1.0 feature must trace back to one of those two scripts.
3. **Set a seam budget for the beta.** On the 3 to 5 client stores, measure how often users fall back to the classic admin, and record zero data-loss save errors. If the fallbacks are frequent, simplify the scope instead of adding screens.
4. **Get a one-sentence pitch** that a client's store owner repeats back unprompted in beta interviews.
