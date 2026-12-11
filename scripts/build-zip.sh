#!/usr/bin/env bash
#
# Genera el ZIP de instalación de Renova MCP Control a partir de una referencia
# de Git (por defecto, HEAD). Solo incluye los archivos versionados que necesita
# WordPress: los de desarrollo se excluyen mediante export-ignore en .gitattributes.
#
#   bash scripts/build-zip.sh             # dist/renova-mcp-<versión>.zip desde HEAD
#   bash scripts/build-zip.sh main        # desde otra rama o etiqueta
#   bash scripts/build-zip.sh main ~/Desktop
#
# El ZIP contiene la carpeta renova-mcp/ y se puede subir en
# Plugins → Añadir nuevo → Subir plugin. MCP Adapter se instala aparte.

set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
REF="${1:-HEAD}"
OUT_DIR="${2:-$ROOT/dist}"

git -C "$ROOT" rev-parse --verify --quiet "$REF^{commit}" >/dev/null || { echo "Referencia de Git desconocida: $REF" >&2; exit 1; }

if [ "$REF" = "HEAD" ] && [ -n "$(git -C "$ROOT" status --porcelain)" ]; then
	echo "Aviso: hay cambios sin confirmar; el ZIP solo incluye lo confirmado en HEAD." >&2
fi

VERSION="$(git -C "$ROOT" show "$REF:renova-mcp.php" | sed -n 's/^ \* Version:[[:space:]]*//p' | tr -d '[:space:]')"
CONSTANT="$(git -C "$ROOT" show "$REF:renova-mcp.php" | sed -n "s/^define( 'RENOVA_MCP_VERSION', '\([^']*\)' );/\1/p")"
[ -n "$VERSION" ] && [ "$VERSION" = "$CONSTANT" ] || { echo "La cabecera Version ($VERSION) y RENOVA_MCP_VERSION ($CONSTANT) no coinciden." >&2; exit 1; }

mkdir -p "$OUT_DIR"
ZIP="$(cd "$OUT_DIR" && pwd)/renova-mcp-${VERSION}.zip"
rm -f "$ZIP"
git -C "$ROOT" archive --format=zip --prefix=renova-mcp/ -o "$ZIP" "$REF"

# Comprobaciones del paquete: archivo principal, sin archivos de desarrollo ni vendor/.
LISTING="$(unzip -Z1 "$ZIP")"
echo "$LISTING" | grep -qx 'renova-mcp/renova-mcp.php' || { echo "Falta renova-mcp/renova-mcp.php en el ZIP." >&2; exit 1; }
if echo "$LISTING" | grep -qE '^renova-mcp/(tests|scripts|docs|vendor|\.github)/'; then
	echo "El ZIP contiene archivos de desarrollo o vendor/." >&2
	exit 1
fi

CHECK="$(mktemp -d)"
trap 'rm -rf "$CHECK"' EXIT
unzip -q "$ZIP" -d "$CHECK"
while IFS= read -r file; do
	php -l "$file" >/dev/null || { echo "Error de sintaxis en $file" >&2; exit 1; }
done < <(find "$CHECK/renova-mcp" -name '*.php')

echo "$ZIP"
echo "Renova MCP Control $VERSION · $(echo "$LISTING" | grep -vc '/$') archivos · $(du -h "$ZIP" | cut -f1 | tr -d ' ')"
echo "SHA-256 $(shasum -a 256 "$ZIP" | cut -d' ' -f1)"
