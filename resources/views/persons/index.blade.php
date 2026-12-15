@extends('layouts.app')

@section('title', 'Master Personel & Kartu RFID')

@section('content')
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
      <h4 class="fw-bold mb-1">Master Personel & Kartu RFID</h4>
      <p class="text-muted small mb-0">Kelola data karyawan (TKO / TKNO) beserta kepemilikan multi-kartu RFID.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <button type="button" class="btn btn-outline-info" data-bs-toggle="modal" data-bs-target="#syncHikvisionModal">
        <i class="bi bi-arrow-repeat me-1"></i> Sinkron Hikvision
      </button>
      <a href="{{ route('persons.import.form') }}" class="btn btn-outline-success">
        <i class="bi bi-file-earmark-excel me-1"></i> Import Excel
      </a>
      <a href="{{ route('persons.create') }}" class="btn btn-primary">
        <i class="bi bi-person-plus-fill me-1"></i> Tambah Personel
      </a>
    </div>
  </div>

  @php
    $syncStatus = \Illuminate\Support\Facades\Cache::get('hikvision_sync_status');
  @endphp

  @if ($syncStatus)
    @php
      $syncAlertClass = $syncStatus['state'] === 'completed'
        ? 'alert-success'
        : ($syncStatus['state'] === 'failed' ? 'alert-danger' : 'alert-info');
    @endphp
    <div class="alert {{ $syncAlertClass }} alert-dismissible fade show" role="alert">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
          <i class="bi bi-arrow-repeat me-1"></i>
          <strong>Status Sinkron Hikvision ({{ strtoupper($syncStatus['state']) }}):</strong>
          {{ $syncStatus['message'] }}
        </div>
        <span class="small opacity-75">{{ $syncStatus['updated_at'] ?? '' }}</span>
      </div>
      @if (!empty($syncStatus['warnings']))
        <ul class="mb-0 mt-2 small">
          @foreach ($syncStatus['warnings'] as $warn)
            <li>{{ $warn }}</li>
          @endforeach
        </ul>
      @endif
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  <div class="card mb-4">
    <div class="card-body">
      <form method="GET" action="{{ route('persons.index') }}" class="row g-2 align-items-end">
        <div class="col-md-5">
          <label for="search" class="form-label small fw-semibold">Cari Nama / NIK / UID Kartu</label>
          <input
            type="text"
            class="form-control"
            id="search"
            name="search"
            value="{{ $search }}"
            placeholder="Ketik nama, nomor ID, atau UID kartu..."
          >
        </div>
        <div class="col-md-3">
          <label for="tipe_karyawan" class="form-label small fw-semibold">Tipe Karyawan</label>
          <select class="form-select" id="tipe_karyawan" name="tipe_karyawan">
            <option value="">Semua (TKO, TKNO & EXTERNAL)</option>
            <option value="TKO" {{ $tipe === 'TKO' ? 'selected' : '' }}>TKO</option>
            <option value="TKNO" {{ $tipe === 'TKNO' ? 'selected' : '' }}>TKNO</option>
            <option value="EXTERNAL" {{ $tipe === 'EXTERNAL' ? 'selected' : '' }}>EXTERNAL</option>
          </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-search me-1"></i> Filter
          </button>
          <a href="{{ route('persons.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Nomor ID</th>
            <th>Nama Lengkap</th>
            <th>Tipe</th>
            <th>Status</th>
            <th>Kartu RFID</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($persons as $person)
            <tr>
              <td class="font-monospace fw-semibold">{{ $person->nomor_id }}</td>
              <td>{{ $person->nama }}</td>
              <td>
                <span class="badge {{ $person->tipe_karyawan === 'TKO' ? 'bg-info text-dark' : ($person->tipe_karyawan === 'EXTERNAL' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                  {{ $person->tipe_karyawan }}
                </span>
              </td>
              <td>
                @if ($person->is_active)
                  <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif</span>
                @else
                  <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Nonaktif</span>
                @endif
              </td>
              <td>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                  {{ $person->active_cards_count }} aktif / {{ $person->cards_count }} total
                </span>
              </td>
              <td class="text-end">
                <div class="btn-group btn-group-sm">
                  <a href="{{ route('persons.show', $person) }}" class="btn btn-outline-primary" title="Kelola Kartu">
                    <i class="bi bi-credit-card me-1"></i> Kartu
                  </a>
                  <a href="{{ route('persons.edit', $person) }}" class="btn btn-outline-secondary" title="Edit">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <form method="POST" action="{{ route('persons.destroy', $person) }}" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus personel {{ $person->nama }}?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger" title="Hapus">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="text-center text-muted py-4">
                Belum ada data personel yang sesuai.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($persons->hasPages())
      <div class="card-footer bg-white">
        {{ $persons->links('pagination::bootstrap-4') }}
      </div>
    @endif
  </div>

  <!-- Modal Sinkronisasi Hikvision -->
  <div class="modal fade" id="syncHikvisionModal" tabindex="-1" aria-labelledby="syncHikvisionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <form method="POST" action="{{ route('persons.sync-hikvision') }}">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title fw-bold" id="syncHikvisionModalLabel">
              <i class="bi bi-arrow-repeat me-1 text-info"></i> Sinkronisasi Data Hikvision
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <p class="small text-muted">
              Proses sinkronisasi berjalan di balik layar menggunakan <strong>Queue Database</strong>.
              Departemen <code>All Departments/External</code> (dan sub-nya) otomatis diberi kategori <strong>EXTERNAL</strong>.
              Data yang sudah ada di lokal (<code>nomor_id</code> sama) hanya ditambahkan kartu RFID-nya tanpa mengubah tipe <code>TKO</code>/<code>TKNO</code>/<code>EXTERNAL</code>.
            </p>
            <div class="mb-3">
              <label for="default_tipe_karyawan" class="form-label fw-semibold small">Role / Tipe Default (Non-External)</label>
              <select class="form-select" id="default_tipe_karyawan" name="default_tipe_karyawan" required>
                <option value="TKNO" selected>TKNO (Default)</option>
                <option value="TKO">TKO</option>
                <option value="EXTERNAL">EXTERNAL</option>
              </select>
              <div class="form-text">Digunakan untuk personel baru di luar departemen External.</div>
            </div>
            <div class="mb-3">
              <label for="card_format" class="form-label fw-semibold small">Format Nomor Kartu di Hikvision</label>
              <select class="form-select" id="card_format" name="card_format" required>
                @foreach (\App\Services\RfidConverter::formats() as $key => $label)
                  <option value="{{ $key }}" {{ $key === 'hikperson' ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-info text-dark fw-semibold">
              <i class="bi bi-cloud-download me-1"></i> Mulai Sinkronisasi
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection
