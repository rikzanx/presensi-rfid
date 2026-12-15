@extends('layouts.app')

@section('title', 'Edit Personel')

@section('content')
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h4 class="fw-bold mb-1">Edit Personel</h4>
      <p class="text-muted small mb-0">Perbarui informasi dasar personel.</p>
    </div>
    <a href="{{ route('persons.show', $person) }}" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
  </div>

  <div class="card">
    <div class="card-body p-4">
      <form method="POST" action="{{ route('persons.update', $person) }}">
        @csrf
        @method('PUT')
        <div class="row g-3">
          <div class="col-md-4">
            <label for="nomor_id" class="form-label fw-semibold">Nomor ID / NIK <span class="text-danger">*</span></label>
            <input type="text" class="form-control font-monospace" id="nomor_id" name="nomor_id" value="{{ old('nomor_id', $person->nomor_id) }}" required>
          </div>

          <div class="col-md-5">
            <label for="nama" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="nama" name="nama" value="{{ old('nama', $person->nama) }}" required>
          </div>

          <div class="col-md-3">
            <label for="tipe_karyawan" class="form-label fw-semibold">Tipe Karyawan <span class="text-danger">*</span></label>
            <select class="form-select" id="tipe_karyawan" name="tipe_karyawan" required>
              <option value="TKO" {{ old('tipe_karyawan', $person->tipe_karyawan) === 'TKO' ? 'selected' : '' }}>TKO</option>
              <option value="TKNO" {{ old('tipe_karyawan', $person->tipe_karyawan) === 'TKNO' ? 'selected' : '' }}>TKNO</option>
              <option value="EXTERNAL" {{ old('tipe_karyawan', $person->tipe_karyawan) === 'EXTERNAL' ? 'selected' : '' }}>EXTERNAL</option>
            </select>
          </div>

          <div class="col-12">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $person->is_active) ? 'checked' : '' }}>
              <label class="form-check-label" for="is_active">Personel Aktif</label>
            </div>
          </div>
        </div>

        <div class="mt-4 d-flex gap-2">
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-save me-1"></i> Simpan Perubahan
          </button>
          <a href="{{ route('persons.show', $person) }}" class="btn btn-outline-secondary">Batal</a>
        </div>
      </form>
    </div>
  </div>
@endsection
