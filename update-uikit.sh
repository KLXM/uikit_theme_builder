#!/bin/bash
# UIkit Theme Builder – UIkit aktualisieren
#
#   ./update-uikit.sh [Version]      z. B. ./update-uikit.sh 3.25.31   (ohne Angabe: neueste 3.x)
#
# Holt das npm-Paket von UIkit und übernimmt:
#   src/less                 → sources/uikit/less
#   src/images/backgrounds   → sources/uikit/images/backgrounds   (für data-uri() im LESS)
#   dist/js, dist/css        → assets/compiled_uikit/ (eigene Dateien wie uikit-icons-custom.js bleiben)
# und kompiliert assets/compiled_uikit/css/uikit.styles(.min).css mit less.php neu (inkl. LessCompat-Selbsttest).
# Braucht: npm, php, composer-Abhängigkeiten in vendor/.

set -euo pipefail

ADDON_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
VERSION="${1:-$(npm view 'uikit@^3' version | tail -1 | awk '{print $NF}' | tr -d "'")}"
if [[ ! $VERSION =~ ^3\.[0-9]+\.[0-9]+$ ]]; then
    echo "Ungültige Version: $VERSION (erwartet 3.x.y)" >&2
    exit 1
fi

TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
echo "UIkit $VERSION holen …"
(cd "$TMP" && npm pack "uikit@$VERSION" --silent >/dev/null && tar xzf "uikit-$VERSION.tgz")
PKG="$TMP/package"

echo "LESS-Quellen und Hintergrundbilder …"
rm -rf "$ADDON_DIR/sources/uikit/less" "$ADDON_DIR/sources/uikit/images/backgrounds"
mkdir -p "$ADDON_DIR/sources/uikit/images"
cp -R "$PKG/src/less" "$ADDON_DIR/sources/uikit/less"
cp -R "$PKG/src/images/backgrounds" "$ADDON_DIR/sources/uikit/images/backgrounds"
sed -i.bak -E "s/v3\.[0-9]+\.[0-9]+/v$VERSION/g" "$ADDON_DIR/sources/uikit/README.md" && rm -f "$ADDON_DIR/sources/uikit/README.md.bak"

echo "JavaScript und Standard-CSS …"
OUT="$ADDON_DIR/assets/compiled_uikit"
mkdir -p "$OUT/js/components" "$OUT/css"
for f in uikit uikit-core uikit-icons; do
    cp "$PKG/dist/js/$f.js" "$PKG/dist/js/$f.min.js" "$OUT/js/"
done
cp "$PKG/dist/js/components/"*.js "$OUT/js/components/"
for f in uikit uikit-core uikit-rtl; do
    cp "$PKG/dist/css/$f.css" "$PKG/dist/css/$f.min.css" "$OUT/css/"
done

echo "uikit.styles neu kompilieren (less.php) …"
cd "$ADDON_DIR"
UIKIT_VERSION="$VERSION" php -d memory_limit=1G -r '
require "vendor/autoload.php"; require "lib/LessCompat.php";
$status = UikitThemeBuilder\LessCompat::ensure();
if (!UikitThemeBuilder\LessCompat::selfTest()) { fwrite(STDERR, "less.php kann moderne Selektoren nicht: " . json_encode($status) . "\n"); exit(1); }
foreach (["uikit.styles.css" => false, "uikit.styles.min.css" => true] as $out => $min) {
    $p = new Less_Parser(["compress" => $min]);
    $p->parseFile("sources/uikit/less/uikit.theme.less", "/");
    file_put_contents("assets/compiled_uikit/css/$out", "/*! UIkit " . getenv("UIKIT_VERSION") . " | https://www.getuikit.com | (c) 2014 - " . date("Y") . " YOOtheme | MIT License */\n" . $p->getCss());
    echo "  $out\n";
}'

echo "Fertig: UIkit $VERSION. Im Backend die Themes neu kompilieren."
