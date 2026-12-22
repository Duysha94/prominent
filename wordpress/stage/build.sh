#!/usr/bin/env bash
# Build the front page's 3D stage into the theme. Sources: wordpress/stage/src.
set -euo pipefail
cd "$(dirname "$0")"
../../node_modules/.bin/esbuild src/index.js --bundle --minify --format=iife --target=es2020 --legal-comments=none \
	--banner:js='/* AK Studio stage. Built from wordpress/stage/src with wordpress/stage/build.sh */' \
	--outfile=../ak-studio/assets/js/stage.js --log-level=warning
