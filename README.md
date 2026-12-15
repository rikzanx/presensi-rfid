# Sistem Presensi Event Berbasis RFID (`presensi-rfid`)

Aplikasi web internal berbasis **Laravel 8** untuk pencatatan kehadiran personel pada kegiatan/event (apel, sosialisasi, pelatihan, rapat, atau *safety briefing*) menggunakan kartu RFID melalui **USB RFID Reader (HID Keyboard Wedge)** maupun **HikBridge.exe** (`DS-K1F100-D8E`).

## Fitur Utama

- **Autentikasi Admin**
  - Login admin/operator untuk mengelola master data, event, dan sesi presensi.
- **Master Personel & Multi-Kartu RFID**
  - Klasifikasi personel: `TKO`, `TKNO`, dan `EXTERNAL`.
  - Satu personel dapat memiliki lebih dari satu kartu RFID (`1-to-Many`), dengan fitur aktif/nonaktif kartu tanpa menghapus riwayat presensi lama.
  - Standarisasi penyimpanan UID kartu menggunakan format **Hik Person (10-digit decimal)** melalui `App\Services\RfidConverter` (mendukung konversi input dari `hikperson`, `readera`, `hikvision` 3D-5D, dan `hex`).
- **Import Excel & Sinkronisasi Hikvision HCP (Background Queue)**
  - **Import Excel (`.xlsx`, `.xls`, `.csv`)**: Dilengkapi template `.xlsx` siap unduh, mendukung multi-kartu per baris dengan pemisah titik koma (`;` — contoh: `2816801681;3122358692`), serta diproses di balik layar menggunakan **Laravel Database Queue** per **200 baris (chunk)**.
  - **Sinkron Hikvision HCP**: Mengambil data personel & kartu dari Hikvision Artemis API secara *background queue*. Departemen `All Departments/External` (beserta sub-nya) otomatis dikategorikan sebagai `EXTERNAL`, personel baru non-External menggunakan role default `TKNO`, dan data yang sudah ada di lokal (`nomor_id` sama) hanya ditambahkan kartunya tanpa mengubah `tipe_karyawan`.
- **Manajemen Event & Rekapitulasi Kehadiran**
  - Target peserta per event: `TKO`, `TKNO`, `EXTERNAL`, atau `ALL`.
  - Perhitungan otomatis **Total Target**, **Hadir**, dan **Tidak Hadir**, dilengkapi tab daftar Hadir/Tidak Hadir, filter kategori, serta tombol fallback **Catat Hadir Manual**.
- **Live Tap Kiosk Mode**
  - **Auto-Polling** otomatis ke `HikBridge.exe` (`http://localhost:18080/scan`) setiap `400ms` dengan jeda cooldown `2.5 detik` agar tidak terjadi *double-tap* saat kartu masih menempel.
  - Tetap mendukung **tombol manual Scan dari Reader** dan **USB Keyboard Wedge** (`autofocus` + `Enter`).
  - Umpan balik visual instan (Hijau = valid, Kuning = duplikat, Merah = ditolak) dan suara notifikasi menggunakan **Web Audio API** tanpa file audio eksternal.

## Tech Stack

- **Backend:** Laravel 8 (`8.83.x`), PHP 8.x, MySQL / MariaDB
- **Frontend:** Blade Templates, Bootstrap 5, Vanilla JavaScript (Fetch API, Web Audio API)
- **Library Tambahan:** `phpoffice/phpspreadsheet`, `guzzlehttp/guzzle`
- **Containerization:** Docker Compose (`php:8.2-fpm`, `nginx:latest`, queue worker)

---

## Instalasi Lokal

1. **Clone repository & masuk ke direktori proyek**
   ```bash
   git clone <url-repository-anda> presensi-rfid
   cd presensi-rfid
   ```

2. **Install dependensi Composer**
   ```bash
   composer install
   ```

3. **Konfigurasi Environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan konfigurasi database, queue, dan kredensial Hikvision HCP pada file `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=presensi_rfid
   DB_USERNAME=root
   DB_PASSWORD=

   QUEUE_CONNECTION=database

   HIKVISION_API_HOST=192.168.100.18
   HIKVISION_API_VERSION=v1
   HIKVISION_APP_KEY=your_app_key
   HIKVISION_APP_SECRET=your_app_secret
   ```

4. **Jalankan Migrasi & Seeder**
   ```bash
   php artisan migrate --seed
   ```
   Akun admin default hasil seeder:
   - **Email:** `admin@presensi.local`
   - **Password:** `password`

5. **Jalankan Server & Queue Worker**
   Buka dua terminal terpisah:
   ```bash
   # Terminal 1: Web Server
   php artisan serve

   # Terminal 2: Queue Worker (wajib untuk Import Excel & Sinkron Hikvision)
   php artisan queue:work --verbose --tries=3 --timeout=300
   ```

---

## Menjalankan dengan Docker Compose

Konfigurasi Docker menggunakan network eksternal `proxy-network` untuk integrasi dengan *reverse proxy* (Nginx Proxy Manager / Traefik / Caddy).

1. Pastikan network `proxy-network` sudah tersedia:
   ```bash
   docker network create proxy-network
   ```

2. Build dan jalankan container (`presensi_app`, `presensi_nginx`, dan `presensi_queue`):
   ```bash
   docker compose up -d --build
   ```

3. Jalankan migrasi & seeder di dalam container (jika belum):
   ```bash
   docker exec -it presensi_app php artisan migrate --seed
   ```

4. Arahkan *reverse proxy* Anda ke container **`presensi_nginx`** pada port **`80`**.

---

## Struktur Direktori Penting

- `app/Services/RfidConverter.php` — Normalisasi & konversi format UID kartu ke Hik Person 10-digit decimal.
- `app/Services/PersonImportService.php` & `HikvisionSyncService.php` — Integrasi API Hikvision HCP & logika sinkronisasi.
- `app/Jobs/ImportPersonsExcelJob.php` & `SyncHikvisionPersonsJob.php` — Background queue job untuk impor Excel (chunk 200 baris) dan sinkronisasi Hikvision.
- `app/Http/Controllers/LiveTapController.php` — Endpoint validasi tap presensi (`POST /events/{event}/tap`).
- `resources/views/events/live-tap.blade.php` — Antarmuka Kiosk Live Tap (Auto-Polling HikBridge & Keyboard Wedge).
