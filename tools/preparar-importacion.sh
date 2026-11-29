#!/usr/bin/env bash
# Genera las 9 partes de noticias cogiendo las fotos de otra dirección (p. ej. la copia de la
# web antigua en un subdominio). Uso:  ./tools/preparar-importacion.sh https://antigua.amuma.org
set -euo pipefail
cd "$(dirname "$0")/.."
BASE="${1%/}"
[ -n "$BASE" ] || { echo "Uso: $0 https://subdominio.amuma.org"; exit 1; }
TMP="$(mktemp)"
sed "s#https://amuma.org/wp-content/uploads/#${BASE}/wp-content/uploads/#g" importar/amuma-noticias.xml > "$TMP"
rm -rf importar/partes-desde-copia
python3 -I tools/dividir-noticias.py "$TMP" importar/partes-desde-copia 15
rm -f "$TMP"
echo "Partes generadas en importar/partes-desde-copia (fotos desde ${BASE})"
