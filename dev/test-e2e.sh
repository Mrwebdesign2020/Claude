#!/usr/bin/env bash
# End-to-end test of Relaunch against the two dev stores, from a fresh ./dev/setup.sh with
# ./dev/serve.sh running. Walks the whole flow and checks the results:
#   connect → scan → trial → migrate → check → rerun → redirects, PDF → sync (new order,
#   conflict) → old order numbers → Analytics → undo, and that the old store was never changed.
# Exits non-zero on the first failure. Usage: ./dev/test-e2e.sh
set -uo pipefail
DEV="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(dirname "$DEV")"
SITES="$DEV/sites"
W="wp --allow-root --path=$SITES/new"
O="wp --allow-root --path=$SITES/old"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
PASS=0

ok ()   { PASS=$((PASS+1)); echo "  ok    $1"; }
fail () { echo "  FAIL  $1" >&2; [ -n "${2:-}" ] && echo "$2" | tail -20 >&2; exit 1; }
eq ()   { [ "$2" = "$3" ] && ok "$1" || fail "$1: expected '$2', got '$3'"; }
has ()  { grep -q -- "$2" <<<"$3" && ok "$1" || fail "$1: no '$2' in output" "$3"; }
run ()  { local out; out="$("$@" 2>&1)" || fail "command failed: $*" "$out"; echo "$out"; }
val ()  { $W eval "$1" 2>/dev/null; }
oldval () { $O eval "$1" 2>/dev/null; }
map ()  { $W db query "SELECT COUNT(*) FROM wp_relaunch_map WHERE type='$1'${2:+ AND created=$2}" --skip-column-names; }
# What must never change on the old store (WooCommerce keeps its API key's last access in its
# own table, which is left out).
OLD_TABLES="wp_posts wp_postmeta wp_users wp_usermeta wp_comments wp_commentmeta wp_terms wp_term_taxonomy wp_term_relationships wp_woocommerce_order_items wp_woocommerce_order_itemmeta"
old_dump () { mkdir -p "$TMP/$1"; for t in $OLD_TABLES; do $O db query "SELECT * FROM $t ORDER BY 1" > "$TMP/$1/$t.tsv"; done; }
old_same () { # prints the rows that differ, if any
  local out=""
  for t in $OLD_TABLES; do
    out+="$(diff "$TMP/$1/$t.tsv" "$TMP/$2/$t.tsv" | head -6 | cut -c1-200 | sed "s/^/$t: /")"
  done
  echo -n "$out"
}

for url in http://localhost:8081 http://localhost:8082 http://127.0.0.1:8083/img/stokbrood; do
  curl -sf -o /dev/null "$url" || fail "not running: $url (start ./dev/serve.sh)"
done
eq "the new store starts empty (fresh setup)" 0 "$($W db query "SELECT COUNT(*) FROM wp_relaunch_map" --skip-column-names 2>/dev/null || echo 0)"

echo "Connect and scan"
source <(sed 's/^/export /' "$SITES/old-store-keys.txt")
has "connects with the read-only key" "read-only" "$(run $W relaunch connect --store=http://localhost:8081 --key="$consumer_key" --secret="$consumer_secret")"
run $W relaunch scan >/dev/null; ok "scan finishes"
old_dump before
NEW_BEFORE="$(val 'echo count(get_users(["fields"=>"ID"]))." ".count(get_posts(["post_type"=>["product","product_variation","attachment","shop_coupon"],"post_status"=>"any","numberposts"=>-1,"fields"=>"ids"]))." ".wp_count_comments()->total_comments;')"

echo "Trial run"
has "duplicate SKU blocks the first trial" "1 blocking problem" "$($W relaunch trial 2>&1)"
run $W relaunch mapping --set=duplicate_sku=suffix >/dev/null
has "after picking 'suffix' the trial is clean" "No blocking problems" "$(run $W relaunch trial)"
eq "the trial wrote nothing" 0 "$($W db query "SELECT COUNT(*) FROM wp_relaunch_map" --skip-column-names)"

