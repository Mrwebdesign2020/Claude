# Spec: dashboard widgets and the agency help card

Status: draft for review. Nothing is built yet. Decisions marked **Open** need an answer before building.

Sources: the onboarding plan (`web/onboarding-plan.md`, gap table and decision 6) and screen 07 "Client preview" in the Figma onboarding prototype. Screen 07 shows the card as "Need help?" with "Questions about your shop? Contact your web agency, we usually reply within a few hours." under the recent orders.

## The problem

A client who logs in as Shop manager or Editor still lands on a dashboard full of WordPress and plugin boxes: Site Health, WordPress Events and News, Quick Draft, At a Glance, Activity, WooCommerce setup and status, and whatever other plugins add. The menu is simplified, but the first screen isn't. When something goes wrong, nothing tells the client who to ask.

## What we build

1. **Dashboard widgets per role.** The agency chooses which dashboard boxes each simplified role sees, the same way it already chooses menu items per role.
2. **The help card.** A "Need help?" box on the dashboard of simplified roles, with the agency's contact details.

Out of scope: building new data widgets (sales, stock and orders are already on the store overview), changing the store overview itself, and drag-and-drop widget layout.

## Part 1: dashboard widgets per role

### Who it applies to

Only roles that have a simplified menu profile (`sawc_menu.profiles`), and never users in `exempt_users`. Everyone else keeps the normal dashboard. Administrators stay untouched on the client path. On the own-shop path the administrator role has a profile, so it applies to the admin too.

### Which widgets can be hidden

The list holds every box registered on the dashboard, grouped:

| Group | Widgets (id) |
|---|---|
| WordPress | Welcome panel, At a Glance (`dashboard_right_now`), Activity (`dashboard_activity`), Quick Draft (`dashboard_quick_press`), WordPress Events and News (`dashboard_primary`), Site Health Status (`dashboard_site_health`) |
| WooCommerce | WooCommerce Status (`woocommerce_dashboard_status`), Recent Reviews (`woocommerce_dashboard_recent_reviews`), WooCommerce Setup (`wc_admin_dashboard_setup`) |
| Other plugins | Whatever else is registered, by its title |

Not in the list: Simplified Admin's own boxes. The setup checklist only shows to administrators. The help card has its own setting (Part 2). The store overview isn't a widget: it sits above the widgets.

**How other plugins' widgets are found.** WordPress only registers dashboard widgets while the dashboard loads, so there is no way to list them in advance. Same approach as the menu catalog: when an administrator who sees the full dashboard opens it, the plugin records each widget's id, title and group in an option (`sawc_dashboard_catalog`). Until an administrator has opened the dashboard once, the settings show the known WordPress and WooCommerce widgets with a note: "Open the Dashboard once to list widgets from other plugins."

### Defaults

When a role gets a simplified profile, its hidden widgets follow its preset:

| Preset | Shown by default | Hidden by default |
|---|---|---|
| Shop manager | none | all WordPress and WooCommerce widgets |
| Minimal | none | all WordPress and WooCommerce widgets |
| Content editor | Activity, Quick Draft | everything else |
| Custom | same as Shop manager | |

**Open 1:** should widgets from other plugins be hidden by default for simplified roles? My recommendation: yes. It matches the promise of a clean admin, and the agency sees each one in the list and can turn it back on. The risk is a client missing a box they used, such as a booking or forms plugin's summary. That's why the list names them.

### Where the agency sets it

**Open 2:** a new "Dashboard" tab in Settings › Simplified Admin, or a card on the Menu tab. My recommendation: a card on the Menu tab, under each role's menu items. The menu and the dashboard are both "what this role sees", and it keeps the settings in one place. It has the same per-role layout as the menu items: a list of the role's widgets with a checkbox each, grouped as above.

The existing preview links (Preview the Shop manager menu) also show that role's dashboard, so the agency can check the result.

### How hiding works

- Late on `wp_dashboard_setup` (priority 9999), the plugin removes the hidden widgets for the current user's simplified roles with `remove_meta_box()`. Hidden widgets disappear from Screen Options too, so the client can't turn them back on.
- If a user has several simplified roles, a widget shows when any of their roles shows it. Same rule as menu items.
- The welcome panel is removed with `remove_action( 'welcome_panel', 'wp_welcome_panel' )`.
- While previewing a role, the previewed role's choices apply.
- WordPress's own permission checks still apply: hiding never shows a widget to someone who couldn't see it before.

### Wizard, reset and clean-up

- Done screen: the next steps get "Choose dashboard widgets", linking to the setting. The wizard itself gets no new step, so it stays at about two minutes.
- "Reset menus and branding" also resets the widget choices. Uninstall deletes the new options.

## Part 2: the help card

### What it shows

A dashboard box titled "Need help?":

- the agency logo, if one is set in Branding (optional);
- a message, by default "Questions about your shop? Contact {agency name}." The agency can edit it. Screen 07 adds "we usually reply within a few hours", but that's a promise the agency has to make itself, so it isn't in the default text;
- up to three contact lines: email (mailto link), phone (tel link), and one link with its own label, for example "Open a support ticket" or "WhatsApp us".

The card only appears once a name and at least one contact detail are filled in.

### Who sees it

Users with a simplified role, as in Part 1. Administrators see it only while previewing a role, so the agency can check it. It's placed as the first box in the right-hand column, so it sits next to the store overview without pushing the store figures down.

### Where the agency sets it

A "Help card" section on the Branding tab, with a live preview of the card: an on/off switch, agency name, message, email, phone, link label and link URL, and "Show the agency logo". It belongs on the Branding tab because it's white-label agency content, like the logo and colours.

**Open 3:** should the help card also be offered in the wizard's Branding step? My recommendation: no. Keep the wizard short and add "Add your contact details to the help card" to the Done screen's next steps instead.

**Open 4:** is the help card part of the free plugin or a paid (agency) feature? This decides whether it needs a licence check. The spec doesn't assume either.

### Data and safety

- Stored in a new option `sawc_dashboard`: `{ hidden: { <role>: [widget ids] }, help: { enabled, name, message, email, phone, link_label, link_url, logo } }`.
- Email is validated with `is_email()`, the link must be `http`/`https`, the phone number is kept as typed and its `tel:` link uses digits and a leading + only. All output is escaped. The message is plain text, with no HTML.
- The default message is translatable. Text the agency types is shown as typed.
- The plugin sends nothing anywhere: the card only links out.

### Website demo

**Open 5:** should the demo's Shop manager dashboard show a sample help card? This could use a made-up agency such as "Northwind Studio" with example.com contact details, labelled as sample content. It shows the feature without inventing anything real. My recommendation: yes.

## Build order

1. Widget catalog, per-role hiding and defaults, with PHPUnit tests for the pure parts (defaults per preset, merging several roles, cleaning stored values).
2. The setting in the admin, with the preview links checked in Playground.
3. The help card: setting, preview, dashboard box.
4. Wiring: Done screen next steps, reset, uninstall, readme FAQ, accessibility check (axe, keyboard, RTL), demo (if Open 5 is yes).

## Acceptance checks

- A Shop manager on a fresh simplified setup sees the store overview and the help card (once filled in), and none of the WordPress or WooCommerce boxes.
- A widget from a test plugin shows up in the list after an administrator opens the dashboard, and hiding it works for the chosen role only.
- Screen Options doesn't offer hidden widgets.
- Previewing a role shows exactly that role's dashboard.
- Administrators and exempt users keep the full dashboard.
- Reset brings back WordPress's default dashboard for every role.
- axe reports no issues on the setting and the card, in LTR and RTL.
