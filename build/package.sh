#!/usr/bin/env bash
#
# Build the installable TZ Portfolio package from a checkout.
#
# The zip holds what tz_portfolio.xml installs: the manifest, the install
# script, the language files, the administrator "services" folder and the
# "setup" folder (the setup wizard together with setup/packages, which the
# wizard copies into Joomla).
#
# Usage: build/package.sh [output-dir]      (default: dist)
# Prints the path of the zip it wrote on the last line of stdout.

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
OUT_DIR="${1:-$ROOT/dist}"
mkdir -p "$OUT_DIR"
OUT_DIR="$(cd "$OUT_DIR" && pwd)"

VERSION="$(php -r '$x = simplexml_load_file($argv[1]); echo trim((string) $x->version);' "$ROOT/tz_portfolio.xml")"
if [ -z "$VERSION" ]; then
  echo "Could not read <version> from tz_portfolio.xml" >&2
  exit 1
fi

STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

cp "$ROOT/tz_portfolio.xml" "$ROOT/script.php" "$ROOT/LICENSE" "$STAGE/"
cp -R "$ROOT/languages" "$ROOT/services" "$ROOT/setup" "$STAGE/"

# Drop development leftovers that must never ship.
find "$STAGE" \( -name node_modules -o -name .git -o -name .DS_Store -o -name '*.log' \) -prune -exec rm -rf {} +

# Every file the manifest names must be in the package.
php -r '
    $stage    = $argv[1];
    $manifest = simplexml_load_file($stage . "/tz_portfolio.xml");
    $missing  = [];
    $need     = [(string) $manifest->scriptfile];
    foreach ($manifest->administration->files->folder as $folder) {
        $need[] = (string) $folder;
    }
    foreach ($manifest->xpath("//languages") as $languages) {
        foreach ($languages->language as $language) {
            $need[] = (string) $languages["folder"] . "/" . (string) $language;
        }
    }
    foreach ($need as $path) {
        if (!file_exists($stage . "/" . $path)) {
            $missing[] = $path;
        }
    }
    if ($missing) {
        fwrite(STDERR, "Named in tz_portfolio.xml but missing: " . implode(", ", $missing) . "\n");
        exit(1);
    }
' "$STAGE"

ZIP="$OUT_DIR/com_tz_portfolio_v$VERSION.zip"
rm -f "$ZIP"
(cd "$STAGE" && zip -qr -X "$ZIP" .)

echo "Built $(du -h "$ZIP" | cut -f1) package for TZ Portfolio $VERSION"
echo "$ZIP"
