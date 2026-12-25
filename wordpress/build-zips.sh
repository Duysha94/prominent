#!/usr/bin/env bash
# Build the installable ZIPs into dist/. Install them in the order of their numbers.
# The plugin, the theme and the launch content always carry one version:
#   ./build-zips.sh          checks that they do
#   ./build-zips.sh 3.6.1    writes the new version into all three first
set -euo pipefail
cd "$(dirname "$0")"

if [ -n "${1:-}" ]; then
	[[ "$1" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "A version looks like 3.6.1" >&2; exit 1; }
	sed -i.bak -E "s/^( \* Version: +)[0-9.]+/\1$1/; s/(define\( '(AK_BRAND_CORE|AK_LAUNCH|AK_STUDIO)_VERSION', ')[0-9.]+/\1$1/; s/^(Version: +)[0-9.]+/\1$1/" \
		ak-brand-core/ak-brand-core.php ak-launch-content/ak-launch-content.php ak-studio/style.css ak-studio/functions.php
	rm -f ak-brand-core/ak-brand-core.php.bak ak-launch-content/ak-launch-content.php.bak ak-studio/style.css.bak ak-studio/functions.php.bak
fi

versions=$(sed -nE "s/^ \* Version: +([0-9.]+).*/\1/p; s/^Version: +([0-9.]+).*/\1/p; s/.*AK_(BRAND_CORE|LAUNCH|STUDIO)_VERSION', '([0-9.]+)'.*/\2/p" \
	ak-brand-core/ak-brand-core.php ak-launch-content/ak-launch-content.php ak-studio/style.css ak-studio/functions.php)
if [ "$(wc -l <<<"$versions")" -ne 6 ] || [ "$(sort -u <<<"$versions" | wc -l)" -ne 1 ]; then
	echo "The plugin, the theme and the launch content must carry the same version. Found:" >&2
	echo "$versions" >&2
	exit 1
fi
echo "Version $(sort -u <<<"$versions")"

mkdir -p dist
rm -f dist/*.zip
out="$PWD/dist"
stage=$(mktemp -d)
trap 'rm -rf "$stage"' EXIT
cp -R ak-brand-core ak-studio ak-launch-content "$stage/"
cd "$stage"
find . \( -name .DS_Store -o -name '*.bak' \) -delete

# The list of every file with its sum: the site compares itself with it once a day (Settings → Security).
sums() { (cd "$1" && find . -type f | LC_ALL=C sort | while read -r f; do printf "\t\t'%s' => '%s',\n" "${f#./}" "$(sha256sum "$f" | cut -d' ' -f1)"; done); }
{
	printf '<?php\n// Made by build-zips.sh.\ndefined( '"'ABSPATH'"' ) || exit;\nreturn array(\n'
	printf "\t'version' => '%s',\n" "$(sort -u <<<"$versions")"
	printf "\t'plugin' => array(\n"; sums ak-brand-core; printf '\t),\n'
	printf "\t'theme' => array(\n"; sums ak-studio; printf '\t),\n'
	printf ');\n'
} > files.php
mv files.php ak-brand-core/data/files.php

pack() { zip -qr -X "$out/$1" "$2"; }
pack 1-ak-brand-core.zip ak-brand-core
pack 2-ak-studio.zip ak-studio
pack 3-ak-launch-content-new-sites-only.zip ak-launch-content
ls -lh "$out"/*.zip