echo "Migrate"
OUT="$(run $W relaunch migrate)"; has "migration finishes" "done in" "$OUT"
eq "62 products created" 62 "$(map product 1)"
eq "16 variations" 16 "$(map variation)"
eq "121 customers (120 new, 1 matched by email)" "120 1" "$(map customer 1) $(map customer 0)"
eq "360 orders" 360 "$(map order)"
eq "30 refunds" 30 "$(map refund)"
eq "5 coupons, 40 reviews" "5 40" "$(map coupon) $(map review)"
eq "CDN images saved with the right type" "image/avif image/jpeg image/webp" "$(val 'foreach(["stokbrood.jpg","croissant.webp","appeltaart.avif"] as $f){ global $wpdb; echo $wpdb->get_var($wpdb->prepare("SELECT post_mime_type FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id=p.ID AND m.meta_key=\"_wp_attached_file\" WHERE m.meta_value LIKE %s", "%".$f))."\n"; }' | sort | tr '\n' ' ' | sed 's/ $//')"
BRANDS_OLD="$(oldval 'global $wpdb; echo $wpdb->get_var("SELECT COUNT(*) FROM $wpdb->postmeta WHERE meta_key=\"_wc_gpf_data\"");')"
eq "brand from the serialized feed field on every product that had one" "$BRANDS_OLD" "$(val 'echo count(get_objects_in_term(get_term_by("name","Van Dam","product_brand")->term_id,"product_brand"));')"
eq "lines of a deleted product kept as text on 3 orders" 3 "$(val 'global $wpdb; echo $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}woocommerce_order_items WHERE order_item_name LIKE \"Speculaasbrok%\"");')"
eq "the new store's own test orders are untouched" 2 "$(val 'echo count(wc_get_orders(["limit"=>-1,"return"=>"ids","meta_key"=>"_dev_test_order","meta_value"=>1]));')"
eq "moved orders keep their old number" "true" "$(val '$id=\Relaunch\Migrate\IdMap::get("order",300); echo wc_get_order($id)->get_order_number()==="300" && $id!=300 ? "true":"false";')"
if [ -f "$SITES/new-mail.log" ]; then
  eq "no email left the new store" 0 "$(grep -c SENT "$SITES/new-mail.log" || true)"
else
  ok "no email left the new store (nothing even tried)"
fi

echo "Check"
OUT="$(run $W relaunch check)"; has "everything matches" "Everything matches" "$OUT"
has "orders linked to customers" "Orders linked to their customer" "$OUT"
eq "spot check: 10 orders the same on both stores" "10 10" "$(val '$r=\Relaunch\Check\Check::report(); echo count($r["spot"])." ".count(array_filter($r["spot"],function($x){return !$x["diff"];}));')"
echo "Field-level check"
OUT="$(run $W relaunch check --sample=all)"
has "every field of every product matches (after the mapping)" "Product fields compared (62 products)" "$OUT"
eq "no field-level differences" 0 "$(val '$r=\Relaunch\Check\Check::report(); echo count($r["field_diffs"]);')"
read -r FC_USER FC_ORDER FC_PRODUCT <<<"$(val 'global $wpdb; $t=\Relaunch\Migrate\IdMap::table(); echo $wpdb->get_var("SELECT new_id FROM $t WHERE type=\"customer\" AND created=1 ORDER BY id LIMIT 1")." ".$wpdb->get_var("SELECT new_id FROM $t WHERE type=\"order\" ORDER BY id LIMIT 1")." ".$wpdb->get_var("SELECT new_id FROM $t WHERE type=\"product\" ORDER BY id LIMIT 1");')"
# Data in the wrong field, which no count or total can see: billing city written into shipping.
val "\$c=new WC_Customer($FC_USER); \$c->set_shipping_city(\$c->get_billing_city()); \$c->set_billing_city(''); \$c->save(); \$o=wc_get_order($FC_ORDER); \$o->set_billing_postcode('9999 ZZ'); \$o->save(); update_post_meta($FC_PRODUCT,'rank_math_title','wrong');" >/dev/null
OUT="$($W relaunch check --sample=all 2>&1)"
eq "counts still match, so only the field-level check can see it" "yes" "$(val '$r=\Relaunch\Check\Check::report(); $ok=true; foreach($r["rows"] as $row){ if("fields"!==$row["group"] && !$row["ok"]) $ok=false; } echo $ok?"yes":"no";')"
has "the check fails" "Error: 3 numbers differ" "$OUT"
eq "the moved billing city is found in the shipping city" "shipping_city" "$(val '$r=\Relaunch\Check\Check::report(); foreach($r["field_diffs"] as $d){ if("billing_city"===$d["field"]) echo $d["found_in"]; }')"
eq "4 differences: billing city, shipping city, an order postcode, a mapped SEO title" "billing_city billing_postcode mapped:meta:rank_math_title shipping_city" "$(val '$r=\Relaunch\Check\Check::report(); $f=array_column($r["field_diffs"],"field"); sort($f); echo implode(" ",$f);')"
run $W relaunch pdf "$TMP/fields.pdf" >/dev/null
if command -v pdftotext >/dev/null; then
  PDF="$(pdftotext -layout "$TMP/fields.pdf" -)"
  has "the PDF lists where the value was found" "value found in: Shipping city" "$PDF"
  grep -q "9999 ZZ" <<<"$PDF" && fail "the PDF shows a customer value" || ok "the PDF shows fields, not customer values"
