#!/usr/bin/env bash
# Builds two local test stores without Docker:
#   old  http://localhost:8081  WordPress 6.2 + WooCommerce 7.9, legacy order storage, messy seeded data
#   new  http://localhost:8082  latest WordPress + WooCommerce (HPOS), Relaunch plugin active
# Needs: PHP 8.x with mysqli, a running MySQL/MariaDB (root without password), WP-CLI.
set -euo pipefail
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
$WP eval-file "$DEV/seed-old.php" --path="$SITES/old"

echo "== new store"
make_site new 8082 latest "Bakkerij van Dam (new)"
$WP plugin install woocommerce --activate --path="$SITES/new"
ln -sfn "$ROOT/relaunch" "$SITES/new/wp-content/plugins/relaunch"
$WP plugin activate relaunch --path="$SITES/new"
$WP option update blog_public 0 --path="$SITES/new"
# WooCommerce's first load can skip the activation above, so check again.
$WP plugin is-active relaunch --path="$SITES/new" || $WP plugin activate relaunch --path="$SITES/new"
$WP plugin is-active relaunch --path="$SITES/new"

echo "Done. Start the servers with: $DEV/serve.sh"
