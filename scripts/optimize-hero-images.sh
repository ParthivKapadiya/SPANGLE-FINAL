#!/usr/bin/env bash
# Generate LCP-friendly hero variants. Upload outputs to live uploads/ via FTP.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
UP="$ROOT/uploads"
QUALITY=82
WEBP_Q=82

resize_jpg() {
  local src="$1"
  local width="$2"
  local out="$3"
  php -r '
    $src=$argv[1]; $width=(int)$argv[2]; $out=$argv[3]; $q=(int)$argv[4];
    $img=@imagecreatefromjpeg($src);
    if(!$img){fwrite(STDERR,"skip resize: $src\n"); exit(0);}
    $w=imagesx($img); $h=imagesy($img);
    if($w<=$width){copy($src,$out); exit(0);}
    $nh=(int)round($h*$width/$w);
    $d=imagecreatetruecolor($width,$nh);
    imagecopyresampled($d,$img,0,0,0,0,$width,$nh,$w,$h);
    imagejpeg($d,$out,$q);
  ' "$src" "$width" "$out" "$QUALITY"
}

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
  stem="${src%.*}"
  resize_jpg "$src" 1280 "${stem}-1280w.jpg"
  echo "ok: ${f} -> $(basename "${stem}-1280w.jpg") ($(wc -c < "${stem}-1280w.jpg" | tr -d ' ') bytes)"
  if command -v cwebp >/dev/null 2>&1; then
    cwebp -q "$WEBP_Q" "$src" -o "${stem}.webp" >/dev/null
    echo "ok: ${f} -> $(basename "${stem}.webp")"
  fi
done

echo "Done. FTP uploads/ENTRY-1280w.jpg (and .webp if generated) to production."