fi

old_dump after
DIFF="$(old_same before after)"
[ -z "$DIFF" ] && ok "the old store was not changed by scan, trial, migrate or check" || fail "the old store changed" "$DIFF"

echo "Run again"
OUT="$(run $W relaunch migrate)"
eq "a second run creates no products" 0 "$(val 'echo (int)(\Relaunch\Migrate\Migrator::state()["counts"]["product"]["created"] ?? 0);')"
eq "a second run updates the 360 orders" 360 "$(val 'echo (int)(\Relaunch\Migrate\Migrator::state()["counts"]["order"]["updated"] ?? 0);')"
has "still everything matches, every field too" "Everything matches" "$(run $W relaunch check --sample=all)"

echo "Redirects and report"
eq "changed category URLs have a redirect" 3 "$(val 'echo count(\Relaunch\Redirects\Redirects::get()["rows"]);')"
for f in csv redirection rankmath htaccess nginx; do
  OUT="$(run $W relaunch redirects --format=$f)"; has "redirects export: $f" "/shop/" "$OUT"
done
if command -v nginx >/dev/null; then
  $W relaunch redirects --format=nginx > "$TMP/r.conf"
  printf 'pid %s/n.pid; error_log %s/e.log; events {} http { access_log off; client_body_temp_path %s/t; server { listen 127.0.0.1:8099; include %s/r.conf; } }\n' "$TMP" "$TMP" "$TMP" "$TMP" > "$TMP/n.conf"
  nginx -t -c "$TMP/n.conf" -p "$TMP" >/dev/null 2>&1 && ok "nginx accepts the rules" || fail "nginx rejects the rules" "$(nginx -t -c "$TMP/n.conf" -p "$TMP" 2>&1)"
fi
run $W relaunch pdf "$TMP/report.pdf" >/dev/null
eq "PDF report is a PDF" "%PDF-1.4" "$(head -c 8 "$TMP/report.pdf")"
if command -v pdftotext >/dev/null; then
  has "PDF report says everything matches" "Everything matches" "$(pdftotext "$TMP/report.pdf" -)"
fi

