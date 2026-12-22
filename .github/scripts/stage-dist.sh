#!/usr/bin/env bash
# Copy only the files that ship to users (matches the release zip layout) into $1/info-cards.
# Used by CI for PHP lint, PHPCS and Plugin Check, so dev files (src, tools, the old zips, node_modules,
# .claude, .github) are not scanned.
set -euo pipefail

OUT="${1:?usage: stage-dist.sh <out-dir>}/info-cards"
SRC="$(cd "$(dirname "$0")/../.." && pwd)"

rm -rf "$OUT"
mkdir -p "$OUT"

for item in info-cards.php uninstall.php readme.txt build assets includes languages; do
	if [ -e "$SRC/$item" ]; then
		cp -R "$SRC/$item" "$OUT/"
	else
		echo "::warning::stage-dist: $item not found"
	fi
done

echo "Staged dist at $OUT"
find "$OUT" -maxdepth 1 | sort
