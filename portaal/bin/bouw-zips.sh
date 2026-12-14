#!/usr/bin/env bash
# Bouwt de uploadbare zips voor WordPress (Plugins/Thema's → Uploaden).
# Gebruik: portaal/bin/bouw-zips.sh  →  portaal/dist/mrw-portaal.zip en mrw-portaal-theme.zip
set -euo pipefail
cd "$(dirname "$0")/.."
rm -rf dist && mkdir -p dist/tmp
cp -r plugin/mrw-portaal dist/tmp/mrw-portaal
rm -rf dist/tmp/mrw-portaal/{tests,vendor,.phpunit.cache,composer.json,composer.lock,phpunit.xml.dist,.gitignore}
cp -r theme/mrw-portaal-theme dist/tmp/mrw-portaal-theme
(cd dist/tmp && zip -qr ../mrw-portaal.zip mrw-portaal && zip -qr ../mrw-portaal-theme.zip mrw-portaal-theme)
rm -rf dist/tmp
for f in $(find plugin theme -name '*.php' -not -path '*/vendor/*'); do php -l "$f" >/dev/null; done
ls -lh dist
