#!/usr/bin/env bash
# Starts both test stores on PHP's built-in server (4 workers each, so the stores can call each other).
DEV="$(cd "$(dirname "$0")" && pwd)"
for pair in old:8081 new:8082; do
  name=${pair%%:*}; port=${pair##*:}
  PHP_CLI_SERVER_WORKERS=4 nohup php -S "localhost:$port" -t "$DEV/sites/$name" "$DEV/router.php" > "$DEV/sites/$name.log" 2>&1 &
  echo "$name store: http://localhost:$port/wp-admin  (admin / admin)"
done
# The dev "CDN" the old store serves some images from (WebP, AVIF, URLs without an extension).
nohup php -S "127.0.0.1:8083" "$DEV/cdn-router.php" > "$DEV/sites/cdn.log" 2>&1 &
echo "cdn:       http://127.0.0.1:8083/img/stokbrood"
