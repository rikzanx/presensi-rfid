@extends('layouts.app')

@section('title', 'Daftar Event & Presensi')

@section('content')
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
      <h4 class="fw-bold mb-1">Daftar Event & Presensi</h4>
      <p class="text-muted small mb-0">Kelola kegiatan, jalankan mode Live Tap RFID, dan pantau rekapitulasi kehadiran.</p>
    </div>
    <a href="{{ route('events.create') }}" class="btn btn-primary">
      <i class="bi bi-plus-circle-fill me-1"></i> Buat Event Baru
    </a>
  </div>

  <div class="card mb-4">
    <div class="card-body">
      <form method="GET" action="{{ route('events.index') }}" class="row g-2 align-items-end">
        <div class="col-md-4">
          <label for="search" class="form-label small fw-semibold">Cari Nama Event / Lokasi</label>
          <input type="text" class="form-control" id="search" name="search" value="{{ $search }}" placeholder="Ketik judul event atau lokasi...">
        </div>
        <div class="col-md-3">
          <label for="target_peserta" class="form-label small fw-semibold">Target Peserta</label>
          <select class="form-select" id="target_peserta" name="target_peserta">
            <option value="">Semua Target</option>
            <option value="TKO" {{ $target === 'TKO' ? 'selected' : '' }}>TKO</option>
            <option value="TKNO" {{ $target === 'TKNO' ? 'selected' : '' }}>TKNO</option>
            <option value="EXTERNAL" {{ $target === 'EXTERNAL' ? 'selected' : '' }}>EXTERNAL</option>
            <option value="ALL" {{ $target === 'ALL' ? 'selected' : '' }}>ALL (Semua)</option>
          </select>
        </div>
        <div class="col-md-2">
          <label for="status" class="form-label small fw-semibold">Status</label>
          <select class="form-select" id="status" name="status">
            <option value="">Semua</option>
            <option value="draft" {{ $status === 'draft' ? 'selected' : '' }}>Draft</option>
            <option value="ongoing" {{ $status === 'ongoing' ? 'selected' : '' }}>Ongoing</option>
            <option value="closed" {{ $status === 'closed' ? 'selected' : '' }}>Closed</option>
          </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-search me-1"></i> Filter
          </button>
          <a href="{{ route('events.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
      </form>
    </div>
  </div>

  <div class="row g-3">
    @forelse ($events as $event)
      <div class="col-md-6 col-lg-4">
        <div class="card h-100">
          <div class="card-body d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
              <div class="d-flex flex-wrap gap-1">
                <span class="badge {{ $event->target_peserta === 'ALL' ? 'bg-primary' : ($event->target_peserta === 'TKO' ? 'bg-info text-dark' : ($event->target_peserta === 'EXTERNAL' ? 'bg-warning text-dark' : 'bg-secondary')) }}">
                  Target: {{ $event->target_peserta }}
                </span>
                @if ($event->auto_collect_enabled)
                  <span class="badge bg-info text-dark">
                    <i class="bi bi-arrow-repeat me-1"></i> Auto-Collect ({{ count($event->subscribed_door_codes ?? []) }} Door)
                  </span>
                @endif
              </div>
              @if ($event->status === 'ongoing')
                <span class="badge bg-success"><i class="bi bi-broadcast me-1"></i> Ongoing</span>
              @elseif ($event->status === 'draft')
                <span class="badge bg-warning text-dark">Draft</span>
              @else
                <span class="badge bg-dark">Closed</span>
              @endif
            </div>

            <h5 class="fw-bold mb-1">{{ $event->nama_event }}</h5>
            @if ($event->lokasi)
              <p class="text-muted small mb-2"><i class="bi bi-geo-alt me-1"></i>{{ $event->lokasi }}</p>
            @endif

            <div class="small text-muted mb-3">
              <div><i class="bi bi-calendar3 me-1"></i> {{ $event->tanggal->format('d M Y') }}</div>
              <div>
                <i class="bi bi-clock me-1"></i> {{ \Carbon\Carbon::parse($event->waktu_mulai)->format('H:i') }}
                @if ($event->waktu_selesai)
                  – {{ \Carbon\Carbon::parse($event->waktu_selesai)->format('H:i') }}
                @endif
              </div>
              <div class="mt-1 text-dark fw-semibold">
                <i class="bi bi-person-check me-1 text-success"></i> {{ $event->attendances_count }} Hadir
              </div>
            </div>

            <div class="mt-auto d-flex flex-wrap gap-2 pt-2 border-top">
              <a href="{{ route('events.show', $event) }}" class="btn btn-sm btn-outline-primary flex-grow-1">
                <i class="bi bi-bar-chart-line me-1"></i> Detail & Rekap
              </a>
              @if ($event->status === 'ongoing')
                <a href="{{ route('live-tap.show', $event) }}" class="btn btn-sm btn-success">
                  <i class="bi bi-upc-scan me-1"></i> Live Tap
                </a>
              @endif
              <a href="{{ route('events.edit', $event) }}" class="btn btn-sm btn-outline-secondary" title="Edit Event">
                <i class="bi bi-pencil"></i>
              </a>
            </div>
          </div>
        </div>
      </div>
    @empty
      <div class="col-12">
        <div class="card">
          <div class="card-body text-center text-muted py-5">
            <i class="bi bi-calendar-x fs-1 d-block mb-2"></i>
            Belum ada event yang dibuat. Klik <strong>Buat Event Baru</strong> untuk memulai.
          </div>
        </div>
      </div>
    @endforelse
  </div>

  @if ($events->hasPages())
    <div class="mt-4">
      {{ $events->links('pagination::bootstrap-4') }}
    </div>
  @endif
@endsection
