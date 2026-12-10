# Handleiding zakelijke klanten – Veralio

Voor: het team van Veralio. Stand: 10 december 2026.

Deze handleiding legt uit hoe je een zakelijke klant in Shopify aanmaakt, de juiste prijsgroep koppelt en hoe de klant daarna bestelt. Alles gebeurt in de Shopify-admin (admin.shopify.com).

## Hoe het is ingericht

- **Prijsgroepen** (catalogi onder *Producten → Catalogi*):
  - Zakelijk groep A: 10% korting
  - Zakelijk groep B: 20% korting
  - Zakelijk groep C: 30% korting

  Dit zijn voorlopige percentages. Pas ze aan zodra de definitieve kortingen bekend zijn (zie hieronder).
- **Bedrijven** (onder *Klanten → Bedrijven*). Er staan twee testbedrijven: "Testbedrijf Veralio (intern)" en "Testbedrijf BE (intern)". Gebruik die om te testen, niet voor echte klanten.
- **Publieke pagina:** /pages/zakelijk ("Zakelijk bestellen"). Daarop lezen klanten hoe ze een account aanvragen. De pagina staat nog **verborgen** (zie de laatste sectie).

## 1. Een aanvraag ontvangen

Een bedrijf vraagt een account aan via info@veralio.nl. Controleer of je dit hebt:

- bedrijfsnaam en vestigingsadres
- KvK-nummer
- btw-nummer (voor Belgische bedrijven: het Belgische ondernemingsnummer)
- naam, e-mailadres en telefoonnummer van de contactpersoon of contactpersonen

Controleer het KvK-nummer in het KvK-handelsregister en het btw-nummer via de VIES-check van de EU.

## 2. Het bedrijf aanmaken

1. Ga naar **Klanten → Bedrijven → Bedrijf toevoegen**.
2. Vul de bedrijfsnaam in. Zet het KvK-nummer in het veld *Bedrijfs-ID* (extern ID).
3. Vul onder **Locatie** het vestigingsadres in als verzend- en factuuradres.
4. Vul onder **Belastinginstellingen** het btw-nummer in.
5. Kies bij **Catalogi** de prijsgroep: *Zakelijk groep A*, *B* of *C*.
6. Kies bij **Betaalvoorwaarden** wat jullie hebben afgesproken. Standaard is direct betalen bij het afrekenen.
7. Klik op **Opslaan**.

## 3. Contactpersonen toevoegen en uitnodigen

1. Open het bedrijf en klik op **Klant toevoegen** onder *Klanten*.
2. Vul de naam en het e-mailadres in. Bestaat de klant al in Shopify, kies dan de bestaande klant.
3. Geef de rol **Inkoper** (mag bestellen) of **Beheerder van locatie** (mag ook andere klanten van die locatie beheren).
4. Open de klant en klik op **Uitnodiging voor account verzenden**. De klant krijgt een e-mail en logt daarna in met een eenmalige code naar zijn e-mailadres. Er is geen wachtwoord nodig.

Wil een bedrijf meerdere collega's laten bestellen? Herhaal stap 1 tot en met 4 voor iedere collega.

## 4. Zo bestelt de klant

1. De klant logt in via **Account** rechtsboven in de winkel.
2. Heeft de klant meerdere locaties, dan kiest hij er een.
3. De klant ziet de prijzen van zijn prijsgroep in de winkel en bestelt zoals gewoonlijk.

> **Let op:** de aanpassing waardoor de configurator ook zakelijke prijzen toont, staat nu in het concept-thema "Veralio – zakelijke prijzen (concept)", nog niet in het live thema. Totdat die aanpassing live staat, rekent de configurator met particuliere prijzen. Test dit met een testbedrijf voordat je echte zakelijke klanten uitnodigt.

## 5. Btw

- **Nederlandse bedrijven:** de factuur bevat 21% btw. Het bedrijf kan die zelf als voorbelasting terugvragen.
- **Bedrijven in een ander EU-land (bijvoorbeeld België) met een geldig btw-nummer:** de btw kan worden verlegd. Zet hiervoor in de belastinginstellingen van het bedrijf de optie **Btw-vrijstelling op basis van btw-nummer** aan, of **Btw innen** uit. Overleg bij twijfel met jullie boekhouder.
- Controleer na de eerste bestelling van een nieuw bedrijf of de factuur klopt.

## 6. Prijsgroepen aanpassen

1. Ga naar **Producten → Catalogi** en open bijvoorbeeld *Zakelijk groep A*.
2. Pas bij **Prijsaanpassing** het kortingspercentage aan en sla op.
3. Wil je voor een bepaald product een vaste prijs, stel die dan in onder **Productprijzen** in dezelfde catalogus.

Wil je een bedrijf in een andere groep zetten? Open het bedrijf, ga naar *Locatie → Catalogi* en wissel de catalogus.

## 7. De pagina "Zakelijk bestellen" live zetten

De pagina staat klaar maar is verborgen. Zet haar pas live als het thema is gepubliceerd en de zakelijke prijzen in de configurator werken:

1. Ga naar **Online winkel → Pagina's → Zakelijk bestellen**.
2. Zet de zichtbaarheid op **Zichtbaar** en sla op.
3. Voeg de pagina toe aan het menu via **Online winkel → Navigatie**, bijvoorbeeld in het footermenu *Service*.

## Veelgestelde vragen van het team

**De klant ziet geen zakelijke prijzen.** Controleer drie dingen: is de klant ingelogd, is hij gekoppeld aan het bedrijf, en heeft de locatie een catalogus?

**De klant krijgt de inlogmail niet.** Laat hem in zijn spam kijken. Stuur daarna de uitnodiging opnieuw vanuit de klantpagina.

**Kan een particulier zakelijke prijzen zien?** Nee. Alleen klanten die aan een bedrijf zijn gekoppeld, zien de prijzen van de catalogus.
