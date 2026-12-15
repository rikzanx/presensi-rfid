# Workspace Rules & Context — Sistem Presensi RFID (`presensi-rfid`)

## 1. Tech Stack & Environment
- **Framework:** Laravel 8 (`8.83.x`) — gunakan sintaks dan konvensi Laravel 8 (hindari fitur khusus Laravel 10/11 seperti method `casts()`).
- **PHP:** PHP 8.x
- **Database:** MySQL / MariaDB
- **Frontend:** Blade Templates, Bootstrap 5, Vanilla JavaScript (Fetch API).
- **Hardware Input Mode:** Standard USB RFID Reader (**Keyboard Wedge / HID Keyboard**). Reader mengetikkan `card_uid` ke `<input>` lalu mengirim key `Enter`. Tidak menggunakan SDK vendor atau WebSocket bridge.

## 2. Coding Conventions & Guardrails
- Gunakan indentasi **2 spasi** untuk file Blade, HTML, CSS, dan JS.
- Penamaan tabel & kolom database wajib `snake_case` (`tipe_karyawan`, `card_uid`, `target_peserta`).
- Penamaan Model Eloquent tunggal: `Person`, `PersonCard`, `Event`, `EventAttendance`.
- Gunakan Form Request (`app/Http/Requests`) untuk validasi input dan `DB::transaction()` saat menyimpan data berelasi.
- **UI Refactoring Rule:** Saat diminta merapikan tampilan/CSS, dilarang mengubah logika backend, route name, atribut `name`, `id`, maupun token `@csrf`.

## 3. Core Business Logic
- Satu `Person` memiliki `tipe_karyawan` bernilai `TKO` atau `TKNO` dan dapat memiliki lebih dari 1 kartu di `person_cards`.
- Setiap `Event` memiliki `target_peserta` bernilai `TKO`, `TKNO`, atau `ALL`.
- Perhitungan **Tidak Hadir** = Seluruh `Person` aktif (`is_active = true`) yang sesuai `target_peserta` event dikurangi `Person` yang sudah tercatat di `event_attendances` pada event tersebut.