# Deploy DevFlow (Portainer, metode Repository)

Alamat: https://devflow.lameruru.web.id  |  login: lewat Portal (SSO)  |  port web 8121, database 5455 (hanya localhost server)

Push ke `main` → GitHub Actions menjalankan tes, membangun image `ghcr.io/eddyyucca/akp-devflow:latest` → (bila `AUTO_DEPLOY=true`) runner di server memanggil webhook Portainer.

## Pemasangan pertama

1. **GitHub**: buat repo (mis. `DevFlow-AKP`), lalu dari folder proyek:
   ```
   git remote add origin https://github.com/<pemilik>/DevFlow-AKP.git
   git push -u origin main
   ```
   Tab **Actions** harus hijau (tes + image terbangun). Paket `akp-devflow` di ghcr harus bisa ditarik server (jadikan publik, atau login ghcr di server).
2. **Portal** → Admin → Modul → tambah modul: kode `devflow`, nama DevFlow, URL `https://devflow.lameruru.web.id`. Salin rahasia SSO dari Integrasi, lalu Atur → **Deteksi level** (`admin`, `manager`, `member`, `viewer`) dan beri akses pengguna.
3. **Isian** (laptop): `powershell -ExecutionPolicy Bypass -File deploy\portainer\buat-isian-devflow.ps1` (Windows) atau `sh deploy/portainer/buat-isian-devflow.sh` (macOS/Linux) → membuat `DB_PASSWORD`, `APP_KEY`, meminta rahasia SSO dan token AKP Mail; hasil masuk clipboard/berkas di folder pengguna (hapus setelah dipakai).
4. **Portainer** → Stacks → Add stack → nama `devflow` → **Repository** → URL repo GitHub, branch `main`, Compose path `deploy/portainer/docker-compose.git.yml` → Environment variables → Advanced mode → tempel isian → Deploy.
5. **Cloudflare Tunnel**: `devflow.lameruru.web.id` → `http://localhost:8121`.
6. **Email**: buat token di dashboard AKP Mail > Aplikasi, isi `MAILSVC_TOKEN`. Tanpa token, notifikasi tetap muncul di aplikasi, hanya email yang tidak terkirim.
7. Uji: `https://devflow.lameruru.web.id/up`, lalu login lewat Portal.

## Auto-deploy (opsional)

Setelah runner GitHub terpasang di server: `gh variable set AUTO_DEPLOY --body true -R <pemilik>/DevFlow-AKP`, lalu tambah rahasia repo `PORTAINER_WEBHOOK_URL` (Portainer → stack → Webhooks; pakai `https://localhost:9443/api/stacks/webhooks/<id>`).

## Catatan

- Stack berisi 3 layanan: `db` (PostgreSQL), `devflow` (web; migrasi otomatis saat start), `scheduler` (`schedule:work`: snapshot progres harian, otomasi due date, ringkasan email). Tanpa `scheduler`, grafik tetap bergerak saat ada aktivitas, tetapi otomasi "melewati due date" dan ringkasan email harian tidak berjalan.
- Volume `akp_devflow_storage` berisi lampiran tugas dan `akp_devflow_pgdata` berisi database. Keduanya wajib masuk backup.
- Rahasia tidak pernah masuk repo: semua `${...}` di compose diisi di Portainer.
- Bila muncul "all predefined address pools have been fully subnetted" atau "Pool overlaps", ubah `DEVFLOW_SUBNET` di isian ke rentang yang bebas (`docker network ls`, `docker network inspect`).
