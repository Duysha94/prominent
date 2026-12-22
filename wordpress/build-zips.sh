#!/usr/bin/env bash
# Build the installable ZIPs into dist/. Install them in the order of their numbers.
set -euo pipefail
cd "$(dirname "$0")"
mkdir -p dist
rm -f dist/*.zip
pack() { zip -qr -X "dist/$1" "$2" -x '*/.DS_Store' '*/node_modules/*'; }
pack 1-ak-brand-core.zip ak-brand-core
pack 2-ak-studio.zip ak-studio
pack 3-ak-launch-content-new-sites-only.zip ak-launch-content
ls -lh dist/*.zip
