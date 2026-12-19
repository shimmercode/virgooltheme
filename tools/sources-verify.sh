#!/usr/bin/env bash
#
# Inventories the source packages supplied for integration.
#
# Expects archives or extracted directories under ./sources/ (git-ignored):
#   sources/woodmart*.zip | sources/woodmart/
#   sources/woodmart-core*.zip | sources/woodmart-core/
#   sources/parskala*.zip | sources/parskala/
#   sources/elementor*.zip | sources/elementor/          (optional)
#   sources/elementor-pro*.zip | sources/elementor-pro/  (optional)
#
# Reports: integrity, version header, file counts, key subsystem presence,
# ionCube detection and SHA256. It never modifies the sources.
#
set -uo pipefail

cd "$(dirname "$0")/.."
ROOT="$PWD"
SRC="$ROOT/sources"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

error=0

say() { printf '%s\n' "$*"; }
hr() { printf '%s\n' "------------------------------------------------------------"; }

if [[ ! -d "$SRC" ]]; then
	say "No sources/ directory found at $SRC"
	say "Create it and place the licensed packages there (see docs/project/SOURCE-INTAKE.md)."
	exit 2
fi

# find_target <slug> [exclude-substring]
# Prints the best match: directory first, then zip. Excludes names containing
# the exclude substring (e.g. "core" so woodmart-core is not taken as the theme).
find_target() {
	local slug="$1"
	local exclude="${2:-}"
	local matches=() path base
	while IFS= read -r path; do
		[[ -z "$path" ]] && continue
		base="$(basename "$path")"
		if [[ -n "$exclude" && "${base,,}" == *"$exclude"* ]]; then
			continue
		fi
		matches+=("$path")
	done < <(find "$SRC" -maxdepth 1 -iname "*${slug}*" | sort)

	for path in "${matches[@]:-}"; do
		[[ -d "$path" ]] && { printf '%s\n' "$path"; return 0; }
	done
	for path in "${matches[@]:-}"; do
		[[ "$path" == *.zip ]] && { printf '%s\n' "$path"; return 0; }
	done
	return 1
}

# materialise <path> -> prints a directory containing the package root
materialise() {
	local path="$1"
	if [[ -d "$path" ]]; then printf '%s\n' "$path"; return 0; fi
	local name
	name="$(basename "$path" .zip)"
	local out="$TMP/$name"
	mkdir -p "$out"
	unzip -qo "$path" -d "$out" || { say "  !! unzip failed"; return 1; }
	# Descend into a single wrapper directory if present.
	local entries
	entries=$(find "$out" -mindepth 1 -maxdepth 1 | wc -l)
	if [[ "$entries" -eq 1 ]] && [[ -d "$(find "$out" -mindepth 1 -maxdepth 1)" ]]; then
		find "$out" -mindepth 1 -maxdepth 1 -type d | head -1
	else
		printf '%s\n' "$out"
	fi
}

# header_field <dir> <field> -> reads a value from the theme or plugin header
header_field() {
	local dir="$1" field="$2" file="" value=""
	if [[ -f "$dir/style.css" ]]; then
		file="$dir/style.css"
	elif [[ -f "$dir/plugin.php" ]]; then
		file="$dir/plugin.php"
	else
		file="$(find "$dir" -maxdepth 1 -name '*.php' -print0 2>/dev/null | xargs -0 grep -l -m1 'Plugin Name:' 2>/dev/null | head -1)"
	fi
	[[ -z "$file" ]] && { printf 'n/a\n'; return; }
	value="$(sed -n "s/.*${field}:[[:space:]]*//p" "$file" | head -1 | tr -d '\r' | sed 's/[[:space:]]*$/ /' | xargs)"
	[[ -z "$value" ]] && value="n/a"
	printf '%s\n' "$value"
}

inspect() {
	local label="$1" slug="$2" required="$3" exclude="${4:-}"
	hr
	local target
	target="$(find_target "$slug" "$exclude")"

	if [[ -z "$target" ]]; then
		if [[ "$required" == "required" ]]; then
			say "[MISSING] $label  (no file/dir matching *$slug* in sources/)"
			error=1
		else
			say "[optional, absent] $label"
		fi
		return
	fi

	local dir
	dir="$(materialise "$target")" || { say "[UNREADABLE] $label at $target"; error=1; return; }

	say "[FOUND] $label"
	say "  path          : ${target#$ROOT/}"
	if [[ -f "$dir/style.css" ]]; then
		say "  name          : $(header_field "$dir" 'Theme Name') (theme)"
	else
		say "  name          : $(header_field "$dir" 'Plugin Name') (plugin)"
	fi
	say "  version       : $(header_field "$dir" 'Version')"
	say "  requires      : PHP $(header_field "$dir" 'Requires PHP')  /  WP $(header_field "$dir" 'Requires at least')"
	say "  files         : $(find "$dir" -type f | wc -l)"
	say "  php files     : $(find "$dir" -type f -name '*.php' | wc -l)"
	say "  size          : $(du -sh "$dir" 2>/dev/null | cut -f1)"
	say "  style.css     : $( [[ -f "$dir/style.css" ]] && echo yes || echo no )"
	say "  woocommerce/  : $( [[ -d "$dir/woocommerce" ]] && echo "yes ($(find "$dir/woocommerce" -name '*.php' | wc -l) templates)" || echo no )"
	say "  inc/ or includes/: $( [[ -d "$dir/inc" || -d "$dir/includes" ]] && echo yes || echo no )"
	say "  elementor code: $(grep -rl --include='*.php' -m1 'elementor' "$dir" 2>/dev/null | wc -l) files mentioning elementor"
	say "  ionCube       : $(grep -rl --include='*.php' -m1 'ionCube\|ioncube_loader' "$dir" 2>/dev/null | wc -l) files"
	if [[ -f "$target" ]]; then
		say "  archive sha256: $(sha256sum "$target" | cut -d' ' -f1)"
	fi
}

say "VIRGOL source inventory — $(date -u '+%Y-%m-%dT%H:%M:%SZ')"
say "sources dir: ${SRC#$ROOT/}"

inspect "WoodMart theme"        woodmart        required  "-core"
inspect "WoodMart Core plugin"  woodmart-core   required  ""
inspect "ParsKala"              parskala        required  ""
inspect "Elementor"             elementor       optional  "-pro"
inspect "Elementor Pro"         elementor-pro   optional  ""

hr
if [[ "$error" -eq 0 ]]; then
	say "All required sources present."
else
	say "Some required sources are missing — integration cannot start until they are supplied."
fi
exit "$error"
