#!/usr/bin/env bash
#
# build-release.sh — bangun artefak rilis `modul-banksampah` (ZIP).
#
# Bentuk artefak = git-archive ber-wrapper `OpenSID-modul-banksampah-<sha>/...`,
# kompatibel dengan marketplace Layanan dan `App\Services\Module\ModuleManager`
# (extractPackage men-strip wrapper → `Modules/BankSampah`).
#
# ⚠️  IonCube: modul WAJIB dienkripsi ionCube sebelum distribusi publik;
#     encoder tidak tersedia di lingkungan dev → skrip menghasilkan ZIP POLOS
#     + penanda `*.PLAIN-UNENCRYPTED`. Jalankan ulang di lingkungan rilis
#     ber-encoder untuk artefak final (sama seperti modul Pelanggan).
set -euo pipefail

NAME="BankSampah"
OUT="${1:-./dist}"
SHA="$(git rev-parse --short HEAD)"
WRAP="OpenSID-modul-banksampah-${SHA}"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

mkdir -p "$OUT"
OUT="$(cd "$OUT" && pwd)"   # absolutkan agar aman lintas-cd

# 1) Ekspor pohon terlacak ke wrapper dir (hormati .gitattributes export-ignore).
git archive --format=tar --prefix="${WRAP}/" HEAD | tar -xf - -C "$STAGE"

# 2) Langkah enkripsi ionCube (placeholder — JANGAN dianggap final).
ENCRYPTED=0
if command -v ioncube_encoder >/dev/null 2>&1; then
    echo "⚠️  [ioncube] encoder terdeteksi, tapi langkah encode BELUM diimplementasi (TODO)."
    echo "    Artefak tetap POLOS sampai langkah ini diisi."
else
    echo "ℹ️  [ioncube] encoder tidak tersedia — ZIP POLOS (dev build)."
fi

# 3) Zip.
ZIP="${OUT}/OpenSID-modul-banksampah-${SHA}${ENCRYPTED:+}$( [ "$ENCRYPTED" = 0 ] && echo '.PLAIN-UNENCRYPTED' ).zip"
(cd "$STAGE" && zip -qr "$ZIP" "$WRAP")

echo "✅ Artefak: $ZIP"
unzip -l "$ZIP" | head -8
