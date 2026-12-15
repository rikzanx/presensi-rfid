@extends('layouts.app')

@section('title', 'Tambah Personel')

@section('content')
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h4 class="fw-bold mb-1">Tambah Personel Baru</h4>
      <p class="text-muted small mb-0">Isi data personel dan opsional langsung daftarkan kartu RFID pertama.</p>
    </div>
    <a href="{{ route('persons.index') }}" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
  </div>

  <div class="card">
    <div class="card-body p-4">
      <form method="POST" action="{{ route('persons.store') }}">
        @csrf
        <div class="row g-3">
          <div class="col-md-4">
            <label for="nomor_id" class="form-label fw-semibold">Nomor ID / NIK <span class="text-danger">*</span></label>
            <input type="text" class="form-control font-monospace" id="nomor_id" name="nomor_id" value="{{ old('nomor_id') }}" placeholder="Contoh: TKO-005" required>
          </div>

          <div class="col-md-5">
            <label for="nama" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="nama" name="nama" value="{{ old('nama') }}" placeholder="Nama lengkap personel" required>
          </div>

          <div class="col-md-3">
            <label for="tipe_karyawan" class="form-label fw-semibold">Tipe Karyawan <span class="text-danger">*</span></label>
            <select class="form-select" id="tipe_karyawan" name="tipe_karyawan" required>
              <option value="">-- Pilih --</option>
              <option value="TKO" {{ old('tipe_karyawan') === 'TKO' ? 'selected' : '' }}>TKO</option>
              <option value="TKNO" {{ old('tipe_karyawan') === 'TKNO' ? 'selected' : '' }}>TKNO</option>
              <option value="EXTERNAL" {{ old('tipe_karyawan') === 'EXTERNAL' ? 'selected' : '' }}>EXTERNAL</option>
            </select>
          </div>

          <div class="col-12">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }}>
              <label class="form-check-label" for="is_active">Personel Aktif (wajib hadir pada event baru)</label>
            </div>
          </div>

          <hr class="my-3">

          <div class="col-12">
            <h6 class="fw-bold mb-1"><i class="bi bi-credit-card me-1"></i> Kartu RFID Pertama (Opsional)</h6>
            <p class="text-muted small mb-0">
              Arahkan kursor ke kolom UID lalu tempelkan kartu ke USB reader. Nilai otomatis dikonversi ke format standar <strong>Hik Person (10-digit decimal)</strong>.
            </p>
          </div>

          <div class="col-md-4">
            <label for="input_format" class="form-label fw-semibold">Format Output Reader</label>
            <select class="form-select" id="input_format" name="input_format">
              @foreach ($formats as $key => $label)
                <option value="{{ $key }}" {{ old('input_format', 'hikperson') === $key ? 'selected' : '' }}>{{ $label }}</option>
              @endforeach
            </select>
          </div>

          <div class="col-md-4">
            <label for="card_uid" class="form-label fw-semibold">UID Kartu RFID</label>
            <input type="text" class="form-control font-monospace" id="card_uid" name="card_uid" value="{{ old('card_uid') }}" placeholder="Tempelkan kartu atau ketik UID...">
          </div>

          <div class="col-md-4">
            <label for="card_label" class="form-label fw-semibold">Label Kartu</label>
            <input type="text" class="form-control" id="card_label" name="card_label" value="{{ old('card_label', 'Kartu Utama') }}" placeholder="Contoh: Kartu Utama">
          </div>
        </div>

        <div class="mt-4 d-flex gap-2">
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-save me-1"></i> Simpan Personel
          </button>
          <a href="{{ route('persons.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
      </form>
    </div>
  </div>
@endsection
