#!/usr/bin/env bash
# Build a WordPress-ready kh-author-suite.zip for Plugins → Add New → Upload Plugin.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
DIST="$ROOT/dist"
STAGE="$DIST/kh-author-suite"
ZIP="$DIST/kh-author-suite.zip"

rm -rf "$DIST"
mkdir -p "$STAGE"

copy_item() {
	local item="$1"
	if [[ -e "$ROOT/$item" ]]; then
		cp -a "$ROOT/$item" "$STAGE/$item"
	fi
}

copy_item "kh-author-suite.php"
copy_item "uninstall.php"
copy_item "LICENSE"
copy_item "README.md"
copy_item "includes"
copy_item "assets"
copy_item "templates"
copy_item "blocks"
copy_item "languages"

# Drop editor leftovers if any slipped in.
find "$STAGE" -name '.DS_Store' -delete
find "$STAGE" -name '*.log' -delete

(
	cd "$DIST"
	zip -rq "kh-author-suite.zip" "kh-author-suite"
)

echo "Built $ZIP"
unzip -l "$ZIP" | tail -n 5
