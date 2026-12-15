# Implementation Roadmap (`presensi-rfid`)

- [ ] **Phase 1: Database & Seeders**
  - [ ] Buat migrations untuk `persons`, `person_cards`, `events`, dan `event_attendances`.
  - [ ] Buat Models beserta relasi Eloquent (`Person hasMany PersonCard`, `Event hasMany EventAttendance`, dll).
  - [ ] Buat Seeder data dummy personel `TKO` & `TKNO` beserta masing-masing 1–2 kartu RFID.
- [ ] **Phase 2: Master Person & Multi-Card Management**
  - [ ] Buat CRUD `Person` dengan pencarian & filter `TKO`/`TKNO`.
  - [ ] Buat fitur tambah/hapus/nonaktifkan multiple kartu RFID per personel (input langsung dari USB reader keyboard wedge).
- [ ] **Phase 3: Event & Attendance Recap**
  - [ ] Buat CRUD `Event` dengan pilihan `target_peserta` (`TKO`, `TKNO`, `ALL`).
  - [ ] Buat halaman detail Event dengan Tab **Hadir** dan Tab **Tidak Hadir**, serta tombol fallback *Catat Hadir Manual*.
- [ ] **Phase 4: Live Tap Kiosk Mode (USB Keyboard Wedge)**
  - [ ] Buat halaman *Live Tap* dengan input auto-focus + auto-submit saat reader mengirim `Enter`.
  - [ ] Buat endpoint `POST /events/{event}/tap` dengan validasi: kartu tidak terdaftar (404/422), kartu nonaktif (422), salah target `TKO`/`TKNO` (422), duplikat tap (409), dan tap valid (200).
  - [ ] Tambahkan umpan balik visual (card profil hijau/kuning/merah) dan suara notifikasi (Web Audio API beep tanpa file mp3 eksternal).