echo "Sync until go-live"
run $W relaunch sync --enable >/dev/null; ok "sync switches on"
eq "the sync runs every 15 minutes" 900 "$(val 'echo wp_get_schedules()[wp_get_schedule("relaunch_sync_tick")]["interval"];')"
eq "emails are blocked while sync is on" "false" "$(val 'var_export(wp_mail("x@example.test","t","t"));')"
read -r OID CID PID STOCK <<<"$($O eval-file "$DEV/test-old-order.php" 2>/dev/null)"
sleep 1
$W cron event run relaunch_sync_tick >/dev/null 2>&1
eq "the new order arrives with one (cron) sync" "true" "$(val "echo \\Relaunch\\Migrate\\IdMap::get('order',$OID) ? 'true':'false';")"
eq "its new customer too" "true" "$(val "echo \\Relaunch\\Migrate\\IdMap::get('customer',$CID) ? 'true':'false';")"
eq "stock follows the old store" "$STOCK" "$(val "echo wc_get_product(\\Relaunch\\Migrate\\IdMap::get('product',$PID))->get_stock_quantity();")"
eq "notes come along" "true" "$(val "\$n=wc_get_order_notes(['order_id'=>\\Relaunch\\Migrate\\IdMap::get('order',$OID)]); echo count(array_filter(\$n,function(\$x){return false!==strpos(\$x->content,'e2e');})) ? 'true':'false';")"
$O eval "\$o=wc_get_order($OID); \$o->update_status('completed');" >/dev/null 2>&1; sleep 1
run $W relaunch sync >/dev/null
eq "a status change on the old store comes across" completed "$(val "echo wc_get_order(\\Relaunch\\Migrate\\IdMap::get('order',$OID))->get_status();")"
sleep 6
val "\$o=wc_get_order(\\Relaunch\\Migrate\\IdMap::get('order',$OID)); \$o->set_customer_note('changed on the new store'); \$o->save();" >/dev/null
$O eval "\$o=wc_get_order($OID); \$o->set_billing_phone('0611111111'); \$o->save();" >/dev/null 2>&1; sleep 1
OUT="$(run $W relaunch sync)"; has "an order changed on both stores is a conflict" "Conflicts: 1" "$OUT"
eq "the change made on the new store is kept" "changed on the new store" "$(val "echo wc_get_order(\\Relaunch\\Migrate\\IdMap::get('order',$OID))->get_customer_note();")"
val "(new \\Relaunch\\Sync\\Sync(\\Relaunch\\Plugin::source()))->take_old($OID);" >/dev/null
eq "taking the old store's version settles it" "0 0611111111" "$(val "echo count(\\Relaunch\\Sync\\Sync::state()['conflicts']).' '.wc_get_order(\\Relaunch\\Migrate\\IdMap::get('order',$OID))->get_billing_phone();")"
run $W relaunch sync --disable >/dev/null
eq "sync off: no cron left" "false" "$(val 'var_export(wp_next_scheduled("relaunch_sync_tick"));')"
has "after sync everything still matches" "Everything matches" "$(run $W relaunch check)"

echo "Go-live (the runbook, end to end)"
OUT="$($O maintenance-mode activate 2>&1; $W relaunch sync --enable 2>&1; $O maintenance-mode deactivate 2>&1)"
has "WordPress's own maintenance mode blocks the final sync (why the runbook uses the freeze)" "Briefly unavailable" "$OUT"
run $W relaunch sync >/dev/null; ok "sync is on again"
read -r OID2 _ _ _ <<<"$($O eval-file "$DEV/test-old-order.php" 2>/dev/null)"
ln -sfn "$ROOT/docs/old-store-freeze.php" "$SITES/old/wp-content/mu-plugins/relaunch-freeze.php"
eq "freeze: the old shop answers 503" 503 "$(curl -s -o /dev/null -w '%{http_code}' http://localhost:8081/)"
eq "freeze: no checkout through the Store API" 503 "$(curl -s -o /dev/null -w '%{http_code}' -X POST http://localhost:8081/wp-json/wc/store/v1/checkout)"
run $W relaunch sync --done=maintenance >/dev/null
sleep 1
run $W relaunch sync >/dev/null; ok "final sync reads the frozen store"
eq "the order placed just before the freeze arrived" "yes" "$(val "echo \\Relaunch\\Migrate\\IdMap::get('order',$OID2) ? 'yes':'no';")"
has "check after the final sync: everything matches, every field" "Everything matches" "$(run $W relaunch check --sample=all)"
run $W relaunch sync --done=redirects >/dev/null
run $W relaunch sync --done=domain >/dev/null
run $W relaunch sync --disable >/dev/null
$W option update blog_public 1 >/dev/null
run $W relaunch sync --done=test_order >/dev/null
eq "every go-live step is ticked, in order" "maintenance final_sync check redirects domain sync_off indexing test_order" "$(val 'echo implode(" ",array_keys(array_filter(\Relaunch\Sync\Sync::checklist(),function($i){return $i[2];})));')"
has "a step that ticks itself can't be ticked by hand" "Not a step you tick by hand" "$($W relaunch sync --done=check 2>&1)"
rm -f "$SITES/old/wp-content/mu-plugins/relaunch-freeze.php"
$W option update blog_public 0 >/dev/null
eq "roll-back: removing the freeze opens the old shop again" 200 "$(curl -s -o /dev/null -w '%{http_code}' http://localhost:8081/)"

