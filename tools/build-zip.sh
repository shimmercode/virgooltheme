#!/usr/bin/env bash
#
# Builds the customer-installable package: dist/virgol-theme.zip
# The archive contains a single top-level folder named "virgol", which is what
# WordPress expects for theme installation.
#
set -euo pipefail

cd "$(dirname "$0")/.."

THEME_DIR="virgol"
VERSION="$(awk -F': *' '/^Version:/{print $2; exit}' "$THEME_DIR/style.css" | tr -d '\r')"

if [[ -z "${VERSION}" ]]; then
	echo "Could not read the theme version from $THEME_DIR/style.css" >&2
	exit 1
fi

mkdir -p dist
rm -f dist/virgol-theme.zip dist/virgol-theme.zip.sha256

# Exclude development-only files from the shipped package.
zip -rq dist/virgol-theme.zip "$THEME_DIR" \
	-x '*.DS_Store' \
	-x '__MACOSX*' \
	-x '*.git*' \
	-x '*.map' \
	-x '*.scss' \
	-x "$THEME_DIR/tests/*"

(
	cd dist
	sha256sum virgol-theme.zip > virgol-theme.zip.sha256
)

echo "Version: ${VERSION}"
echo "Archive: dist/virgol-theme.zip ($(du -h dist/virgol-theme.zip | cut -f1))"
echo "SHA256:  $(cut -d' ' -f1 dist/virgol-theme.zip.sha256)"
echo "Files:   $(unzip -l dist/virgol-theme.zip | tail -1)"
echo "Integrity: $(unzip -t dist/virgol-theme.zip >/dev/null && echo OK || echo FAILED)"
echo "Theme header version check: $(unzip -p dist/virgol-theme.zip virgol/style.css | awk -F': *' '/^Version:/{print $2}')"
