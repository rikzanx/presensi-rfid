# Database Schema Blueprint

## 1. `persons`
- `id` (PK)
- `nomor_id` (string, unique) — NIK / Nomor Induk Karyawan
- `nama` (string)
- `tipe_karyawan` (enum: `'TKO'`, `'TKNO'`)
- `is_active` (boolean, default: `true`)
- `timestamps`

## 2. `person_cards`
- `id` (PK)
- `person_id` (FK -> `persons.id`, `onDelete('cascade')`)
- `card_uid` (string, unique) — UID kartu hasil normalisasi (trimmed, uppercase)
- `label` (string, nullable) — Contoh: "Kartu Utama", "Kartu Cadangan"
- `is_active` (boolean, default: `true`)
- `timestamps`

## 3. `events`
- `id` (PK)
- `nama_event` (string)
- `deskripsi` (text, nullable)
- `lokasi` (string, nullable)
- `tanggal` (date)
- `waktu_mulai` (time)
- `waktu_selesai` (time, nullable)
- `target_peserta` (enum: `'TKO'`, `'TKNO'`, `'ALL'`)
- `status` (enum: `'draft'`, `'ongoing'`, `'closed'`, default: `'draft'`)
- `timestamps`

## 4. `event_attendances`
- `id` (PK)
- `event_id` (FK -> `events.id`, `onDelete('cascade')`)
- `person_id` (FK -> `persons.id`, `onDelete('restrict')`)
- `person_card_id` (FK -> `person_cards.id`, nullable, `onDelete('set null')`)
- `card_uid_snapshot` (string)
- `tapped_at` (timestamp)
- `keterangan` (string, nullable)
- **Constraint:** `UNIQUE(['event_id', 'person_id'])`