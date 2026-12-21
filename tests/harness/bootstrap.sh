#!/usr/bin/env bash
#
# Builds the disposable verification environment described in
# tests/harness/README.md — idempotent, so it is safe to re-run.
#
# Everything lands in /tmp, which is not part of the repository (nothing here is
# shipped in the theme zip):
#
#   /tmp/wp            WordPress + WooCommerce + Elementor (+ Pro) + the VIRGOL theme
#   /tmp/harness       this directory's .mjs runners and probe scripts
#   /tmp/runtime       node_modules with @php-wasm/node
#
# Requires egress to codeload.github.com and registry.npmjs.org.
#
# Usage: bash tests/harness/bootstrap.sh [--reset]
#   --reset   drop the SQLite database first and reinstall WordPress from scratch
#
set -euo pipefail

REPO="$(cd "$(dirname "$0")/../.." && pwd)"
WP=/tmp/wp
HARNESS=/tmp/harness
RUNTIME=/tmp/runtime
WP_TAG="${WP_TAG:-7.2}"
WC_TAG="${WC_TAG:-11.4.1}"
RESET=0

[[ "${1:-}" == "--reset" ]] && RESET=1

say() { printf '\n== %s\n' "$1"; }

download() { # url dest
	if [[ -s "$2" ]]; then
		return 0
	fi
	curl -fsSL -o "$2" "$1"
}

say "WordPress ${WP_TAG}"
download "https://codeload.github.com/WordPress/WordPress/tar.gz/refs/tags/${WP_TAG}" /tmp/wp.tgz
if [[ $RESET -eq 1 ]]; then
	rm -rf "$WP"
fi
mkdir -p "$WP" "$WP/wp-content/plugins" "$WP/wp-content/mu-plugins" "$WP/render"
if [[ ! -f "$WP/wp-load.php" ]]; then
	tar xzf /tmp/wp.tgz -C "$WP" --strip-components=1
fi

say "SQLite drop-in"
download "https://codeload.github.com/WordPress/sqlite-database-integration/tar.gz/refs/heads/main" /tmp/sqlite.tgz
rm -rf /tmp/sq && mkdir -p /tmp/sq
tar xzf /tmp/sqlite.tgz -C /tmp/sq --strip-components=1
cp /tmp/sq/db.copy "$WP/wp-content/db.php"
rm -rf "$WP/wp-content/plugins/sqlite-database-integration"
cp -r /tmp/sq "$WP/wp-content/plugins/sqlite-database-integration"

case "$WC_TAG" in
11.4.1) WC_ARCHIVE="woocommerce-11.4.1/plugins/woocommerce" ;;
*) WC_ARCHIVE="woocommerce-${WC_TAG}/plugins/woocommerce" ;;
esac

say "WooCommerce ${WC_TAG}"
download "https://codeload.github.com/woocommerce/woocommerce/tar.gz/refs/tags/${WC_TAG}" /tmp/wc.tgz
if [[ ! -d "$WP/wp-content/plugins/woocommerce/includes" ]]; then
	rm -rf /tmp/wcx && mkdir -p /tmp/wcx
	tar xzf /tmp/wc.tgz -C /tmp/wcx --strip-components=1 "$WC_ARCHIVE"
	cp -r /tmp/wcx/plugins/woocommerce "$WP/wp-content/plugins/"
fi

say "WooCommerce source-build shims"
WC="$WP/wp-content/plugins/woocommerce"
mkdir -p "$WC/vendor" "$WC/packages/action-scheduler" "$WC/includes/react-admin"
cp -r "$REPO/tests/harness/environment/woocommerce-vendor/." "$WC/vendor/"
cp "$REPO/tests/harness/environment/woocommerce-packages/action-scheduler.php" "$WC/packages/action-scheduler/action-scheduler.php"
cp "$REPO/tests/harness/environment/woocommerce-includes/react-admin/feature-config.php" "$WC/includes/react-admin/feature-config.php"
cp "$REPO"/tests/harness/environment/mu-plugins/*.php "$WP/wp-content/mu-plugins/"

say "Elementor and Elementor Pro"
for zip in elementor.4.4.3.zip elementor-pro-4.4.3-fa.zip; do
	if [[ -f "$REPO/$zip" ]]; then
		unzip -qo "$REPO/$zip" -d "$WP/wp-content/plugins"
	fi
done

say "VIRGOL theme"
rm -rf "$WP/wp-content/themes/virgol"
cp -r "$REPO/virgol" "$WP/wp-content/themes/virgol"
if [[ -d "$REPO/virgol-core" ]]; then
	rm -rf "$WP/wp-content/plugins/virgol-core"
	cp -r "$REPO/virgol-core" "$WP/wp-content/plugins/virgol-core"
fi

say "wp-config.php"
cat > "$WP/wp-config.php" <<'PHP'
<?php
define( 'DB_NAME', 'wordpress' );
define( 'DB_USER', 'root' );
define( 'DB_PASSWORD', '' );
define( 'DB_HOST', 'localhost' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
define( 'AUTH_KEY', 'virgol' ); define( 'SECURE_AUTH_KEY', 'virgol' );
define( 'LOGGED_IN_KEY', 'virgol' ); define( 'NONCE_KEY', 'virgol' );
define( 'AUTH_SALT', 'virgol' ); define( 'SECURE_AUTH_SALT', 'virgol' );
define( 'LOGGED_IN_SALT', 'virgol' ); define( 'NONCE_SALT', 'virgol' );
$table_prefix = 'wp_';
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_DISPLAY', true );
define( 'WP_HOME', 'http://virgol.local' );
define( 'WP_SITEURL', 'http://virgol.local' );
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', __DIR__ . '/' ); }
require_once ABSPATH . 'wp-settings.php';
PHP

say "harness runners and scripts"
mkdir -p "$HARNESS/scripts" "$RUNTIME"
cp "$REPO"/tests/harness/*.mjs "$HARNESS/"
cp "$REPO"/tests/harness/scripts/*.php "$HARNESS/scripts/"
cp "$REPO"/tests/probes/*.php "$HARNESS/scripts/"

say "@php-wasm/node"
if [[ ! -d "$RUNTIME/node_modules/@php-wasm" ]]; then
	( cd "$RUNTIME" && npm install @php-wasm/node --silent --no-audit --no-fund )
fi
# ESM resolves bare imports from the importing file, not the cwd.
ln -sfn "$RUNTIME/node_modules" "$HARNESS/node_modules"

php_run() { ( cd "$RUNTIME" && node "$HARNESS/php.mjs" "$1" 2>&1 ); }

if [[ $RESET -eq 1 ]]; then
	say "fresh install"
	# The blueprint guard mu-plugin touches options on `muplugins_loaded`; with no tables yet
	# that is a database error, so WooCommerce is parked for the install request only.
	mv "$WP/wp-content/plugins/woocommerce" /tmp/wc-hold
	rm -rf "$WP/wp-content/database"
	php_run scripts/install.php | tail -3
	mv /tmp/wc-hold "$WP/wp-content/plugins/woocommerce"
else
	say "install (idempotent)"
	php_run scripts/install.php | tail -3
fi

say "plugins, WooCommerce data, theme, fixtures"
php_run scripts/setup_plugins.php | tail -3
php_run scripts/setup_wc_install.php | tail -3
php_run scripts/activate.php | tail -2
php_run scripts/wc_seed.php | tail -3

cat <<'NOTE'

Environment ready:
  bash tests/regression.sh

NOTE
