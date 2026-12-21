#!/usr/bin/env bash
#
# VIRGOL regression gate.
#
# Runs the real WordPress harness and fails loudly if a core promise of the
# product breaks: independence, clean rendering, module registration and
# Elementor widget registration.
#
# Requires: the PHP-WASM harness (node tests/harness/php.mjs) and a WordPress
# install at /tmp/wp with the theme installed as wp-content/themes/virgol.
# If /tmp/wp is absent the script SKIPS (exit 3) rather than pretending to pass.
#
# Usage: bash tests/regression.sh
#
set -uo pipefail

REPO="$(cd "$(dirname "$0")/.." && pwd)"
WP="/tmp/wp"
HARNESS="/tmp/harness"
THEME_NAME="${VIRGOL_TEST_THEME:-virgol}"

fail=0
pass=0

ok()   { echo "  PASS  $1"; pass=$((pass + 1)); }
bad()  { echo "  FAIL  $1"; fail=$((fail + 1)); }
skip() { echo "  SKIP  $1"; }

if [[ ! -d "$WP/wp-content/themes/$THEME_NAME" ]]; then
	echo "SKIP: WordPress test install or theme '$THEME_NAME' missing ($WP/wp-content/themes/$THEME_NAME)"
	echo "      Install the theme there, then re-run."
	exit 3
fi

