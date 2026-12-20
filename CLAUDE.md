# Werkafspraken

## Pas "klaar" zeggen als het getest is

Bij elke wijziging aan een klantsite (thema, content, menu's, redirects):

1. **Eerst reproduceren.** Laat het probleem zelf zien voordat je iets aanpast (HTTP-status, screenshot of de foute link).
2. **Na de wijziging testen op de preview:**
   - Haal elke gewijzigde pagina op en controleer alle interne links erop. Alles wat geen 200 geeft, meld je (redirects 301/302 alleen als ze bedoeld zijn).
   - Klikpaden die de klant noemt, test je met een headless browser (Playwright staat klaar). Voorbeeld: "klik op een projectkaart en kom uit op het projecttemplate, niet op een productpagina".
   - Maak screenshots op desktop en mobiel van elke pagina die je hebt aangeraakt, en loop ze per sectie na.
3. **Rapporteer per punt:** wat je hebt getest, de uitkomst en het bewijs. Wat je niet kon testen, markeer je als **niet geverifieerd**. "Klaar" betekent getest.
4. **Live = alleen met akkoord.** Werk op het werkthema; publiceren of wijzigingen die direct live zichtbaar zijn (pagina-handles, menu's van het live thema) eerst melden.

## Shopify (Head-Boards)

- Status en ID's van lopend werk: `head-boards/STATUS-ronde-1.md`.
- Preview zonder login: `https://hoofdbord.myshopify.com/<pad>?preview_theme_id=<thema-id>`; bewaar cookies (`curl -c/-b`).
- Thema-bestanden lezen/wijzigen via `theme_bash`, screenshots via `theme_screenshot`, opslaan via `theme_commit`. Winkeldata (menu's, pagina's, blogposts) via GraphQL, nooit in thema-code nabootsen.
