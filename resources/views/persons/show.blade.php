@extends('layouts.app')

@section('title', 'Detail Personel & Kartu RFID')

@section('content')
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
      <h4 class="fw-bold mb-1">{{ $person->nama }}</h4>
      <div class="d-flex align-items-center gap-2 small text-muted">
        <span class="font-monospace fw-semibold text-dark">{{ $person->nomor_id }}</span>
        <span>&bull;</span>
        <span class="badge {{ $person->tipe_karyawan === 'TKO' ? 'bg-info text-dark' : ($person->tipe_karyawan === 'EXTERNAL' ? 'bg-warning text-dark' : 'bg-secondary') }}">{{ $person->tipe_karyawan }}</span>
        @if ($person->is_active)
          <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif</span>
        @else
          <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Nonaktif</span>
        @endif
      </div>
    </div>
    <div class="d-flex gap-2">
      <a href="{{ route('persons.edit', $person) }}" class="btn btn-outline-primary">
        <i class="bi bi-pencil me-1"></i> Edit Profil
      </a>
      <a href="{{ route('persons.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Daftar Personel
      </a>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-lg-5">
      <div class="card">
        <div class="card-header bg-white py-3">
          <h6 class="fw-bold mb-0"><i class="bi bi-plus-circle me-1 text-primary"></i> Tambah Kartu RFID</h6>
        </div>
        <div class="card-body">
          <p class="text-muted small">
            Kolom UID otomatis fokus untuk pemindaian <strong>USB RFID Reader (Keyboard Wedge)</strong>. Semua format input akan dikonversi ke standar <strong>Hik Person (10-digit decimal)</strong>.
          </p>
          <form method="POST" action="{{ route('persons.cards.store', $person) }}" id="addCardForm">
            @csrf
            <div class="mb-3">
              <label for="input_format" class="form-label small fw-semibold">Format Output Reader</label>
              <select class="form-select" id="input_format" name="input_format" required>
                @foreach ($formats as $key => $label)
                  <option value="{{ $key }}" {{ old('input_format', 'hikperson') === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
              </select>
            </div>

            <div class="mb-3">
              <label for="card_uid" class="form-label small fw-semibold">UID Kartu RFID <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control form-control-lg font-monospace"
                id="card_uid"
                name="card_uid"
                value="{{ old('card_uid') }}"
                placeholder="Tempelkan kartu ke reader..."
                required
                autofocus
              >
            </div>

            <div class="mb-3">
              <label for="label" class="form-label small fw-semibold">Label Kartu</label>
              <input
                type="text"
                class="form-control"
                id="label"
                name="label"
                value="{{ old('label', 'Kartu Utama') }}"
                placeholder="Contoh: Kartu Utama, Kartu Cadangan"
              >
            </div>

            <button type="submit" class="btn btn-primary w-100">
              <i class="bi bi-credit-card-2-front me-1"></i> Daftarkan Kartu
            </button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-7">
      <div class="card">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
          <h6 class="fw-bold mb-0"><i class="bi bi-credit-card me-1 text-primary"></i> Daftar Kartu Terhubung ({{ $person->cards->count() }})</h6>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>UID (Hik Person 10-Digit)</th>
                <th>Label</th>
                <th>Status</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($person->cards as $card)
                <tr>
                  <td class="font-monospace fw-semibold">{{ $card->card_uid }}</td>
                  <td>{{ $card->label ?: '-' }}</td>
                  <td>
                    @if ($card->is_active)
                      <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif</span>
                    @else
                      <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Nonaktif</span>
                    @endif
                  </td>
                  <td class="text-end">
                    <div class="btn-group btn-group-sm">
                      <form method="POST" action="{{ route('persons.cards.toggle', [$person, $card]) }}" class="d-inline">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn {{ $card->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}" title="{{ $card->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                          <i class="bi {{ $card->is_active ? 'bi-slash-circle' : 'bi-check-circle' }}"></i>
                          {{ $card->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                      </form>
                      <form method="POST" action="{{ route('persons.cards.destroy', [$person, $card]) }}" class="d-inline" onsubmit="return confirm('Hapus kartu {{ $card->card_uid }}? Riwayat presensi lama tetap tersimpan.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger" title="Hapus Kartu">
                          <i class="bi bi-trash"></i>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" class="text-center text-muted py-4">
                    Personel ini belum memiliki kartu RFID terdaftar.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    (function () {
      const formatSelect = document.getElementById('input_format');
      const cardUidInput = document.getElementById('card_uid');
      const storageKey = 'presensi_rfid_input_format';

      const savedFormat = localStorage.getItem(storageKey);
      if (savedFormat && formatSelect.querySelector(`option[value="${savedFormat}"]`)) {
        formatSelect.value = savedFormat;
      }

      formatSelect.addEventListener('change', function () {
        localStorage.setItem(storageKey, formatSelect.value);
        cardUidInput.focus();
      });
    })();
  </script>
@endpush
