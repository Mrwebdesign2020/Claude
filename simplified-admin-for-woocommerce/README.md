# Simplified Admin for WooCommerce: patch op 0.11.2

Aangepaste bestanden. Zet ze over de bestaande plugin, met dezelfde paden:

| Bestand | Wijziging |
|---|---|
| `includes/Orders/OrderEditor.php` | `printUrl` is vervangen door `printLinks`: Invoice en Packing slip uit PDF Invoices & Packing Slips. Alleen ingeschakelde documenttypes komen erin. Nieuwe filter `sawc_order_print_links`. De bestaande filter `sawc_order_print_url` werkt nog en stuurt de pakbonlink. |
| `build/order.js` | De knop "Print" is een menu (Invoice, Packing slip) in dezelfde stijl als "Order actions". Is er maar één document, dan wordt het één knop. Zonder documenten is er geen knop. |
| `build/order.asset.php` | Nieuwe versie-hash, zodat browsers de nieuwe `order.js` laden. |
| `includes/Orders/OrderList.php` | Kolombreedtes in het orderoverzicht (inline CSS na `order-list.css`). Tooltip op de knop "Complete". |

## Kolommen in het orderoverzicht

WordPress geeft lijsttabellen `table-layout: fixed` en `word-wrap: break-word`. De vaste
breedtes van onze kolommen moesten daardoor samen met de kolommen van andere plugins
(Invoice Number, Barcode) in de breedte passen. Rond 1100 px braken Order, Status en Items
letter voor letter af. Nu:

- `table-layout: auto`: Date, Status, Items, Total en de knoppen zijn even breed als hun inhoud en breken niet af.
- Het ordernummer blijft heel. De klantnaam, Ship to en Origin breken alleen tussen woorden af.
- Kolommen van andere plugins blijven compact (max. 9em, afbeeldingen/barcodes schalen mee), ongeacht hun eigen breedte.
- Onder 1280 px: de datum mag over twee regels, de cellen krijgen minder padding en bij "Complete" staat alleen ✓ (de tekst blijft voor schermlezers en als tooltip).
- Past het echt niet, dan scrollt de tabel horizontaal in plaats van kolommen in te drukken.

Getest met een nagebouwde tabel met Invoice Number en Barcode: op 1100, 1280 en 1440 px past alles zonder scrollen.

Let op: de `src/` van de plugin stond niet op de server. `build/order.js` is daarom direct
in de gebouwde code aangepast. Neem dezelfde wijziging over in de bron (de `Print`-component
naast `OrderActions` in de header van het orderscherm), anders overschrijft de volgende
build hem. Verhoog ook het versienummer in de pluginheader.
