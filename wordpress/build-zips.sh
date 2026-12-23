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
pack() { zip -qr -X "dist/$1" "$2" -x '*/.DS_Store' '*/node_modules/*'; }
pack 1-ak-brand-core.zip ak-brand-core
pack 2-ak-studio.zip ak-studio
pack 3-ak-launch-content-new-sites-only.zip ak-launch-content
ls -lh dist/*.zip
