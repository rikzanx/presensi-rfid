@extends('layouts.app')

@section('title', 'Detail & Rekap Event — ' . $event->nama_event)

@section('content')
  <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
      <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
        <h4 class="fw-bold mb-0">{{ $event->nama_event }}</h4>
        <span class="badge {{ $event->target_peserta === 'ALL' ? 'bg-primary' : ($event->target_peserta === 'TKO' ? 'bg-info text-dark' : ($event->target_peserta === 'EXTERNAL' ? 'bg-warning text-dark' : 'bg-secondary')) }}">
          Target: {{ $event->target_peserta }}
        </span>
        @if ($event->status === 'ongoing')
          <span class="badge bg-success"><i class="bi bi-broadcast me-1"></i> Ongoing</span>
        @elseif ($event->status === 'draft')
          <span class="badge bg-warning text-dark">Draft</span>
        @else
          <span class="badge bg-dark">Closed</span>
        @endif
      </div>
      <div class="text-muted small d-flex flex-wrap gap-3">
        <span><i class="bi bi-calendar3 me-1"></i> {{ $event->tanggal->format('d M Y') }}</span>
        <span>
          <i class="bi bi-clock me-1"></i> {{ \Carbon\Carbon::parse($event->waktu_mulai)->format('H:i') }}
          @if ($event->waktu_selesai)
            – {{ \Carbon\Carbon::parse($event->waktu_selesai)->format('H:i') }}
          @endif
        </span>
        @if ($event->lokasi)
          <span><i class="bi bi-geo-alt me-1"></i> {{ $event->lokasi }}</span>
        @endif
      </div>
    </div>

    <div class="d-flex flex-wrap gap-2">
      @if ($event->status === 'ongoing')
        <a href="{{ route('live-tap.show', $event) }}" class="btn btn-success">
          <i class="bi bi-upc-scan me-1"></i> Buka Live Tap Kiosk
        </a>
      @endif
      <a href="{{ route('events.export-excel', ['event' => $event->id, 'tipe_karyawan' => $filterTipe]) }}" class="btn btn-outline-success">
        <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
      </a>
      <a href="{{ route('events.edit', $event) }}" class="btn btn-outline-primary">
        <i class="bi bi-pencil me-1"></i> Edit Event
      </a>
      <form method="POST" action="{{ route('events.destroy', $event) }}" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus event ini beserta seluruh data kehadirannya?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-outline-danger">
          <i class="bi bi-trash"></i>
        </button>
      </form>
      <a href="{{ route('events.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
      </a>
    </div>
  </div>

  <!-- Statistik Ringkas -->
  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="card border-start border-4 border-primary h-100">
        <div class="card-body">
          <div class="text-muted small fw-semibold text-uppercase">Total Target Peserta</div>
          <div class="fs-2 fw-bold text-primary">{{ $totalTarget }}</div>
          <div class="small text-muted">Personel aktif kategori {{ $event->target_peserta }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card border-start border-4 border-success h-100">
        <div class="card-body">
          <div class="text-muted small fw-semibold text-uppercase">Total Hadir</div>
          <div class="fs-2 fw-bold text-success">{{ $totalHadir }} <span class="fs-6 fw-normal text-muted">({{ $persenHadir }}%)</span></div>
          <div class="small text-muted">Sudah melakukan presensi</div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card border-start border-4 border-danger h-100">
        <div class="card-body">
          <div class="text-muted small fw-semibold text-uppercase">Total Tidak Hadir</div>
          <div class="fs-2 fw-bold text-danger">{{ $totalTidakHadir }} <span class="fs-6 fw-normal text-muted">({{ $persenTidakHadir }}%)</span></div>
          <div class="small text-muted">Belum tercatat di event ini</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Pencarian & Filter Tipe Karyawan -->
  <div class="card mb-3">
    <div class="card-body py-3">
      <form method="GET" action="{{ route('events.show', $event) }}" class="row g-2 align-items-end">
        <input type="hidden" name="tab" id="activeTabInput" value="{{ $activeTab }}">
        <div class="col-md-5">
          <label for="searchInput" class="form-label small fw-semibold mb-1">Cari Nama / Nomor ID / UID Kartu</label>
          <input
            type="text"
            class="form-control form-control-sm"
            id="searchInput"
            name="search"
            value="{{ $search }}"
            placeholder="Ketik nama, nomor ID, atau UID kartu..."
          >
        </div>
        @if ($event->target_peserta === 'ALL')
          <div class="col-md-3">
            <label for="filterTipe" class="form-label small fw-semibold mb-1">Filter Tipe</label>
            <select name="tipe_karyawan" id="filterTipe" class="form-select form-select-sm" onchange="this.form.submit()">
              <option value="">Semua (TKO, TKNO & EXTERNAL)</option>
              <option value="TKO" {{ $filterTipe === 'TKO' ? 'selected' : '' }}>TKO saja</option>
              <option value="TKNO" {{ $filterTipe === 'TKNO' ? 'selected' : '' }}>TKNO saja</option>
              <option value="EXTERNAL" {{ $filterTipe === 'EXTERNAL' ? 'selected' : '' }}>EXTERNAL saja</option>
            </select>
          </div>
        @endif
        <div class="col-md-4 d-flex gap-2">
          <button type="submit" class="btn btn-sm btn-primary">
            <i class="bi bi-search me-1"></i> Cari
          </button>
          <a href="{{ route('events.show', ['event' => $event->id, 'tab' => $activeTab]) }}" class="btn btn-sm btn-outline-secondary">
            Reset
          </a>
        </div>
      </form>
    </div>
  </div>

  <!-- Tabs Hadir & Tidak Hadir -->
  <div class="card">
    <div class="card-header bg-white pt-3 pb-0">
      <ul class="nav nav-tabs card-header-tabs" id="attendanceTabs" role="tablist">
        <li class="nav-item" role="presentation">
          <button
            class="nav-link {{ $activeTab !== 'tidak-hadir' ? 'active fw-semibold' : '' }}"
            id="hadir-tab"
            data-bs-toggle="tab"
            data-bs-target="#hadir-pane"
            type="button"
            role="tab"
          >
            <i class="bi bi-check-circle-fill text-success me-1"></i> Hadir ({{ $attendances->total() }})
          </button>
        </li>
        <li class="nav-item" role="presentation">
          <button
            class="nav-link {{ $activeTab === 'tidak-hadir' ? 'active fw-semibold' : '' }}"
            id="tidak-hadir-tab"
            data-bs-toggle="tab"
            data-bs-target="#tidak-hadir-pane"
            type="button"
            role="tab"
          >
            <i class="bi bi-x-circle-fill text-danger me-1"></i> Tidak Hadir ({{ $absentPersons->total() }})
          </button>
        </li>
      </ul>
    </div>

    <div class="tab-content" id="attendanceTabsContent">
      <!-- Tab Hadir -->
      <div class="tab-pane fade {{ $activeTab !== 'tidak-hadir' ? 'show active' : '' }}" id="hadir-pane" role="tabpanel">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Waktu Tap</th>
                <th>Nomor ID</th>
                <th>Nama Personel</th>
                <th>Tipe</th>
                <th>UID Kartu</th>
                <th>Keterangan</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($attendances as $att)
                <tr>
                  <td class="font-monospace small">{{ $att->tapped_at->format('d/m/Y H:i:s') }}</td>
                  <td class="font-monospace fw-semibold">{{ $att->person->nomor_id }}</td>
                  <td>{{ $att->person->nama }}</td>
                  <td>
                    <span class="badge {{ $att->person->tipe_karyawan === 'TKO' ? 'bg-info text-dark' : ($att->person->tipe_karyawan === 'EXTERNAL' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                      {{ $att->person->tipe_karyawan }}
                    </span>
                  </td>
                  <td class="font-monospace small">
                    @if ($att->card_uid_snapshot === 'MANUAL')
                      <span class="badge bg-warning text-dark">MANUAL</span>
                    @else
                      {{ $att->card_uid_snapshot }}
                    @endif
                  </td>
                  <td class="small text-muted">{{ $att->keterangan ?: '-' }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="text-center text-muted py-4">Belum ada peserta yang tercatat hadir.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if ($attendances->hasPages())
          <div class="card-footer bg-white">
            {{ $attendances->links('pagination::bootstrap-4') }}
          </div>
        @endif
      </div>

      <!-- Tab Tidak Hadir -->
      <div class="tab-pane fade {{ $activeTab === 'tidak-hadir' ? 'show active' : '' }}" id="tidak-hadir-pane" role="tabpanel">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Nomor ID</th>
                <th>Nama Personel</th>
                <th>Tipe</th>
                <th class="text-end">Fallback Panitia</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($absentPersons as $person)
                <tr>
                  <td class="font-monospace fw-semibold">{{ $person->nomor_id }}</td>
                  <td>{{ $person->nama }}</td>
                  <td>
                    <span class="badge {{ $person->tipe_karyawan === 'TKO' ? 'bg-info text-dark' : ($person->tipe_karyawan === 'EXTERNAL' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                      {{ $person->tipe_karyawan }}
                    </span>
                  </td>
                  <td class="text-end">
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-success btn-manual-attend"
                      data-person-id="{{ $person->id }}"
                      data-person-name="{{ $person->nama }}"
                      data-person-nomor="{{ $person->nomor_id }}"
                      data-bs-toggle="modal"
                      data-bs-target="#manualAttendanceModal"
                    >
                      <i class="bi bi-person-check me-1"></i> Catat Hadir Manual
                    </button>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" class="text-center text-success py-4">
                    <i class="bi bi-check-all me-1"></i> Seluruh target peserta sudah tercatat hadir!
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if ($absentPersons->hasPages())
          <div class="card-footer bg-white">
            {{ $absentPersons->links('pagination::bootstrap-4') }}
          </div>
        @endif
      </div>
    </div>
  </div>

  <!-- Modal Catat Hadir Manual -->
  <div class="modal fade" id="manualAttendanceModal" tabindex="-1" aria-labelledby="manualAttendanceModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <form method="POST" action="{{ route('events.manual-attendance', $event) }}">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title fw-bold" id="manualAttendanceModalLabel">Catat Hadir Manual</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="person_id" id="manual_person_id">
            <div class="alert alert-light border mb-3">
              <div class="small text-muted">Personel:</div>
              <div class="fw-bold" id="manual_person_label">-</div>
            </div>
            <div class="mb-3">
              <label for="manual_keterangan" class="form-label fw-semibold">Keterangan <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control"
                id="manual_keterangan"
                name="keterangan"
                placeholder="Contoh: Lupa membawa kartu RFID / kartu rusak"
                required
              >
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-success">
              <i class="bi bi-check-circle me-1"></i> Simpan Kehadiran
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    document.getElementById('hadir-tab').addEventListener('shown.bs.tab', function () {
      document.getElementById('activeTabInput').value = 'hadir';
    });
    document.getElementById('tidak-hadir-tab').addEventListener('shown.bs.tab', function () {
      document.getElementById('activeTabInput').value = 'tidak-hadir';
    });

    document.querySelectorAll('.btn-manual-attend').forEach(function (btn) {
      btn.addEventListener('click', function () {
        document.getElementById('manual_person_id').value = btn.dataset.personId;
        document.getElementById('manual_person_label').textContent = btn.dataset.personNomor + ' — ' + btn.dataset.personName;
        document.getElementById('manual_keterangan').value = '';
      });
    });
  </script>
@endpush
