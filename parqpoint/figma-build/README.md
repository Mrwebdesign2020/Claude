# Figma-build Parq Point (NL-pagina's)

Figma: https://www.figma.com/design/Z5PCfK8TNXAGE4Z2ZQy0OQ

- `extract2.py`: haalt content uit de live NL-pagina's (sitemap) naar JSON.
- `tospec.py` + `special.py`: zetten content om naar sectiespecificaties per pagina (`pagina-specs.json`).
- `lib.js`: Figma Plugin API-bouwer. Draait per pagina in `use_figma`. Gebruikt de componenten, variabelen en tekststijlen uit het bestand.

Figma-pagina's: Homepage, Locaties (5), Diensten (12), Info (5), Juridisch (3).
