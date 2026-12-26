#!/bin/sh
# (macOS/Linux) Membuat isian stack DevFlow untuk Portainer. Hasil dicetak ke layar dan disimpan di ~/akp-devflow-isian.txt (di luar repo).
# Pakai:  sh deploy/portainer/buat-isian-devflow.sh        (rahasia SSO & token email diminta tanpa tampil di layar)
#         SSO_SECRET=... MAIL_TOKEN=... sh deploy/portainer/buat-isian-devflow.sh
set -e
OUT="${OUT:-$HOME/akp-devflow-isian.txt}"
rand_hex() { openssl rand -hex "$1"; }

[ -z "$SSO_SECRET" ] && { printf 'Rahasia SSO modul DevFlow (Portal > Modul > Integrasi): '; stty -echo; read -r SSO_SECRET; stty echo; echo; }
[ -z "$SSO_SECRET" ] && { echo "Rahasia SSO wajib diisi." >&2; exit 1; }
[ -z "${MAIL_TOKEN+x}" ] && { printf 'Token AKP Mail (kosongkan bila belum ada): '; stty -echo; read -r MAIL_TOKEN; stty echo; echo; }

# Pakai ulang kata sandi database + APP_KEY dari isian lama agar cocok dengan volume yang sudah ada.
if [ -f "$OUT" ] && [ -z "$BARU" ] && grep -q '^DB_PASSWORD=' "$OUT"; then
  DB_PASSWORD=$(grep '^DB_PASSWORD=' "$OUT" | cut -d= -f2-); APP_KEY=$(grep '^APP_KEY=' "$OUT" | cut -d= -f2-); NOTE="dipakai ulang"
else
  DB_PASSWORD=$(rand_hex 18); APP_KEY="base64:$(openssl rand -base64 32)"; NOTE="dibuat baru"
fi
{
  echo "DB_PASSWORD=$DB_PASSWORD"; echo "APP_KEY=$APP_KEY"; echo "PORTAL_SSO_SECRET=$SSO_SECRET"
  if [ -n "$MAIL_TOKEN" ]; then echo "MAILSVC_TOKEN=$MAIL_TOKEN"; else echo "MAIL_MAILER=log"; fi
} > "$OUT"
chmod 600 "$OUT"
echo "Kata sandi database dan APP_KEY $NOTE. Isian tersimpan di: $OUT"
echo "Tempel isinya di Portainer > Add stack > Repository > Environment variables > Advanced mode."
echo "Setelah selesai, simpan kata sandi di pengelola kata sandi dan hapus berkas itu."
