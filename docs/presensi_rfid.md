# Product Requirements Document (PRD)

**Nama Produk:** Sistem Presensi Event Berbasis RFID (`presensi-rfid`)

**Versi Dokumen:** 1.1

**Tanggal:** 15 Desember 2026

**Tech Stack Utama:** Laravel 8 (PHP), MySQL/MariaDB, Bootstrap 5 / Blade, Vanilla JS (Fetch API), Standard USB RFID Reader (HID Keyboard Wedge)

## 1. Ringkasan Eksekutif & Tujuan

Sistem **Presensi RFID** adalah aplikasi web internal untuk mencatat kehadiran personel pada berbagai kegiatan/event (seperti apel, sosialisasi, pelatihan, rapat, atau *safety briefing*) menggunakan kartu RFID melalui **Standard USB RFID Reader** (mode *HID Keyboard Wedge*).

### Tujuan Utama

1. Menggantikan pencatatan presensi manual/kertas pada setiap event dengan pemindaian (*tap*) kartu RFID secara *real-time* langsung di browser tanpa memerlukan aplikasi *bridge* atau driver tambahan.

2. Mendukung kepemilikan **lebih dari satu kartu RFID per personel** (misalnya ID Card utama, kartu cadangan, atau kartu akses sementara) yang tetap terhubung ke satu identitas personel yang sama.

3. Menyediakan filter target peserta pada tiap event berdasarkan klasifikasi kepegawaian (**TKO**, **TKNO**, atau **All Person**) sehingga rekap **Hadir** vs **Tidak Hadir** terhitung otomatis dan akurat.

## 2. Target Pengguna & Hak Akses (Role)

| Role | Deskripsi Tugas | Hak Akses Utama | 
| :--- | :--- | :--- | 
| **Admin** | Pengelola master data personel, kartu RFID, dan konfigurasi sistem. | CRUD `persons` & `person_cards`, impor data personel, kelola user operator, kelola seluruh event & laporan. | 
| **Operator Pos / Panitia Event** | Petugas lapangan yang mengoperasikan laptop & USB RFID reader saat event berlangsung. | Membuat/memilih event aktif, menjalankan layar *Live Tap Presensi*, melihat status tap masuk, export laporan kehadiran. | 

## 3. Ruang Lingkup Fitur (Functional Requirements)

### 3.1. Manajemen Master Personel (`persons`)

* Menyimpan data induk personel dengan atribut:

  * `nama` (Nama lengkap personel)

  * `nomor_id` (NIK / Nomor Induk Pegawai — unik)

  * `tipe_karyawan` (`TKO` atau `TKNO`)

  * `status_aktif` (Aktif / Nonaktif — personel nonaktif tidak ikut dihitung sebagai wajib hadir pada event baru)

* Mendukung pencarian cepat berdasarkan `nama`, `nomor_id`, atau nomor kartu yang terdaftar, serta fitur **Import Excel/CSV** untuk migrasi data massal.

### 3.2. Manajemen Multi-Kartu RFID (`person_cards`)

* Satu personel dapat memiliki **1 atau lebih kartu RFID** (`1-to-Many`).

* Setiap record kartu menyimpan:

  * `card_uid` (Nomor unik kartu yang sudah dinormalisasi formatnya—trimmed & uppercase—unik di seluruh sistem agar tidak ada 1 kartu dimiliki 2 orang)

  * `label` (Contoh: *Kartu Utama*, *Kartu Cadangan*, *KIB Sementara*)

  * `is_active` (Boolean — kartu yang hilang/rusak dapat dinonaktifkan tanpa menghapus riwayat presensi lama)

* Form tambah kartu menyediakan kolom input siap pindai (*auto-focus*): admin cukup mengarahkan kursor ke kolom UID lalu menempelkan kartu ke USB reader agar nomor UID otomatis terisi.

### 3.3. Manajemen Event (`events`)

* Admin/Operator dapat membuat jadwal/sesi event dengan parameter:

  * `nama_event` (Contoh: *Apel Pagi Bulanan*, *Sosialisasi K3*, *Briefing Pengamanan*)

  * `tanggal` & `waktu_mulai` – `waktu_selesai`

  * `lokasi` (Opsional)

  * `target_peserta` (Enum: `TKO`, `TKNO`, `ALL`)

  * `status` (`draft`, `ongoing`, `closed`)

* **Aturan Target Peserta:**

  * Jika `target_peserta = TKO`, daftar wajib hadir otomatis mengambil seluruh personel aktif bertipe **TKO**.

  * Jika `target_peserta = TKNO`, daftar wajib hadir otomatis mengambil seluruh personel aktif bertipe **TKNO**.

  * Jika `target_peserta = ALL`, daftar wajib hadir mengambil gabungan **TKO + TKNO** aktif.