mkdir -p "$HARNESS/scripts" "$WP/wp-content"
cp "$REPO"/tests/probes/*.php "$HARNESS/scripts/" 2>/dev/null
printf '%s' "$THEME_NAME" > "$HARNESS/target_theme.txt"

# The harness depends on @php-wasm/node, which lives in the harness sandbox
# rather than in this repository. Resolve it explicitly instead of assuming cwd.
NODE_LIB_DIR="${VIRGOL_NODE_LIB:-/tmp/runtime}"
if [[ ! -d "$NODE_LIB_DIR/node_modules/@php-wasm" ]]; then
	echo "SKIP: @php-wasm/node not found under $NODE_LIB_DIR/node_modules"
	echo "      Set VIRGOL_NODE_LIB to the directory that contains node_modules."
	exit 3
fi

# ESM resolves bare imports relative to the importing file, so the harness must
# run from a directory whose node_modules contains @php-wasm. The harness dir
# already does; keep the repository as the source of truth by copying the .mjs
# files there before running them.
cp "$REPO"/tests/harness/*.mjs "$HARNESS"/ 2>/dev/null

php_run() { ( cd "$NODE_LIB_DIR" && node "$HARNESS/php.mjs" "$1" 2>&1 ); }
render_run() { ( cd "$NODE_LIB_DIR" && node "$HARNESS/render.mjs" "$@" 2>&1 ); }

echo "VIRGOL regression — theme: $THEME_NAME"
echo

# 1. Theme identity, independence, activation.
# 0. PHP syntax gate (token_get_all with TOKEN_PARSE raises real ParseErrors).
echo "[0] PHP syntax"
lint="$(php_run scripts/lint.php)"
if echo "$lint" | grep -q "parse errors: 0"; then
	ok "PHP syntax clean ($(echo "$lint" | awk -F': ' '/files parsed/{print $2}') files)"
else
	bad "PHP parse errors detected"
	echo "$lint" | sed 's/^/        /'
fi

echo "[1] theme identity and independence"
out="$(php_run scripts/theme_probe.php)"
echo "$out" | grep -q "exists: yes" || { bad "theme not detected by WordPress"; echo "$out" | sed 's/^/        /'; }

head="$(sed -n '1,40p' "$WP/wp-content/themes/$THEME_NAME/style.css")"
if echo "$head" | grep -qi '^Template:'; then
	bad "theme declares a parent Template: — VIRGOL must be independent"
else
	ok "no parent theme declared"
fi
echo "$head" | grep -qi '^Theme Name: VIRGOL' && ok "product identity is VIRGOL" || bad "theme header is not VIRGOL"

# 2. Modules and Elementor registration.
echo "[2] module and Elementor registration"
probe="$(php_run scripts/virgol_theme_probe.php)"
mods="$(echo "$probe" | awk -F': ' '/modules registered/{print $2}' | tr -d '[:space:]')"
if [[ -n "${mods:-}" ]] && (( mods >= 17 )); then ok "modules registered: $mods"; else bad "modules registered: ${mods:-0} (expected >= 17)"; fi
if echo "$probe" | grep -q 'virgol: 5'; then
	ok "VIRGOL Elementor widgets: 5"
else
	bad "VIRGOL Elementor widgets != 5 ($(echo "$probe" | grep -o 'virgol: [0-9]*' || echo 'none'))"
fi

# 3. Rendering without fatal errors.
# Start from a clean builder state so the run is independent of leftovers from
# manual work or an interrupted previous run.
php_run scripts/hb_reset.php >/dev/null
php_run scripts/ft_reset.php >/dev/null
# Elementor product templates outlive a run (they are post meta); drop their conditions so
# the native-layout steps below keep testing the theme's own product page.
php_run scripts/product_template_cleanup.php >/dev/null
echo "[3] rendering"
rm -f "$WP/wp-content/debug.log"
printf '/' > "$HARNESS/request.txt"
home="$(render_run "/")"
echo "$home" | grep -q '"bytes":[1-9][0-9][0-9][0-9]*' && ok "home renders non-empty" || bad "home rendered empty"
echo "$home" | grep -q '"errors":\[\]' && ok "home has no PHP notices/warnings" || bad "home reported PHP errors"

if [[ -f "$WP/wp-content/debug.log" ]] && grep -qE 'PHP (Fatal|Parse) error' "$WP/wp-content/debug.log"; then
	bad "fatal/parse error in debug.log"
	grep -oE 'PHP (Fatal|Parse) error:.{0,120}' "$WP/wp-content/debug.log" | head -3 | sed 's/^/        /'
else
	ok "no fatal or parse errors"
fi

# 4. Settings persistence, module toggling, capability enforcement.
echo "[4] settings, modules, capability"
sm="$(php_run scripts/settings_modules.php)"
if echo "$sm" | grep -q "RESULT: ALL PASSED"; then
	ok "settings round-trip, sanitization, module toggle, capability"
else
	bad "settings/module/capability checks failed"
	echo "$sm" | grep -E "FAIL|SKIP" | sed 's/^/        /'
fi

# 5. Admin screens render for an administrator, refuse a subscriber.
echo "[5] admin screens"
adm="$(php_run scripts/admin_smoke.php)"
if echo "$adm" | grep -q "RESULT: ALL PASSED"; then
	ok "dashboard/modules/settings/logs render; capability enforced"
else
	bad "admin screen smoke test failed"
	echo "$adm" | grep -E "FAIL" | sed 's/^/        /'
fi

# 6. Design system: settings must change the emitted token CSS (frontend effect).
echo "[6] design system effect"
ds="$(php_run scripts/design_effect.php)"
if echo "$ds" | grep -q "RESULT: ALL PASSED"; then
	ok "design settings drive --vgl-* tokens and the rendered document"
else
	bad "design system effect check failed"
	echo "$ds" | grep -E "FAIL" | sed 's/^/        /'
fi

# 7. Module activation gates REST routes and shortcodes.
# Hooks are wired at boot, so each scenario needs its own request: set the
# option in one run, assert in the next.
echo "[7] module activation gating"
php_run scripts/mg_default.php >/dev/null
g_wallet="$(php_run scripts/mg_wallet_check.php)"
g_none="$(php_run scripts/mg_none_check.php)"
if echo "$g_wallet" | grep -q "RESULT: ALL PASSED" && echo "$g_none" | grep -q "RESULT: ALL PASSED"; then
	ok "disabled modules expose no routes (wallet-only and none)"
else
	bad "module activation gating failed"
	echo "$g_wallet$g_none" | grep -E "FAIL" | sed 's/^/        /'
fi

# 8. Header settings must change the rendered storefront chrome.
echo "[8] header settings effect"
# This step asserts the built-in chrome, so no builder layout may be active
# (previous steps and earlier runs can leave layouts behind).
php_run scripts/hb_reset.php >/dev/null
php_run scripts/ft_reset.php >/dev/null
php_run scripts/header_set.php >/dev/null
render_run "/" >/dev/null
home_html="$WP/render/home.html"
h_ok=1
grep -q 'PROBE-HEADER-TEXT' "$home_html" || { bad "announcement text not applied"; h_ok=0; }
grep -q 'virgol-chrome--sticky' "$home_html" || { bad "sticky header class missing"; h_ok=0; }
grep -q 'data-virgol-search' "$home_html" && { bad "search form rendered while disabled"; h_ok=0; }
php_run scripts/header_announce_off.php >/dev/null
render_run "/" >/dev/null
grep -q 'vgl-announce' "$home_html" && { bad "announcement bar rendered while disabled"; h_ok=0; }
grep -q 'class="vgl-footer' "$home_html" || { bad "footer missing"; h_ok=0; }
php_run scripts/header_restore.php >/dev/null
[[ $h_ok -eq 1 ]] && ok "announcement text/toggle, sticky header, search toggle, footer"

# 9. Core ownership: one authoritative Core, duplicate detection and migration.
# Each scenario needs its own request because plugin state and Core ownership are
# resolved at boot.
echo "[9] core ownership guard"
php_run scripts/guard_a_baseline.php >/dev/null
core_both="$(php_run scripts/guard_b.php)"
php_run scripts/guard_c_resolve.php >/dev/null
core_after="$(php_run scripts/guard_d_after.php)"
core_clean="$(php_run scripts/guard_e_clean.php)"
if echo "$core_both$core_after$core_clean" | grep -q "FAIL"; then
	bad "core ownership scenario failed"
	echo "$core_both$core_after$core_clean" | grep -E "FAIL" | sed 's/^/        /'
else
	ok "theme-only, coexistence, migration and clean install"
fi

# 10. Header Builder: admin screen, save pipeline, frontend selection, fallback.
echo "[10] header builder"
php_run scripts/hb_setup.php >/dev/null
hb_admin="$(php_run scripts/hb_admin_render.php)"
hb_sub="$(php_run scripts/hb_subscriber.php)"
php_run scripts/hb_save_post.php >/dev/null
hb_verify="$(php_run scripts/hb_verify.php)"

hb_ok=1
echo "$hb_admin" | grep -q "RESULT: ALL PASSED" || { bad "header admin screen failed"; hb_ok=0; }
echo "$hb_sub" | grep -qi "not allowed" || { bad "subscriber could open the header screen"; hb_ok=0; }
echo "$hb_verify" | grep -q "RESULT: ALL PASSED" || { bad "header save pipeline failed"; hb_ok=0; }

render_run "/" >/dev/null
home_html="$WP/render/home.html"
grep -q 'data-header="admin-made"' "$home_html" || { bad "saved layout not rendered on the front page"; hb_ok=0; }
grep -q -- '--vgl-hb-bg:#abcdef' "$home_html" || { bad "layout background not applied"; hb_ok=0; }
grep -q 'vgl-hb--mobile-inline' "$home_html" || { bad "layout mobile behaviour not applied"; hb_ok=0; }
grep -q 'data-virgol-search' "$home_html" && { bad "search rendered although the layout excludes it"; hb_ok=0; }

php_run scripts/hb_reset.php >/dev/null
render_run "/" >/dev/null
grep -q 'data-header=' "$home_html" && { bad "layout still active after reset"; hb_ok=0; }
grep -q 'class="virgol-chrome' "$home_html" || { bad "built-in header fallback missing"; hb_ok=0; }

[[ $hb_ok -eq 1 ]] && ok "admin screen, save, condition/priority selection, styling, fallback"

# 11. Footer Builder: admin screen, real content sources, newsletter endpoint,
# data-driven columns, styling and built-in fallback.
echo "[11] footer builder"
php_run scripts/ft_setup.php >/dev/null
ft_admin="$(php_run scripts/ft_admin_render.php)"
ft_ok=1
echo "$ft_admin" | grep -q "RESULT: ALL PASSED" || { bad "footer admin screen failed"; ft_ok=0; }

rm -f "$WP/render/newsletter.txt"
php_run scripts/ft_newsletter.php >/dev/null
[[ "$(cat "$WP/render/newsletter.txt" 2>/dev/null)" == "buyer@example.test" ]] || { bad "newsletter integration point did not fire"; ft_ok=0; }

render_run "/" >/dev/null
home_html="$WP/render/home.html"
grep -q 'data-footer="store"' "$home_html" || { bad "footer layout not rendered"; ft_ok=0; }
grep -q -- '--vgl-footer-bg:#102030' "$home_html" || { bad "footer background not applied"; ft_ok=0; }
grep -q -- '--vgl-footer-padding:60px' "$home_html" || { bad "footer padding not applied"; ft_ok=0; }
grep -q -- '--vgl-footer-cols:5' "$home_html" || { bad "footer grid does not count five columns"; ft_ok=0; }
grep -q 'vgl-footer__contact' "$home_html" || { bad "contact column missing"; ft_ok=0; }
grep -q 'tel:' "$home_html" || { bad "phone not linked"; ft_ok=0; }
grep -q 'mailto:' "$home_html" || { bad "email not linked"; ft_ok=0; }
grep -q 'instagram.com/virgol-demo' "$home_html" || { bad "social link missing"; ft_ok=0; }
grep -q 'virgol_footer_newsletter' "$home_html" || { bad "newsletter form missing"; ft_ok=0; }
grep -q '© 2026 VIRGOL demo store' "$home_html" || { bad "copyright text not applied"; ft_ok=0; }

php_run scripts/ft_clear_contact.php >/dev/null
render_run "/" >/dev/null
grep -q 'vgl-footer__contact' "$home_html" && { bad "contact column rendered without data"; ft_ok=0; }
grep -q 'vgl-footer__social' "$home_html" && { bad "social column rendered without data"; ft_ok=0; }
grep -q -- '--vgl-footer-cols:3' "$home_html" || { bad "grid did not shrink to the populated columns"; ft_ok=0; }

php_run scripts/ft_reset.php >/dev/null
render_run "/" >/dev/null
grep -q 'data-footer=' "$home_html" && { bad "footer layout still active after reset"; ft_ok=0; }
grep -q 'class="vgl-footer"' "$home_html" || { bad "built-in footer fallback missing"; ft_ok=0; }

[[ $ft_ok -eq 1 ]] && ok "admin, content sources, newsletter hook, data-driven columns, fallback"

# 12. Product card engine (unit contract with a stub product; WooCommerce-presence
# is NOT verified by this step — see BLOCKERS G-3/G-7).
echo "[12] product card engine"
card="$(php_run scripts/card_unit.php)"
if echo "$card" | grep -q "RESULT: ALL PASSED"; then
	ok "card elements, discount, flags, layouts, compare gate, quick-view endpoint"
else
	bad "product card contract failed"
	echo "$card" | grep -E "FAIL" | sed 's/^/        /'
fi

# 13. Mega menu: item fields, sanitisation, panel markup, ARIA contract.
echo "[13] mega menu"
menu="$(php_run scripts/menu_render.php)"
if echo "$menu" | grep -q "RESULT: ALL PASSED"; then
	ok "item fields, columns, badges, nesting, ARIA, safe URLs"
else
	bad "mega menu contract failed"
	echo "$menu" | grep -E "FAIL" | sed 's/^/        /'
fi

# 14. Design-token coverage ratchet: components must consume tokens, and no file
# may regress (more raw colour literals, fewer token references).
echo "[14] design token coverage"
cp "$REPO/tests/baselines/css-tokens.json" "$HARNESS/baseline-css-tokens.json" 2>/dev/null
tok="$(php_run scripts/token_audit.php)"
if echo "$tok" | grep -q "RESULT: ALL PASSED"; then
	ok "token ratchet held; every referenced token has a fallback"
else
	bad "design token coverage regressed"
	echo "$tok" | grep -E "FAIL|missing" | sed 's/^/        /'
fi

# 15. Demo library: validated manifests, verified import, honest skips, idempotency.
echo "[15] demo library"
php_run scripts/demo_reset.php >/dev/null
demo="$(php_run scripts/demo_library.php)"
if echo "$demo" | grep -q "RESULT: ALL PASSED"; then
	ok "manifest validation, design/header/footer/menu/pages import, product content, re-import stability"
else
	bad "demo library failed"
	echo "$demo" | grep -E "FAIL" | sed 's/^/        /'
fi

# 16. Real WooCommerce integration (only when a real WooCommerce is present).
#     Nothing here is mocked: the suite runs against the plugin itself.
echo "[16] real WooCommerce integration"
wc_state="$(php_run scripts/wc_state.php)"
if echo "$wc_state" | grep -q "WC_STATE=active"; then
	seed="$(php_run scripts/wc_seed.php)"
	if echo "$seed" | grep -q "WC_SEED=done"; then
		ok "catalogue fixtures ready ($(echo "$wc_state" | awk -F= '/WC_VERSION/{print $2}'))"
	else
		bad "WooCommerce fixtures could not be created"
		echo "$seed" | sed 's/^/        /'
	fi
	wc_suite="$(php_run scripts/wc_integration.php)"
	if echo "$wc_suite" | grep -q "RESULT: ALL PASSED"; then
		ok "adapters verified against real WooCommerce (product/query/variation/cart/customer)"
	else
		bad "WooCommerce integration suite failed"
		echo "$wc_suite" | grep -E "FAIL" | sed 's/^/        /'
	fi
	wc_present=1
else
	skip "real WooCommerce not installed in the test tree — integration suite not run (this is a SKIP, not a pass)"
	wc_present=0
fi

# 17. Graceful absence and coexistence: with WooCommerce installed but inactive the
#     theme must stay stable and must never invent product data; re-activating it
#     while the theme is active must not fatal on redeclared WooCommerce functions.
echo "[17] graceful absence and activation coexistence"
if [[ "${wc_present:-0}" -eq 1 ]]; then
	off="$(php_run scripts/wc_off.php)"
	if echo "$off" | grep -q "deactivated: yes"; then
		absent="$(php_run scripts/wc_absent.php)"
		if echo "$absent" | grep -q "RESULT: ALL PASSED"; then
			ok "theme stable and honest with WooCommerce inactive"
		else
			bad "graceful-absence suite failed"
			echo "$absent" | grep -E "FAIL" | sed 's/^/        /'
		fi
	else
		bad "could not deactivate WooCommerce for the absence test"
	fi
	# Reactivation must succeed and must not collide with the theme's shims.
	on="$(php_run scripts/wc_on.php)"
	if echo "$on" | grep -q "activated: yes"; then
		ok "WooCommerce re-activated while the theme was active (no redeclare fatal)"
	else
		bad "WooCommerce reactivation failed while the theme was active"
		echo "$on" | sed 's/^/        /'
	fi
else
	skip "WooCommerce not installed — absence path is the default state, activation coexistence untested"
fi

# 18. Product card engine on real products (needs the store suite from step 16).
echo "[18] product card engine on real products"
if [[ "${wc_present:-0}" -eq 1 ]]; then
	card_real="$(php_run scripts/card_real.php)"
	if echo "$card_real" | grep -q "RESULT: ALL PASSED"; then
		ok "simple/variable/sold-out cards, sale+new+hot badges, swatches, compare gate, AJAX script"
	else
		bad "real-product card suite failed"
		echo "$card_real" | grep -E "FAIL" | sed 's/^/        /'
	fi
else
	skip "no WooCommerce in the test tree — cards verified with a stub product only (step 12)"
fi

# 19. Shop archive rendered by a real request, against real products, paginated.
echo "[19] shop archive (real products)"
if [[ "${wc_present:-0}" -eq 1 ]]; then
	php_run scripts/shop_pages_setup.php >/dev/null
	archive_html="$(render_run "/shop/" "/shop/page/2/")"
	archive="$(php_run scripts/shop_archive.php)"
	php_run scripts/shop_pages_restore.php >/dev/null
	if echo "$archive" | grep -q "RESULT: ALL PASSED"; then
		ok "layout, toolbar total, real cards in the AJAX wrapper, facets, pagination, page 2"
	else
		bad "shop archive suite failed"
		echo "$archive" | grep -E "FAIL" | sed 's/^/        /'
	fi
	if echo "$archive_html" | grep -q '"errors":\[\]'; then
		ok "archive requests produced no PHP notices"
	else
		bad "archive request reported PHP errors"
	fi
else
	skip "no WooCommerce — shop archive not rendered (theme renders an empty state instead)"
fi

# 20. AJAX filter endpoint on WooCommerce's own product query.
echo "[20] shop filter endpoint"
if [[ "${wc_present:-0}" -eq 1 ]]; then
	shop_filter="$(php_run scripts/shop_filter.php)"
	if echo "$shop_filter" | grep -q "RESULT: ALL PASSED"; then
		ok "category/price/attribute/stock/sale facets, sorting, search, pagination via wc_get_products()"
	else
		bad "shop filter suite failed"
		echo "$shop_filter" | grep -E "FAIL" | sed 's/^/        /'
	fi
else
	skip "no WooCommerce — filter endpoint verified only through its empty-state contract"
fi

# 21. Single product page rendered by a real request (simple + variable product).
echo "[21] single product page (real products)"
if [[ "${wc_present:-0}" -eq 1 ]]; then
	render_run "/product/virgol-classic-tee/" "/product/virgol-hoodie/" >/dev/null
	product_page="$(php_run scripts/product_page_probe.php)"
	if echo "$product_page" | grep -q "RESULT: ALL PASSED"; then
		ok "layout, gallery, real cart form, variations, tabs, related, benefits, sticky bar"
	else
		bad "product page suite failed"
		echo "$product_page" | grep -E "FAIL" | sed 's/^/        /'
	fi
else
	skip "no WooCommerce — no product page to render"
fi

# 22. Cart: classic cart page with a real item, store cart block shell, cart drawer.
echo "[22] cart page and drawer"
if [[ "${wc_present:-0}" -eq 1 ]]; then
	tee_id="$(php_run scripts/cart_fixture.php | sed -n 's/^TEE_ID=//p' | tr -d '\r')"
	render_run "/vlg-test-cart/?add-to-cart=${tee_id}" "/cart/" >/dev/null
	cart_page="$(php_run scripts/cart_page_probe.php)"
	php_run scripts/cart_fixture_cleanup.php >/dev/null
	if echo "$cart_page" | grep -q "RESULT: ALL PASSED"; then
		ok "real cart line, totals, coupon, checkout, drawer from WooCommerce cart, fragments, empty state"
	else
		bad "cart suite failed"
		echo "$cart_page" | grep -E "FAIL" | sed 's/^/        /'
	fi
else
	skip "no WooCommerce — cart not rendered"
fi

# 23. Elementor commerce: VIRGOL widgets on the real catalogue, Pro WooCommerce Builder.
echo "[23] Elementor commerce widgets"
elementor_run="$(php_run scripts/elementor_fixture.php)"
if echo "$elementor_run" | grep -q "ELEMENTOR=absent"; then
	skip "Elementor is not active — widgets not testable"
else
	render_run "/product/virgol-classic-tee/" "/vlg-el-text/" >/dev/null
	elementor_out="$(php_run scripts/elementor_commerce.php)"
	php_run scripts/elementor_cleanup.php >/dev/null
	if echo "$elementor_out" | grep -q "RESULT: ALL PASSED"; then
		ok "widget registration, grid on real products, real sale/stock filters, category tiles, Pro product template"
	elif echo "$elementor_out" | grep -q "RESULT: SKIPPED"; then
		skip "Elementor commerce suite skipped (missing WooCommerce or fixtures)"
	else
		bad "Elementor commerce suite failed"
		echo "$elementor_out" | grep -E "FAIL" | sed 's/^/        /'
	fi
fi

# 24. Shop runtime contract: shipped JS selectors, localised config, endpoint parameters.
echo "[24] shop runtime contract"
if [[ "${wc_present:-0}" -eq 1 ]]; then
	render_run "/shop/" >/dev/null
	runtime_out="$(php_run scripts/shop_runtime_contract.php)"
	if echo "$runtime_out" | grep -q "RESULT: ALL PASSED"; then
		ok "selectors match the archive, config localised, attribute/category/stock/sale/price/sort/page filters honoured"
	else
		bad "shop runtime contract failed"
		echo "$runtime_out" | grep -E "FAIL" | sed 's/^/        /'
	fi
else
	skip "no WooCommerce — shop runtime has nothing to filter"
fi

# 25. Single product page contract across every product shape, proved against the cart.
echo "[25] product page contract (5 product shapes)"
if [[ "${wc_present:-0}" -eq 1 ]]; then
	render_run "/product/virgol-classic-tee/" "/product/virgol-hoodie/" "/product/virgol-sold-out-cap/" "/product/virgol-minimal-mug/" "/product/virgol-field-guide/" >/dev/null
	contract_out="$(php_run scripts/product_page_contract.php)"
	if echo "$contract_out" | grep -q "RESULT: ALL PASSED"; then
		ok "simple/variable/sale/out-of-stock/imageless/virtual pages, swatches vs real selects, variation payload into the real cart"
	elif echo "$contract_out" | grep -q "RESULT: SKIPPED"; then
		skip "product page contract skipped (no fixtures or no WooCommerce)"
	else
		bad "product page contract failed"
		echo "$contract_out" | grep -E "FAIL" | sed 's/^/        /'
	fi
else
	skip "no WooCommerce — no product page contract to check"
fi

# 26. Cart operations through the endpoint the drawer uses, on the real cart.
echo "[26] cart operations (real cart)"
if [[ "${wc_present:-0}" -eq 1 ]]; then
	tee_id="$(php_run scripts/cart_fixture.php | sed -n 's/^TEE_ID=//p' | tr -d '\r')"
	render_run "/shop/?add-to-cart=${tee_id}" >/dev/null
	ops_out="$(php_run scripts/cart_operations.php)"
	php_run scripts/cart_fixture_cleanup.php >/dev/null
	if echo "$ops_out" | grep -q "RESULT: ALL PASSED"; then
		ok "add (simple+variable), quantity, remove, coupon apply/reject/remove, empty state, fragments and mini-cart sync"
	elif echo "$ops_out" | grep -q "RESULT: SKIPPED"; then
		skip "cart operations skipped (no fixtures)"
	else
		bad "cart operations failed"
		echo "$ops_out" | grep -E "FAIL" | sed 's/^/        /'
	fi
else
	skip "no WooCommerce — no cart to operate on"
fi

# 27. Quick view: real payload, real variations, real cart, accessible lifecycle.
echo "[27] quick view"
if [[ "${wc_present:-0}" -eq 1 ]]; then
	render_run "/" "/shop/" >/dev/null
	qv_out="$(php_run scripts/quick_view.php)"
	if echo "$qv_out" | grep -q "RESULT: ALL PASSED"; then
		ok "real payload and markup, variation selects, unavailable state, form posted through WooCommerce, escaping, runtime lifecycle"
	elif echo "$qv_out" | grep -q "RESULT: SKIPPED"; then
		skip "quick view skipped (no fixtures)"
	else
		bad "quick view suite failed"
		echo "$qv_out" | grep -E "FAIL" | sed 's/^/        /'
	fi
else
	skip "no WooCommerce — quick view has no product to show"
fi

# 28. Wishlist and compare on the real module: storage, pages, guest path, no dead buttons.
echo "[28] wishlist and compare"
if [[ "${wc_present:-0}" -eq 1 ]]; then
	php_run scripts/modules_fixture.php >/dev/null
	php_run scripts/lists_fixture.php >/dev/null
	render_run "/shop/" "/vlg-test-wishlist/" "/vlg-test-compare/" >/dev/null
	lists_out="$(php_run scripts/favorites_compare.php)"
	if echo "$lists_out" | grep -q "RESULT: ALL PASSED"; then
		ok "durable lists, no duplicates, label-based comparison, compare cap, guest storage and public pages, controls only when the module is on"
	elif echo "$lists_out" | grep -q "RESULT: SKIPPED"; then
		skip "wishlist/compare suite skipped (fixtures or module missing)"
	else
		bad "wishlist/compare suite failed"
		echo "$lists_out" | grep -E "FAIL" | sed 's/^/        /'
	fi
else
	skip "no WooCommerce — no products to list or compare"
fi

# 29. Advanced facets: brands, rating, combinations, URL state, recovery.
echo "[29] shop facets"
if [[ "${wc_present:-0}" -eq 1 ]]; then
	render_run "/shop/" "/shop/?categories=apparel&attributes[pa_color][]=1e3a8a&in_stock=1&orderby=price&rating_min=4" >/dev/null
	facets_out="$(php_run scripts/shop_facets.php)"
	if echo "$facets_out" | grep -q "RESULT: ALL PASSED"; then
		ok "brand/rating/attribute/price facets combine, URL state restores, sorting and pagination honour filters, empty results recover"
	elif echo "$facets_out" | grep -q "RESULT: SKIPPED"; then
		skip "shop facets skipped (no fixtures)"
	else
		bad "shop facets suite failed"
		echo "$facets_out" | grep -E "FAIL" | sed 's/^/        /'
	fi
else
	skip "no WooCommerce — nothing to filter"
fi

# 30. Elementor product templates: conditions, real product widgets, theme features, fallback.
echo "[30] Elementor product templates"
templates_run="$(php_run scripts/product_template_fixture.php)"
if echo "$templates_run" | grep -q "ELEMENTOR_PRO=absent"; then
	skip "Elementor Pro is not active — product templates not testable"
else
	render_run "/product/virgol-classic-tee/" "/product/virgol-sold-out-cap/" "/product/virgol-hoodie/" "/product/virgol-field-guide/" >/dev/null
	templates_out="$(php_run scripts/product_template.php)"
	php_run scripts/product_template_cleanup.php >/dev/null
	if echo "$templates_out" | grep -q "RESULT: ALL PASSED"; then
		ok "category and product-specific templates apply, real gallery/price/tabs/related/variations, sticky bar survives, native layout is the fallback"
	elif echo "$templates_out" | grep -q "RESULT: SKIPPED"; then
		skip "product template suite skipped (missing fixtures)"
	else
		bad "product template suite failed"
		echo "$templates_out" | grep -E "FAIL" | sed 's/^/        /'
	fi
fi

echo
echo "Result: $pass passed, $fail failed"
[[ "$fail" -eq 0 ]] || exit 1
echo "REGRESSION OK"
