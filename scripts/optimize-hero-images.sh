#!/usr/bin/env bash
# Generate WebP siblings for default hero images. Run after deploy or from project root.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
UP="$ROOT/uploads"
QUALITY=82

if ! command -v cwebp >/dev/null 2>&1; then
  echo "cwebp not found. Install: brew install webp" >&2
  exit 1
fi

HERO=(
  "ENTRY.jpg"
  "1228_HARESHBHAI_LIVING_5.jpg"
  "1159-VISALBHAI RAMPARIYA-5.jpg"
  "LIVING 01.jpg"
  "1523-HARSHITBHAI-5_ER.jpg.jpeg"
)

for f in "${HERO[@]}"; do
  src="$UP/$f"
  if [[ ! -f "$src" ]]; then
    echo "skip (missing): $f"
    continue
  fi
  base="${src%.*}"
  out="${base}.webp"
  cwebp -q "$QUALITY" "$src" -o "$out"
  echo "ok: $f -> $(basename "$out")"
done

echo "Done. Upload WebP files to live server uploads/ via FTP."