### 3.4. Layar Live Tap Presensi (Kiosk Mode — Keyboard Wedge)

* Antarmuka layar penuh (*clean UI*) untuk laptop pos yang terhubung ke **USB RFID Reader standar** (plug-and-play).

* **Alur Pemindaian:**

  1. Petugas membuka halaman *Live Tap* untuk event yang berstatus `ongoing`.

  2. Halaman menjaga kolom input UID tetap dalam kondisi *auto-focus* (`autofocus` + *auto-refocus* jika fokus berpindah).

  3. Peserta menempelkan kartu RFID ke reader; perangkat mengetikkan deretan UID kartu dan otomatis menekan tombol **`Enter`**.

  4. JavaScript menangkap event `Enter`, mengosongkan kolom input untuk tap berikutnya, dan mengirim `card_uid` via AJAX (`fetch`) ke endpoint Laravel.

  5. **Validasi Bisnis:**

     * **Kartu tidak terdaftar / nonaktif:** Tampilkan peringatan visual merah & suara beep error (*"Kartu tidak dikenali / tidak aktif"*).

     * **Tipe karyawan tidak sesuai target event:** Misalnya event khusus `TKO`, tetapi yang tap adalah `TKNO` $\rightarrow$ tampilkan notifikasi *"Event ini khusus personel TKO"* (opsi konfigurasi: tolak tap atau catat sebagai peserta tamu/lintas kategori).

     * **Sudah pernah tap di event yang sama (Duplikat):** Tampilkan info kuning *"Sudah tercatat hadir pada pukul HH:mm:ss"* tanpa menggandakan baris data.

     * **Valid:** Simpan timestamp ke `event_attendances`, tampilkan kartu profil singkat di layar (Nama, Nomor ID, Tipe TKO/TKNO, Jam Masuk) disertai indikator hijau & bunyi beep sukses.

### 3.5. Monitoring & Rekapitulasi Kehadiran (Hadir vs Tidak Hadir)

* Halaman detail setiap event menampilkan ringkasan statistik secara *real-time*:

  * **Total Target Peserta** (sesuai filter `TKO` / `TKNO` / `ALL`)

  * **Total Hadir** (jumlah & persentase)

  * **Total Tidak Hadir** (jumlah & persentase)

* **Tab / Filter Daftar Peserta pada Event:**

  * **Tab Hadir:** Menampilkan personel sesuai target yang sudah melakukan tap, lengkap dengan waktu tap (`tapped_at`) dan nomor kartu yang digunakan (`card_uid_snapshot`).

  * **Tab Tidak Hadir:** Menampilkan selisih antara daftar personel aktif sesuai `target_peserta` event dengan personel yang belum tercatat di `event_attendances`.

  * **Filter Tambahan:** Filter berdasarkan `tipe_karyawan` (`TKO` / `TKNO`) saat event bertipe `ALL`.

* **Export Laporan:** Unduh rekap per event ke format **Excel (`.xlsx`)** dan **PDF** (terpisah atau gabungan sheet Hadir & Tidak Hadir).

## 4. Desain Skema Database (ERD & Tabel)

```
[persons] 1 ──────< * [person_cards]
    │
    │ 1
    │
    ▼ *
[event_attendances] * >────── 1 [events]
```

### 4.1. Tabel `persons`

| Kolom | Tipe Data | Keterangan | 
| :--- | :--- | :--- | 
| `id` | `BIGINT UNSIGNED` (PK) | Auto increment | 
| `nomor_id` | `VARCHAR(50)` (UNIQUE) | NIK / ID Karyawan | 
| `nama` | `VARCHAR(150)` | Nama lengkap | 
| `tipe_karyawan` | `ENUM('TKO', 'TKNO')` | Klasifikasi karyawan | 
| `is_active` | `BOOLEAN` (Default: `true`) | Status aktif personel | 
| `created_at` / `updated_at` | `TIMESTAMP` | Audit timestamp | 

### 4.2. Tabel `person_cards`

| Kolom | Tipe Data | Keterangan | 
| :--- | :--- | :--- | 
| `id` | `BIGINT UNSIGNED` (PK) | Auto increment | 
| `person_id` | `BIGINT UNSIGNED` (FK) | Relasi ke `persons.id` (`ON DELETE CASCADE`) | 
| `card_uid` | `VARCHAR(64)` (UNIQUE) | UID kartu yang telah dinormalisasi formatnya | 
| `label` | `VARCHAR(100)` (Nullable) | Keterangan kartu (misal: *Utama*, *Cadangan*) | 
| `is_active` | `BOOLEAN` (Default: `true`) | Status kartu aktif/blokir | 
| `created_at` / `updated_at` | `TIMESTAMP` | Audit timestamp | 

