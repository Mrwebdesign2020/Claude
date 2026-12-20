# Parq Point: open tickets (20-12-2026)

Bron: ochtendbriefing van het portaal. Er staan twee open tickets voor Parq Point, allebei in kolom "Nieuw" en nog niet toegewezen.

| Ticket | Titel | Type | AI-prio | Status |
|---|---|---|---|---|
| T-1018 | Locatie naam | vraag | P3 | Concept-antwoord klaar (hieronder) |
| T-1017 | Cruise tracker | wijziging | P4 | Patch klaar, ParkingPro-veld nog bevestigen |

Contract: "WAAS + online marketing", 0 uur per maand. T-1017 is nieuwe functionaliteit, dus eerst afstemmen of dit als meerwerk wordt gefactureerd.

---

## T-1018: Locatie naam

**Vraag klant:** "Hoe kan ik de locatie naam aanpassen? Zie bijlage."

Ik kon de bijlage niet openen (de portaalkoppeling geeft geen toegang tot bijlagen). Het antwoord hieronder dekt daarom beide namen die op de site staan.

**Waar de namen vandaan komen** (plugin `mrw-parkingpro`):

- **Locatienaam** (bijv. "Cruise Port Rotterdam"): de naam van de *airport* in ParkingPro (`airports`-endpoint). Wordt gebruikt in de keuzelijst op de homepage en onder elke dienst op `/reservering/`. Op de site **2 uur gecachet** (transient `pp_airport_location`).
- **Dienstnaam** (bijv. "High Seas Shuttle", "High Seas Valet", "High Seas Watertaxi"): de naam van de *locatie* in ParkingPro. De site haalt "Parq Point" weg uit de naam. Wordt bij elke zoekopdracht live opgehaald, dus geen cache.
- De omschrijving onder een dienst komt wel uit WordPress (JetEngine-optiepagina "Instellingen voor e-mailmeldingen" → Introductiebericht), maar die bevat niet de naam.

Een naam aanpassen in de site-code is dus niet nodig. Dat gebeurt in ParkingPro.

**Concept-antwoord aan klant:**

> Hoi,
>
> De namen op de reserveringspagina komen rechtstreeks uit ParkingPro, dus je past ze daar aan:
>
> - De **locatienaam** (bijvoorbeeld "Cruise Port Rotterdam") is de naam van de locatie/airport in ParkingPro. Na een wijziging zie je de nieuwe naam binnen maximaal 2 uur op de website.
> - De **naam van een dienst** (bijvoorbeeld "High Seas Shuttle") is de naam van die parkeerlocatie in ParkingPro. Die wijziging is meteen zichtbaar. "Parq Point" aan het begin van de naam laat de website automatisch weg.
>
> Lukt het niet, of wil je dat de naam alleen op de website anders is dan in ParkingPro? Laat dan even weten welke naam je precies bedoelt en hoe die moet worden, dan regelen wij het.
>
> Groet,
> Mr. Webdesign

---

## T-1017: Cruise tracker

**Vraag klant:** bij airport vragen we het vluchtnummer, bij cruise kan ParkingPro ook met een schipnaam tracken. Kunnen jullie dit koppelen?

**Huidige situatie:** het reserveringsformulier vraagt altijd "Vertrekvluchtnummer" en "Aankomstvluchtnummer" (`departureFlightNumber` / `arrivalFlightNumber`), ook bij Cruise Port Rotterdam (`iataCode=CPR`), waar dat geen zin heeft.

**Patch:** [`T-1017-cruise-tracker/mrw-parkingpro-cruiseschip.patch`](T-1017-cruise-tracker/mrw-parkingpro-cruiseschip.patch), voor de plugin `wp-content/plugins/mrw-parkingpro` (toepassen met `patch -p1` vanuit de pluginmap).

- `PP_RequestHandler::isCruiseLocation()`: herkent `CPR`, en als vangnet elke locatie met "Cruise" in de ParkingPro-naam.
- Formulier: bij een cruiselocatie staat het veld **"Naam cruiseschip"** in plaats van de twee vluchtnummervelden. Het overzicht in de bevestigingspopup toont "Cruiseschip". Voor vliegvelden verandert er niets.
- Reservering: de schipnaam gaat als `Cruiseschip: <naam>` vooraan in `customerRemarks`, en zit daarmee ook in de PUT na een online betaling. Als de constante `PP_CRUISE_SHIP_FIELD` bestaat, wordt de naam ook in dat ParkingPro-veld gezet.
- De JS hoeft niet te veranderen: `mrwpp.js` stuurt alle formuliervelden al mee.

**Getest:** beide hunks passen schoon op de huidige bron, en de nieuwe PHP-logica is los getest (CPR/cpr/naam met "Cruise" → ja, vliegveld/leeg → nee; opmerkingen samenvoegen met extra diensten; invoer opschonen; veld met de constante). Nog niet getest: een echte boeking op de site.

**Nog open voordat dit live kan:**

1. **ParkingPro-veldnaam voor de schipnaam bevestigen.** De Swagger-documentatie (`api.parkingpro.nl/swagger`) zit achter een login en in de logs staat geen volledig reserveringsobject. Zodra de veldnaam bekend is: `define( 'PP_CRUISE_SHIP_FIELD', '<veldnaam>' );` in `wp-config.php`. Tot die tijd staat de naam in de klantopmerking, die het team in ParkingPro ziet, maar dan zonder automatische tracking.
2. **Uitrollen:** WPVibe heeft alleen leestoegang tot `wp-content`. De patch moet via SFTP/de hosting worden geplaatst. Eerst een backup maken, dan een testboeking met "pay on arrival" op CPR.
3. **Meerwerk:** contract zonder uren, dus vooraf met de klant afstemmen.
4. Eventueel ook de schipnaam in de bevestigingsmail (`includes/email-handler.php`). Die heb ik nog niet bekeken.

**Concept-antwoord aan klant:**

> Hoi,
>
> Goed idee. We hebben de aanpassing voorbereid: bij Cruise Port Rotterdam vraagt het formulier straks de naam van het cruiseschip in plaats van de vluchtnummers, en die naam gaat mee naar ParkingPro.
>
> Om de automatische tracking in ParkingPro te laten werken, moeten we weten in welk veld ParkingPro de schipnaam verwacht. Weet jij waar je dit in ParkingPro instelt, of heb je een contactpersoon bij ParkingPro voor wie we de vraag kunnen neerleggen?
>
> Omdat dit een nieuwe functie is, valt het buiten je huidige contract. We sturen je even een korte inschatting.
>
> Groet,
> Mr. Webdesign
