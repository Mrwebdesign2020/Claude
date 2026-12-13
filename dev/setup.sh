#!/usr/bin/env bash
# Builds two local test stores without Docker:
#   old  http://localhost:8081  WordPress 6.2 + WooCommerce 7.9, legacy order storage, messy seeded data
#   new  http://localhost:8082  latest WordPress + WooCommerce (HPOS), Relaunch plugin active
# Needs: PHP 8.x with mysqli, a running MySQL/MariaDB (root without password), WP-CLI.
set -euo pipefail
trap 'echo "setup failed at line $LINENO: $BASH_COMMAND" >&2' ERR
DEV="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(dirname "$DEV")"
SITES="$DEV/sites"
WP="wp --allow-root --quiet"
mkdir -p "$SITES"

make_site () { # name port wp_version
  local name=$1 port=$2 ver=$3 dir="$SITES/$1"
  mysql -uroot -e "DROP DATABASE IF EXISTS relaunch_$name; CREATE DATABASE relaunch_$name;"
  rm -rf "$dir" && mkdir -p "$dir"
  $WP core download --path="$dir" --version="$ver" --skip-content
  $WP config create --path="$dir" --dbname="relaunch_$name" --dbuser=root --dbpass= --dbhost=localhost --skip-check \
    --extra-php <<PHP
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
define( 'WP_ENVIRONMENT_TYPE', 'local' );
PHP
  $WP core install --path="$dir" --url="http://localhost:$port" --title="$4" --admin_user=admin --admin_password=admin --admin_email=dev@example.test --skip-email
  $WP rewrite structure '/%postname%/' --path="$dir"
  mkdir -p "$dir/wp-content/plugins" "$dir/wp-content/themes"
  $WP theme install twentytwentythree --activate --path="$dir" || true
}

echo "== old store"
make_site old 8081 6.2.4 "Bakkerij van Dam (old)"
$WP plugin install woocommerce --version=7.9.0 --activate --path="$SITES/old"
$WP option update woocommerce_custom_orders_table_enabled no --path="$SITES/old"
mkdir -p "$SITES/old/wp-content/mu-plugins"
ln -sfn "$DEV/old-cdn.php" "$SITES/old/wp-content/mu-plugins/old-cdn.php"
$WP eval-file "$DEV/seed-old.php" --path="$SITES/old"

echo "== new store"
make_site new 8082 latest "Bakkerij van Dam (new)"
$WP plugin install woocommerce advanced-custom-fields seo-by-rank-math --activate --path="$SITES/new"
mkdir -p "$SITES/new/wp-content/mu-plugins"
ln -sfn "$DEV/new-store-fields.php" "$SITES/new/wp-content/mu-plugins/new-store-fields.php"
ln -sfn "$DEV/mail-log.php" "$SITES/new/wp-content/mu-plugins/mail-log.php"
ln -sfn "$DEV/new-dev-net.php" "$SITES/new/wp-content/mu-plugins/new-dev-net.php"
# Order storage on the new store: HPOS (default), or NEW_ORDER_STORAGE=posts ./dev/setup.sh for the older posts table.
if [ "${NEW_ORDER_STORAGE:-hpos}" = posts ]; then
  $WP wc hpos disable --path="$SITES/new" || true
else
  $WP wc hpos enable --path="$SITES/new" || true
fi
$WP eval-file "$DEV/seed-new.php" --path="$SITES/new"
$WP option update blog_public 0 --path="$SITES/new"
ln -sfn "$ROOT/relaunch" "$SITES/new/wp-content/plugins/relaunch"
# WooCommerce and Rank Math redirect to their setup wizards (and exit) on the first plugin activation
# after install. WP-CLI then ends silently with status 0, so retry until the plugin list says active.
relaunch_active () { wp --allow-root plugin list --path="$SITES/new" --fields=name,status --format=csv | grep -q '^relaunch,active'; }
for _ in 1 2 3 4; do
  relaunch_active && break
  $WP plugin activate relaunch --path="$SITES/new" || true
done
relaunch_active || { echo "Relaunch did not activate" >&2; exit 1; }

echo "Done. Start the servers with: $DEV/serve.sh"
rm -f "$SITES/new-mail.log"   # setup itself may send test-order emails; start the log clean
