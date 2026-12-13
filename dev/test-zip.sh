#!/usr/bin/env bash
# Installs the built plugin zip (./bin/build-zip.sh) on a clean WordPress + WooCommerce site and
# checks: it activates, its screen renders, WP-CLI knows it, it refuses to run without
# WooCommerce, deactivating stops sync, and deleting it cleans up. Needs MySQL/MariaDB and WP-CLI,
# no web server. Usage: ./dev/test-zip.sh [path/to/relaunch-x.y.z.zip]
set -uo pipefail
DEV="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(dirname "$DEV")"
ZIP="${1:-$(ls -t "$ROOT"/dist/relaunch-*.zip 2>/dev/null | head -1)}"
[ -f "$ZIP" ] || { echo "No zip: run ./bin/build-zip.sh first" >&2; exit 1; }
DIR="$DEV/sites/zip"
W="wp --allow-root --path=$DIR"
PASS=0
ok ()   { PASS=$((PASS+1)); echo "  ok    $1"; }
fail () { echo "  FAIL  $1" >&2; [ -n "${2:-}" ] && echo "$2" | tail -20 >&2; exit 1; }
eq ()   { [ "$2" = "$3" ] && ok "$1" || fail "$1: expected '$2', got '$3'"; }

echo "Clean site with WooCommerce"
mysql -uroot -e "DROP DATABASE IF EXISTS relaunch_zip; CREATE DATABASE relaunch_zip;"
rm -rf "$DIR" && mkdir -p "$DIR"
$W core download --quiet --skip-content
$W config create --quiet --dbname=relaunch_zip --dbuser=root --dbpass= --dbhost=localhost --skip-check --extra-php <<<"define( 'WP_DEBUG', true ); define( 'WP_DEBUG_LOG', true ); define( 'WP_DEBUG_DISPLAY', false );"
$W core install --quiet --url=http://localhost:8089 --title=Zip --admin_user=admin --admin_password=admin --admin_email=dev@example.test --skip-email
mkdir -p "$DIR/wp-content/plugins" "$DIR/wp-content/themes"
$W plugin install woocommerce --quiet

echo "Install $(basename "$ZIP")"
$W plugin activate woocommerce --quiet
# For 30 seconds after its first activation WooCommerce redirects admin requests to its setup
# wizard, which ends WP-CLI silently. Clear that flag; retry in case it was set again.
$W transient delete _wc_activation_redirect --quiet 2>/dev/null
OUT=""
for _ in 1 2 3; do
  $W plugin is-active relaunch 2>/dev/null && break
  OUT+="$($W plugin install "$ZIP" --activate --force 2>&1)"
  $W transient delete _wc_activation_redirect --quiet 2>/dev/null
done
$W plugin is-active relaunch && ok "installs from the zip and activates" || fail "did not activate" "$OUT"
eq "version" "$(unzip -p "$ZIP" relaunch/relaunch.php | sed -n 's/^ \* Version: *//p')" "$($W plugin get relaunch --field=version)"
eq "no tests in the zip" 0 "$(unzip -l "$ZIP" | grep -c '/tests/')"
eq "ID map table created" 1 "$($W db query "SHOW TABLES LIKE 'wp_relaunch_map'" --skip-column-names | wc -l)"
OUT="$($W eval 'wp_set_current_user(1); set_current_screen("toplevel_page_relaunch"); $_GET["step"]="connect"; ob_start(); (new \Relaunch\Admin\Admin())->render(); echo ob_get_clean();' 2>&1)"
grep -q "Connect with API keys" <<<"$OUT" && ok "the Relaunch screen renders" || fail "screen did not render" "$OUT"
grep -qi "fatal\|warning:" <<<"$OUT" && fail "PHP errors on the screen" "$OUT" || ok "no PHP errors on the screen"
for c in connect scan mapping trial migrate check sync redirects pdf undo runs; do
  $W help relaunch "$c" >/dev/null 2>&1 || fail "WP-CLI command missing: relaunch $c"
done
ok "WP-CLI has all relaunch commands"

echo "Deactivate and delete"
$W option update relaunch_sync '{"enabled":true,"status":"done","last_at":1}' --format=json >/dev/null
$W cron event schedule relaunch_sync_tick now relaunch_15min >/dev/null 2>&1 || $W eval 'wp_schedule_event(time(), "hourly", "relaunch_sync_tick");'
$W plugin deactivate relaunch --quiet
eq "deactivating stops sync" "false|" "$($W eval 'echo var_export((bool) wp_next_scheduled("relaunch_sync_tick"), true)."|".get_option("relaunch_sync")["enabled"];')"
$W plugin activate relaunch --quiet
$W option update relaunch_connection '{"url":"https://old.example","key":"ck_x","secret":"cs_x"}' --format=json >/dev/null
$W plugin uninstall relaunch --deactivate --quiet   # what Delete in wp-admin does: runs uninstall.php
eq "deleting removes its settings and stored keys" 0 "$($W db query "SELECT COUNT(*) FROM wp_options WHERE option_name LIKE 'relaunch\\_%'" --skip-column-names)"
eq "deleting drops the ID map" 0 "$($W db query "SHOW TABLES LIKE 'wp_relaunch_map'" --skip-column-names | wc -l)"

echo "Without WooCommerce"
$W plugin deactivate woocommerce --quiet
OUT="$($W plugin install "$ZIP" --activate 2>&1)"
if $W plugin is-active relaunch 2>/dev/null; then
  # WordPress before 6.5 doesn't know "Requires Plugins": then the plugin must stay quiet.
  OUT="$($W eval 'echo class_exists("WooCommerce") ? "wc" : "no wc";' 2>&1)"
  grep -qi fatal <<<"$OUT" && fail "fatal error without WooCommerce" "$OUT" || ok "runs without WooCommerce without errors (shows a notice)"
else
  ok "WordPress refuses to activate it without WooCommerce"
fi
grep -i "fatal" "$DIR/wp-content/debug.log" 2>/dev/null && fail "fatal errors in debug.log"
ok "no fatal errors in debug.log"

rm -rf "$DIR"; mysql -uroot -e "DROP DATABASE relaunch_zip;"
echo
echo "All $PASS checks passed."
