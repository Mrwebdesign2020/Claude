#!/usr/bin/env bash
# Builds the installable plugin: dist/relaunch-<version>.zip, with one top folder "relaunch/".
# Leaves out the tests. Usage: ./bin/build-zip.sh
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
VERSION="$(sed -n "s/^define( 'RELAUNCH_VERSION', '\(.*\)' );/\1/p" "$ROOT/relaunch/relaunch.php")"
HEADER="$(sed -n 's/^ \* Version: *//p' "$ROOT/relaunch/relaunch.php")"
STABLE="$(sed -n 's/^Stable tag: *//p' "$ROOT/relaunch/readme.txt")"
if [ "$VERSION" != "$HEADER" ] || [ "$VERSION" != "$STABLE" ]; then
  echo "Version mismatch: RELAUNCH_VERSION=$VERSION, header=$HEADER, readme Stable tag=$STABLE" >&2
  exit 1
fi
for f in $(find "$ROOT/relaunch" -name '*.php' -not -path '*/tests/*'); do
  php -l "$f" >/dev/null || { echo "Syntax error in $f" >&2; exit 1; }
done
OUT="$ROOT/dist/relaunch-$VERSION.zip"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT
mkdir -p "$ROOT/dist"
rsync -a --exclude tests --exclude '.*' "$ROOT/relaunch/" "$STAGE/relaunch/"
rm -f "$OUT"
(cd "$STAGE" && zip -qr -X "$OUT" relaunch)
echo "$OUT ($(du -k "$OUT" | cut -f1) KB, $(unzip -l "$OUT" | tail -1 | awk '{print $2}') files)"
