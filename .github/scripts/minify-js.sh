#!/usr/bin/env bash
# Builds every .min.js of the plugin from its source, with a pinned terser.
# The CI runs it and fails if a committed .min.js differs: a minified file always matches its source.
# Usage: .github/scripts/minify-js.sh (from the root of the plugin).
set -euo pipefail
TERSER='terser@5.51.4'
status=0
while IFS= read -r min; do
  src="${min%.min.js}.js"
  [ -f "$src" ] || continue
  npx --yes "$TERSER" "$src" --compress --mangle --comments '/^!|@license|@preserve/' --output "$min" || status=1
done < <(git ls-files '*.min.js')
exit $status
