# T-1024 · Parq Point · "annuleringspakket werkt niet"

**Melding (klant):** een klant kan het aanvullende annuleringspakket kiezen, maar betaalt er niet voor. Er is al een boeking geweest met het pakket gekozen en niet betaald.

## Oorzaak

Plugin `wp-content/plugins/mrw-parkingpro` (eigen plugin):

1. **Server (`includes/request-handler.php`, `createReservation`)**: het gekozen pakket gaat alleen als tekst mee in `customerRemarks`. De prijs komt nooit in het bedrag terecht: Mollie krijgt `totalAmountWithTax` van ParkingPro (alleen parkeren + extra opties).
2. **Frontend (`public/js/mrwpp.js`)**: de prijsberekening zoekt naar `input#cancellation_fee` / `name="cancellation_fee"`, een oud veld dat niet meer bestaat. Het formulier gebruikt `name="cancellation_policy"`. De kostenregel stond ook uitgecommentarieerd. De klant ziet het pakket dus nooit in het totaal.
3. **Template (`public/pp-booking-form.php`)**: de radio-knoppen hebben geen prijs die de JS kan uitlezen.

## Fix (`mrw-parkingpro-annuleringspakket.patch`)

- `PP_CancellationPolicy::getSelectedPolicy()` zoekt het gekozen pakket op aan de serverkant. **De prijs komt altijd uit de server, nooit uit de browser.** Bij een onbekende waarde wordt de boeking geweigerd.
- `createReservation`: de pakketprijs wordt opgeteld bij het **Mollie-bedrag** en bij het `amount` in de response (gebruikt voor GA-tracking). Het pakket en de prijs gaan mee in de Mollie-metadata. De opmerking in ParkingPro wordt bijvoorbeeld `Annuleringspakket: 3e pakket (€ 7,99, online betaald)`, of bij betalen bij aankomst `… NOG TE BETALEN bij aankomst`.
- Mollie-bedrag nu met `number_format(…, 2, '.', '')`. Het oude `number_format($x, 2)` gaf `1,234.00` boven € 1000, en dat weigert Mollie.
- Template: `data-price` op elke radio-knop.
- JS: luistert nu naar `cancellation_policy`, toont de regel "Annuleringspakket (…)" en telt die mee in het totaal, ook in de bevestigingspopup en als er een actiecode is gebruikt. De oude hardcoded `+ 6.95` is weg.

## Getest

- PHP `php -l` en JS-syntax: OK.
- Live reserveringspagina met de gepatchte JS (via browser-interceptie, geen boeking gemaakt): Standaard → € 180,00, Volgende pakket → € 184,99, 3e pakket → € 187,99. De ongepatchte JS blijft op € 180,00 staan.
- **Niet getest:** een echte boeking met Mollie-betaling. Dat kon niet vanuit hier (geen schrijftoegang tot de site, ParkingPro-API niet bereikbaar). Doe na deploy één testboeking met een pakket.

## Deploy

### Nu: WPCode-snippet #2291 (staat al op de site, uitgeschakeld)

`wpcode-snippet.php` doet hetzelfde als de patch, maar zonder de plugin aan te passen:
- het Mollie-verzoek en de ParkingPro-opmerking worden tijdens de boeking aangepast (filter `http_request_args`);
- de site laadt een gecorrigeerde `mrwpp.js`, die de snippet live opbouwt uit het originele pluginbestand. Past dat bestand later niet meer, dan valt hij vanzelf terug op het origineel.

Aanzetten: wp-admin → Code Snippets → "T-1024 Annuleringspakket meerekenen in betaling" → Active. Daarna de cache legen (WP Rocket + SiteGround).

**Let op:** zet de snippet uit zodra de patch hieronder in de plugin staat, anders wordt het pakket dubbel gerekend.

### Later: patch in de plugin zelf

Toepassen vanuit de WordPress-root:

```bash
patch -p1 --dry-run < mrw-parkingpro-annuleringspakket.patch && patch -p1 < mrw-parkingpro-annuleringspakket.patch
```

De patch is gemaakt op basis van de bestanden zoals WPVibe ze teruggaf. Als hij op witruimte struikelt, gebruik dan `patch -p1 -l` (witruimte negeren).

Verhoog daarna de `ver=` van `mrwpp.js` (of leeg de cache), zodat bezoekers de nieuwe JS krijgen.

## Open punten / keuzes

- **Het ParkingPro-totaal (`totalAmountWithTax`) is bewust niet aangepast.** ParkingPro rekent zelf via `priceCalculationId`. Een afwijkend totaal kan boekingen laten mislukken. Daardoor is in ParkingPro het betaalde bedrag na de webhook (`updateBookingPayment`) € 4,99 / € 7,99 hoger dan het reserveringstotaal. **Nettere oplossing:** de pakketten als *reservation option* in ParkingPro aanmaken en via `appliedOptions` meesturen, net als de extra diensten. Dan klopt alles in één systeem.
- **Betalen bij aankomst:** het pakket wordt dan niet online geïnd. Het staat alleen als "NOG TE BETALEN" in de opmerking.
- **Bevestigingsmails** (`email-handler.php`) tonen waarschijnlijk het ParkingPro-totaal, dus zonder pakket. Nog niet nagelopen.
- **"Volgende pakket" belooft een automatische kortingscode** voor de volgende reservering. Dat is nergens gebouwd. De klant vraagt ook om "verdere actie over dit verdienmodel", dus dat is een apart vervolgticket.
- De boeking die al zonder betaling is gedaan, moet handmatig worden nagebeld/nagefactureerd.
