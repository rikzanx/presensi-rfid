@extends('layouts.app')

@section('title', 'Edit Event')

@section('content')
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h4 class="fw-bold mb-1">Edit Event</h4>
      <p class="text-muted small mb-0">Perbarui detail jadwal, target peserta, atau status sesi.</p>
    </div>
    <a href="{{ route('events.show', $event) }}" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
  </div>

  <div class="card">
    <div class="card-body p-4">
      <form method="POST" action="{{ route('events.update', $event) }}">
        @csrf
        @method('PUT')
        <div class="row g-3">
          <div class="col-md-8">
            <label for="nama_event" class="form-label fw-semibold">Nama Event <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="nama_event" name="nama_event" value="{{ old('nama_event', $event->nama_event) }}" required>
          </div>

          <div class="col-md-4">
            <label for="lokasi" class="form-label fw-semibold">Lokasi</label>
            <input type="text" class="form-control" id="lokasi" name="lokasi" value="{{ old('lokasi', $event->lokasi) }}">
          </div>

          <div class="col-md-4">
            <label for="tanggal" class="form-label fw-semibold">Tanggal <span class="text-danger">*</span></label>
            <input type="date" class="form-control" id="tanggal" name="tanggal" value="{{ old('tanggal', $event->tanggal->format('Y-m-d')) }}" required>
          </div>

          <div class="col-md-4">
            <label for="waktu_mulai" class="form-label fw-semibold">Waktu Mulai <span class="text-danger">*</span></label>
            <input type="time" class="form-control" id="waktu_mulai" name="waktu_mulai" value="{{ old('waktu_mulai', \Carbon\Carbon::parse($event->waktu_mulai)->format('H:i')) }}" required>
          </div>

          <div class="col-md-4">
            <label for="waktu_selesai" class="form-label fw-semibold">Waktu Selesai</label>
            <input type="time" class="form-control" id="waktu_selesai" name="waktu_selesai" value="{{ old('waktu_selesai', $event->waktu_selesai ? \Carbon\Carbon::parse($event->waktu_selesai)->format('H:i') : '') }}">
          </div>

          <div class="col-md-6">
            <label for="target_peserta" class="form-label fw-semibold">Target Peserta <span class="text-danger">*</span></label>
            <select class="form-select" id="target_peserta" name="target_peserta" required>
              <option value="ALL" {{ old('target_peserta', $event->target_peserta) === 'ALL' ? 'selected' : '' }}>ALL (Semua Personel Aktif: TKO + TKNO + EXTERNAL)</option>
              <option value="TKO" {{ old('target_peserta', $event->target_peserta) === 'TKO' ? 'selected' : '' }}>TKO saja</option>
              <option value="TKNO" {{ old('target_peserta', $event->target_peserta) === 'TKNO' ? 'selected' : '' }}>TKNO saja</option>
              <option value="EXTERNAL" {{ old('target_peserta', $event->target_peserta) === 'EXTERNAL' ? 'selected' : '' }}>EXTERNAL saja</option>
            </select>
          </div>

          <div class="col-md-6">
            <label for="status" class="form-label fw-semibold">Status Event <span class="text-danger">*</span></label>
            <select class="form-select" id="status" name="status" required>
              <option value="draft" {{ old('status', $event->status) === 'draft' ? 'selected' : '' }}>Draft (Persiapan)</option>
              <option value="ongoing" {{ old('status', $event->status) === 'ongoing' ? 'selected' : '' }}>Ongoing (Siap Live Tap)</option>
              <option value="closed" {{ old('status', $event->status) === 'closed' ? 'selected' : '' }}>Closed (Selesai)</option>
            </select>
          </div>

          <div class="col-12">
            <label for="deskripsi" class="form-label fw-semibold">Deskripsi / Catatan</label>
            <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3">{{ old('deskripsi', $event->deskripsi) }}</textarea>
          </div>
        </div>

        <div class="mt-4 d-flex justify-content-between">
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-save me-1"></i> Simpan Perubahan
            </button>
            <a href="{{ route('events.show', $event) }}" class="btn btn-outline-secondary">Batal</a>
          </div>
        </div>
      </form>
    </div>
  </div>
@endsection