echo "Old order numbers and Analytics"
# HPOS has a search filter for the old number; the old order tables search the meta keys the plugin adds.
eq "search by old order number finds the moved order" "yes" "$(val '$id=\Relaunch\Migrate\IdMap::get("order",300); $hpos=\Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled(); $found=$hpos ? wc_get_orders(["s"=>"#300","search_filter"=>"relaunch_old_number","return"=>"ids","limit"=>-1]) : wc_order_search("300"); echo ( $id && in_array( (int) $id, array_map("intval",$found), true ) && ( !$hpos || count($found)===1 ) ) ? "yes" : "no: ".implode(",",$found);')"
eq "order tracking works with the old number and email" "$(val 'echo \Relaunch\Migrate\IdMap::get("order",300);')" "$(val '$o=wc_get_order(\Relaunch\Migrate\IdMap::get("order",300)); $_REQUEST=["orderid"=>"300","order_email"=>$o->get_billing_email()]; echo apply_filters("woocommerce_shortcode_order_tracking_order_id","300");')"
eq "every moved order is in Analytics" "$(map order)" "$(val 'global $wpdb; echo $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}wc_order_stats s JOIN ".\Relaunch\Migrate\IdMap::table()." m ON m.new_id=s.order_id AND m.type=\"order\"");')"
eq "Analytics totals match the orders" "true" "$(val 'global $wpdb; $ids=$wpdb->get_col("SELECT new_id FROM ".\Relaunch\Migrate\IdMap::table()." WHERE type=\"order\""); $t=0; foreach($ids as $i){$t+=wc_get_order($i)->get_total();} echo abs($t-$wpdb->get_var("SELECT SUM(total_sales) FROM {$wpdb->prefix}wc_order_stats WHERE order_id IN (".implode(",",$ids).")"))<0.005?"true":"false";')"

echo "Undo"
for run_id in $(val 'echo implode(" ",array_keys(array_filter(\Relaunch\Migrate\Migrator::runs(),function($r){return "undone"!==$r["status"];})));'); do
  run $W relaunch undo "$run_id" --yes >/dev/null
done
eq "undo leaves nothing in the ID map" 0 "$($W db query "SELECT COUNT(*) FROM wp_relaunch_map" --skip-column-names)"
eq "only the new store's 2 test orders are left" 2 "$(val 'echo count(wc_get_orders(["limit"=>-1,"return"=>"ids","type"=>"shop_order"]));')"
eq "Analytics keeps only those 2" 2 "$($W db query "SELECT COUNT(*) FROM wp_wc_order_stats WHERE parent_id=0" --skip-column-names)"
eq "users, products, images, coupons and comments are back to what the new store had" "$NEW_BEFORE" "$(val 'echo count(get_users(["fields"=>"ID"]))." ".count(get_posts(["post_type"=>["product","product_variation","attachment","shop_coupon"],"post_status"=>"any","numberposts"=>-1,"fields"=>"ids"]))." ".wp_count_comments()->total_comments;')"

echo
echo "All $PASS checks passed."
