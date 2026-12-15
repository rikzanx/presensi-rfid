@extends('layouts.app')

@section('title', 'Import Data Personel (Excel)')

@section('content')
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
      <h4 class="fw-bold mb-1">Import Data Personel (Excel)</h4>
      <p class="text-muted small mb-0">Unggah file Excel (`.xlsx`, `.xls`, atau `.csv`) untuk impor massal data personel beserta kartu RFID.</p>
    </div>
    <div class="d-flex gap-2">
      <a href="{{ route('persons.import.template') }}" class="btn btn-success">
        <i class="bi bi-download me-1"></i> Download Template Excel (.xlsx)
      </a>
      <a href="{{ route('persons.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
      </a>
    </div>
  </div>

  @php
    $importStatus = \Illuminate\Support\Facades\Cache::get('excel_import_status');
  @endphp

  @if ($importStatus)
    @php
      $importAlertClass = $importStatus['state'] === 'completed'
        ? 'alert-success'
        : ($importStatus['state'] === 'failed' ? 'alert-danger' : 'alert-info');
    @endphp
    <div class="alert {{ $importAlertClass }} alert-dismissible fade show" role="alert">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
          <i class="bi bi-file-earmark-excel me-1"></i>
          <strong>Status Import Excel ({{ strtoupper($importStatus['state']) }}):</strong>
          {{ $importStatus['message'] }}
        </div>
        <span class="small opacity-75">{{ $importStatus['updated_at'] ?? '' }}</span>
      </div>
      @if (!empty($importStatus['warnings']))
        <ul class="mb-0 mt-2 small">
          @foreach ($importStatus['warnings'] as $err)
            <li>{{ $err }}</li>
          @endforeach
        </ul>
      @endif
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  <div class="row g-4">
    <div class="col-lg-6">
      <div class="card">
        <div class="card-header bg-white py-3">
          <h6 class="fw-bold mb-0"><i class="bi bi-upload me-1 text-primary"></i> Unggah File Excel</h6>
        </div>
        <div class="card-body p-4">
          <form method="POST" action="{{ route('persons.import.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="mb-3">
              <label for="file" class="form-label fw-semibold">File Excel / CSV <span class="text-danger">*</span></label>
              <input type="file" class="form-control" id="file" name="file" accept=".xlsx,.xls,.csv" required>
              <div class="form-text">Maksimal ukuran file 5 MB.</div>
            </div>

            <div class="mb-4">
              <label for="input_format" class="form-label fw-semibold">Format Kolom <code>card_uid</code> di Excel <span class="text-danger">*</span></label>
              <select class="form-select" id="input_format" name="input_format" required>
                @foreach ($formats as $key => $label)
                  <option value="{{ $key }}" {{ old('input_format', 'hikperson') === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
              </select>
              <div class="form-text">Nilai akan otomatis dikonversi ke format standar <strong>Hik Person (10-digit decimal)</strong>.</div>
            </div>

            <button type="submit" class="btn btn-primary w-100">
              <i class="bi bi-file-earmark-arrow-up me-1"></i> Proses Import Data
            </button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-header bg-white py-3">
          <h6 class="fw-bold mb-0"><i class="bi bi-info-circle me-1 text-primary"></i> Panduan Format Kolom Excel</h6>
        </div>
        <div class="card-body">
          <p class="small text-muted">Baris pertama (header) harus menggunakan nama kolom berikut:</p>
          <div class="table-responsive">
            <table class="table table-sm table-bordered small mb-3">
              <thead class="table-light">
                <tr>
                  <th>Nama Kolom</th>
                  <th>Wajib</th>
                  <th>Keterangan</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td class="font-monospace">nomor_id</td>
                  <td><span class="badge bg-danger">Ya</span></td>
                  <td>NIK / ID unik personel (jika sudah ada, data personel diperbarui)</td>
                </tr>
                <tr>
                  <td class="font-monospace">nama</td>
                  <td><span class="badge bg-danger">Ya</span></td>
                  <td>Nama lengkap personel</td>
                </tr>
                <tr>
                  <td class="font-monospace">tipe_karyawan</td>
                  <td><span class="badge bg-danger">Ya</span></td>
                  <td>Isi <code>TKO</code>, <code>TKNO</code>, atau <code>EXTERNAL</code></td>
                </tr>
                <tr>
                  <td class="font-monospace">is_active</td>
                  <td><span class="badge bg-secondary">Opsional</span></td>
                  <td><code>1</code> (Aktif) atau <code>0</code> (Nonaktif), default <code>1</code></td>
                </tr>
                <tr>
                  <td class="font-monospace">card_uid</td>
                  <td><span class="badge bg-secondary">Opsional</span></td>
                  <td>UID kartu RFID. Jika punya lebih dari 1 kartu, pisahkan dengan tanda titik koma (<code>;</code>), contoh: <code>2816801681;3122358692</code></td>
                </tr>
                <tr>
                  <td class="font-monospace">card_label</td>
                  <td><span class="badge bg-secondary">Opsional</span></td>
                  <td>Label kartu (dapat dipisah <code>;</code> sesuai urutan kartu), contoh: <code>Kartu Utama;Kartu Cadangan</code></td>
                </tr>
              </tbody>
            </table>
          </div>
          <p class="small text-muted mb-0">
            <strong>Tips:</strong> Unduh template Excel agar kolom <code>card_uid</code> sudah berformat Teks sehingga angka nol di depan tidak terpotong oleh Excel.
          </p>
        </div>
      </div>
    </div>
  </div>
@endsection