### 4.3. Tabel `events`

| Kolom | Tipe Data | Keterangan | 
| :--- | :--- | :--- | 
| `id` | `BIGINT UNSIGNED` (PK) | Auto increment | 
| `nama_event` | `VARCHAR(200)` | Judul kegiatan/event | 
| `deskripsi` | `TEXT` (Nullable) | Catatan tambahan event | 
| `lokasi` | `VARCHAR(150)` (Nullable) | Tempat pelaksanaan | 
| `tanggal` | `DATE` | Tanggal pelaksanaan | 
| `waktu_mulai` | `TIME` | Jam mulai | 
| `waktu_selesai` | `TIME` (Nullable) | Jam selesai | 
| `target_peserta` | `ENUM('TKO', 'TKNO', 'ALL')` | Penentu populasi wajib hadir | 
| `status` | `ENUM('draft', 'ongoing', 'closed')` | Status sesi presensi | 
| `created_at` / `updated_at` | `TIMESTAMP` | Audit timestamp | 

### 4.4. Tabel `event_attendances`

| Kolom | Tipe Data | Keterangan | 
| :--- | :--- | :--- | 
| `id` | `BIGINT UNSIGNED` (PK) | Auto increment | 
| `event_id` | `BIGINT UNSIGNED` (FK) | Relasi ke `events.id` (`ON DELETE CASCADE`) | 
| `person_id` | `BIGINT UNSIGNED` (FK) | Relasi ke `persons.id` (`ON DELETE RESTRICT`) | 
| `person_card_id` | `BIGINT UNSIGNED` (FK, Nullable) | Kartu spesifik yang dipakai saat tap | 
| `card_uid_snapshot` | `VARCHAR(64)` | Simpan UID mentah saat tap untuk audit log | 
| `tapped_at` | `TIMESTAMP` | Waktu presensi masuk | 
| `keterangan` | `VARCHAR(255)` (Nullable) | Opsional (misal: input manual oleh panitia jika lupa bawa kartu) | 
| *Unique Constraint* | `UNIQUE(event_id, person_id)` | Mencegah 1 orang tercatat ganda di event yang sama | 

## 5. Kebutuhan Non-Fungsional & Integrasi Hardware

1. **Kecepatan Respon Tap:** Proses validasi dari kartu ditempel hingga umpan balik muncul di layar maksimal **< 500 ms** menggunakan request AJAX (`fetch`) tanpa reload halaman.

2. **Mekanisme Auto-Focus Input Reader:** Halaman *Live Tap* wajib menjaga fokus kursor tetap berada di input pemindaian (`autofocus` serta listener `blur` / `click` di area layar) agar pembacaan dari USB RFID reader keyboard wedge tidak meleset saat petugas menyentuh layar.

3. **Normalisasi Format UID Kartu:** Semua pembacaan UID melewati satu *helper/service* normalisasi (trim whitespace, hapus karakter newline, uppercase) sebelum disimpan maupun dicocokkan ke database.

4. **Umpan Balik Audio Visual Tanpa Eksternal File:** Menggunakan **Web Audio API** bawaan browser untuk menghasilkan nada beep sukses/gagal secara instan tanpa bergantung pada pemuatan file `.mp3`/`.wav`.

5. **Fallback Input Manual:** Jika terjadi kendala teknis pada kartu fisik peserta di lapangan, panitia memiliki tombol *"Catat Hadir Manual"* pada tab **Tidak Hadir** dengan wajib mengisi kolom `keterangan`.

## 6. Rencana Tahapan Pengembangan (Milestone)

* **Fase 1 (Database & Master Data):** Setup migrasi Laravel 8, CRUD `persons`, manajemen multi-kartu `person_cards`, dan fitur import data personel.

* **Fase 2 (Modul Event & Rekapitulasi):** CRUD `events` dengan filter `TKO`/`TKNO`/`ALL`, query perhitungan *Hadir* vs *Tidak Hadir*, serta export Excel/PDF.

* **Fase 3 (Live Tap Kiosk UI & Pengujian Reader):** Pembuatan halaman *Live Tap* mode *Keyboard Wedge* dengan auto-focus input, audio feedback Web Audio API, serta pengujian tap beruntun dengan USB RFID reader.