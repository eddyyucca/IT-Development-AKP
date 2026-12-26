#!/bin/sh
# Dijalankan setiap kontainer start. Pengaturan (.env) datang dari environment kontainer, bukan dari image.
set -e
cd /var/www/html

# Peran layanan (web / pekerja antrian / penjadwal) memakai pengaturan penuh. Perintah lain (mis. key:generate, tinker)
# langsung dijalankan apa adanya, jadi "php artisan key:generate --show" bisa dipakai sebelum APP_KEY ada.
case "$1 $2 $3" in
    "apache2-foreground  "|"php artisan queue:work"|"php artisan schedule:work") ;;
    *) exec runuser -u www-data -- "$@" ;;
esac

if [ -z "$APP_KEY" ]; then
    echo "APP_KEY belum diisi. Buat dengan: docker run --rm <image> php artisan key:generate --show" >&2
    exit 1
fi

# Volume baru dimiliki root; pastikan www-data bisa menulis.
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
[ -d public/uploads ] && chown -R www-data:www-data public/uploads 2>/dev/null || true

# Konfigurasi dikunci dari environment kontainer ini (cepat). Route tidak di-cache karena ada route berbentuk closure.
runuser -u www-data -- php artisan config:cache
# View cache hanya optimasi: bila gagal (mis. modul tanpa folder views) aplikasi tetap harus menyala.
runuser -u www-data -- php artisan view:cache || echo "peringatan: view:cache dilewati" >&2

# Struktur database ikut diperbarui otomatis setiap kali versi baru dijalankan (push -> image baru -> kontainer start).
# Hanya satu kontainer (web) yang boleh memigrasi, supaya tidak berebut. Database yang baru menyala diberi beberapa kali kesempatan.
# Bila tetap gagal, kontainer berhenti dengan pesan jelas di log (docker logs) dan Docker mencoba lagi: aplikasi tidak jalan di atas skema setengah jadi.
if [ "$AUTO_MIGRATE" = "true" ] && [ "$1" = "apache2-foreground" ]; then
    tries=0
    until runuser -u www-data -- php artisan migrate --force; do
        tries=$((tries + 1))
        if [ "$tries" -ge 5 ]; then
            echo "GAGAL memigrasi database setelah $tries percobaan. Lihat pesan error di atas." >&2
            exit 1
        fi
        echo "Migrasi database gagal (percobaan $tries dari 5), mengulang 5 detik lagi..." >&2
        sleep 5
    done
    # Menu dan data tersimpan di cache database: bersihkan supaya menu / halaman baru langsung muncul.
    runuser -u www-data -- php artisan cache:clear || echo "peringatan: cache:clear dilewati" >&2
fi

# Web berjalan sebagai root lalu menurunkan hak ke www-data (Apache); perintah lain langsung sebagai www-data.
if [ "$1" = "apache2-foreground" ]; then
    exec "$@"
fi
exec runuser -u www-data -- "$@"
