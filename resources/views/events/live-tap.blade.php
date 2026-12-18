<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Live Tap Kiosk — {{ $event->nama_event }}</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    body {
      background-color: #0f172a;
      color: #f8fafc;
      min-height: 100vh;
    }
    .kiosk-card {
      background-color: #1e293b;
      border: 1px solid #334155;
      border-radius: 1rem;
    }
    .tap-input {
      background-color: #0f172a;
      border: 2px solid #38bdf8;
      color: #f8fafc;
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
      font-size: 1.5rem;
      letter-spacing: 2px;
      text-align: center;
    }
    .tap-input:focus {
      background-color: #0f172a;
      color: #ffffff;
      border-color: #22d3ee;
      box-shadow: 0 0 0 0.25rem rgba(34, 211, 238, 0.25);
    }
    .feedback-panel {
      min-height: 210px;
      border-radius: 1rem;
      transition: all 0.2s ease;
    }
    .feedback-idle {
      background-color: #1e293b;
      border: 2px dashed #475569;
    }
    .feedback-success {
      background-color: #064e3b;
      border: 2px solid #10b981;
    }
    .feedback-duplicate {
      background-color: #78350f;
      border: 2px solid #f59e0b;
    }
    .feedback-error {
      background-color: #7f1d1d;
      border: 2px solid #ef4444;
    }
  </style>
</head>
<body>
  <div class="container py-4">
    <!-- Top Bar -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
      <div>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <span class="badge bg-success"><i class="bi bi-broadcast me-1"></i> LIVE TAP</span>
          <span class="badge bg-info text-dark">Target: {{ $event->target_peserta }}</span>
          <span id="bridgeStatusBadge" class="badge bg-secondary">
            <i class="bi bi-usb-symbol me-1"></i> Bridge: Mengecek...
          </span>
          @if ($event->status !== 'ongoing')
            <span class="badge bg-danger">Status: {{ strtoupper($event->status) }}</span>
          @endif
        </div>
        <h3 class="fw-bold mt-1 mb-0">{{ $event->nama_event }}</h3>
        <div class="text-secondary small">
          {{ $event->tanggal->format('d M Y') }}
          @if ($event->lokasi)
            &bull; {{ $event->lokasi }}
          @endif
        </div>
      </div>

      <div class="d-flex align-items-center gap-2">
        <select id="input_format" class="form-select form-select-sm bg-dark text-light border-secondary" title="Format Output USB Reader">
          @foreach ($formats as $key => $label)
            <option value="{{ $key }}" {{ $key === 'hikperson' ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
        <a href="{{ route('events.show', $event) }}" class="btn btn-outline-light btn-sm text-nowrap">
          <i class="bi bi-arrow-left me-1"></i> Rekap Event
        </a>
      </div>
    </div>

    @if ($event->status !== 'ongoing')
      <div class="alert alert-warning d-flex align-items-center mb-4">
        <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
        <div>
          Event ini saat ini berstatus <strong>{{ $event->status }}</strong>. Ubah status event menjadi <strong>ongoing</strong> di halaman Edit Event agar tap kartu dapat dicatat.
        </div>
      </div>
    @endif

    <div class="row g-4">
      <!-- Kolom Kiri: Scanner & Umpan Balik Visual -->
      <div class="col-lg-7">
        <div class="kiosk-card p-4 mb-4">
          <form id="tapForm" autocomplete="off">
            <label for="rfidInput" class="form-label text-info fw-semibold d-flex justify-content-between">
              <span><i class="bi bi-upc-scan me-1"></i> Tempelkan Kartu RFID ke Reader</span>
              <span class="small text-secondary" id="clockDisplay">--:--:--</span>
            </label>
            <div class="input-group">
              <input
                type="text"
                id="rfidInput"
                class="form-control form-control-lg tap-input py-3"
                placeholder="Siap memindai otomatis..."
                autofocus
                {{ $event->status !== 'ongoing' ? 'disabled' : '' }}
              >
              <button
                type="button"
                id="btn-toggle-live"
                class="btn btn-success fw-semibold px-4 text-nowrap"
                {{ $event->status !== 'ongoing' ? 'disabled' : '' }}
              >
                <i class="bi bi-broadcast me-1"></i> Live: ON
              </button>
            </div>
            <div class="form-text text-secondary mt-2">
              Mode Live Tap aktif otomatis untuk <strong>DS-K1F100-D8E</strong> (via <code>HikBridge.exe</code>) maupun USB Keyboard Wedge.
            </div>
          </form>
        </div>

        <!-- Feedback Card -->
        <div id="feedbackPanel" class="feedback-panel feedback-idle d-flex flex-column justify-content-center align-items-center text-center p-4">
          <i class="bi bi-credit-card-2-front fs-1 text-secondary mb-2" id="feedbackIcon"></i>
          <h4 class="fw-bold mb-1" id="feedbackTitle">Menunggu Pemindaian Kartu</h4>
          <p class="text-secondary mb-0" id="feedbackSubtitle">Tempelkan kartu ke atas reader untuk mencatat kehadiran secara otomatis.</p>
          <div id="feedbackMeta" class="mt-3 d-none">
            <span class="badge bg-light text-dark fs-6 px-3 py-2 me-2" id="feedbackNomorId"></span>
            <span class="badge bg-info text-dark fs-6 px-3 py-2 me-2" id="feedbackTipe"></span>
            <span class="badge bg-dark border border-secondary fs-6 px-3 py-2" id="feedbackTime"></span>
          </div>
        </div>
      </div>

      <!-- Kolom Kanan: Statistik & Log Terbaru -->
      <div class="col-lg-5">
        <div class="row g-2 mb-3">
          <div class="col-4">
            <div class="kiosk-card p-3 text-center">
              <div class="small text-secondary">Target</div>
              <div class="fs-3 fw-bold text-info" id="statTarget">{{ $stats['total_target'] }}</div>
            </div>
          </div>
          <div class="col-4">
            <div class="kiosk-card p-3 text-center">
              <div class="small text-secondary">Hadir</div>
              <div class="fs-3 fw-bold text-success" id="statHadir">{{ $stats['total_hadir'] }}</div>
            </div>
          </div>
          <div class="col-4">
            <div class="kiosk-card p-3 text-center">
              <div class="small text-secondary">Belum</div>
              <div class="fs-3 fw-bold text-danger" id="statTidakHadir">{{ $stats['total_tidak_hadir'] }}</div>
            </div>
          </div>
        </div>

        <div class="kiosk-card p-3">
          <h6 class="fw-bold mb-3"><i class="bi bi-clock-history me-1 text-info"></i> Aktivitas Tap Terbaru</h6>
          <div class="list-group list-group-flush" id="recentTapList">
            @forelse ($recentAttendances as $att)
              <div class="list-group-item bg-transparent text-light border-secondary px-0 py-2 d-flex justify-content-between align-items-center">
                <div>
                  <div class="fw-semibold">{{ $att->person->nama }}</div>
                  <div class="small text-secondary font-monospace">{{ $att->person->nomor_id }} &bull; {{ $att->person->tipe_karyawan }}</div>
                </div>
                <span class="badge bg-success-subtle text-success font-monospace">{{ $att->tapped_at->format('H:i:s') }}</span>
              </div>
            @empty
              <div class="text-secondary small text-center py-3" id="emptyTapNote">Belum ada tap tercatat.</div>
            @endforelse
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    (function () {
      const tapUrl = @json(route('live-tap.tap', $event, false));
      const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
      const isOngoing = @json($event->status === 'ongoing');

      const rfidInput = document.getElementById('rfidInput');
      const tapForm = document.getElementById('tapForm');
      const formatSelect = document.getElementById('input_format');
      const feedbackPanel = document.getElementById('feedbackPanel');
      const feedbackIcon = document.getElementById('feedbackIcon');
      const feedbackTitle = document.getElementById('feedbackTitle');
      const feedbackSubtitle = document.getElementById('feedbackSubtitle');
      const feedbackMeta = document.getElementById('feedbackMeta');
      const feedbackNomorId = document.getElementById('feedbackNomorId');
      const feedbackTipe = document.getElementById('feedbackTipe');
      const feedbackTime = document.getElementById('feedbackTime');
      const recentTapList = document.getElementById('recentTapList');
      const clockDisplay = document.getElementById('clockDisplay');
      const bridgeStatusBadge = document.getElementById('bridgeStatusBadge');
      const btnToggleLive = document.getElementById('btn-toggle-live');

      const storageKey = 'presensi_rfid_input_format';
      const savedFormat = localStorage.getItem(storageKey);
      if (savedFormat && formatSelect.querySelector(`option[value="${savedFormat}"]`)) {
        formatSelect.value = savedFormat;
      }

      formatSelect.addEventListener('change', function () {
        localStorage.setItem(storageKey, formatSelect.value);
        if (isOngoing) {
          rfidInput.focus();
        }
      });

      function updateClock() {
        const now = new Date();
        clockDisplay.textContent = now.toLocaleTimeString('id-ID', { hour12: false });
      }
      updateClock();
      setInterval(updateClock, 1000);

      if (isOngoing) {
        rfidInput.focus();
        document.addEventListener('click', function (e) {
          if (e.target.closest('select, a, button')) {
            return;
          }
          rfidInput.focus();
        });
        rfidInput.addEventListener('blur', function () {
          setTimeout(function () {
            const activeTag = document.activeElement ? document.activeElement.tagName : '';
            if (activeTag !== 'SELECT' && activeTag !== 'A' && activeTag !== 'BUTTON') {
              rfidInput.focus();
            }
          }, 120);
        });
      }

      let audioCtx = null;
      function playBeep(type) {
        try {
          if (!audioCtx) {
            const AudioContextClass = window.AudioContext || window.webkitAudioContext;
            audioCtx = new AudioContextClass();
          }
          if (audioCtx.state === 'suspended') {
            audioCtx.resume();
          }

          const now = audioCtx.currentTime;
          if (type === 'success') {
            playTone(880, now, 0.09, 'sine');
            playTone(1320, now + 0.1, 0.14, 'sine');
          } else if (type === 'duplicate') {
            playTone(540, now, 0.1, 'triangle');
            playTone(540, now + 0.14, 0.1, 'triangle');
          } else {
            playTone(220, now, 0.28, 'sawtooth');
          }
        } catch (err) {}
      }

      function playTone(freq, startTime, duration, waveType) {
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = waveType;
        osc.frequency.setValueAtTime(freq, startTime);
        gain.gain.setValueAtTime(0.18, startTime);
        gain.gain.exponentialRampToValueAtTime(0.001, startTime + duration);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start(startTime);
        osc.stop(startTime + duration);
      }

      function renderFeedback(state, payload) {
        feedbackPanel.classList.remove('feedback-idle', 'feedback-success', 'feedback-duplicate', 'feedback-error');
        feedbackMeta.classList.add('d-none');

        if (state === 'success') {
          feedbackPanel.classList.add('feedback-success');
          feedbackIcon.className = 'bi bi-check-circle-fill fs-1 text-white mb-2';
          feedbackTitle.textContent = payload.person.nama;
          feedbackSubtitle.textContent = payload.message;
          feedbackNomorId.textContent = payload.person.nomor_id;
          feedbackTipe.textContent = payload.person.tipe_karyawan;
          feedbackTime.textContent = 'Jam Masuk: ' + payload.tapped_at;
          feedbackMeta.classList.remove('d-none');
        } else if (state === 'duplicate') {
          feedbackPanel.classList.add('feedback-duplicate');
          feedbackIcon.className = 'bi bi-exclamation-triangle-fill fs-1 text-warning mb-2';
          feedbackTitle.textContent = payload.person ? payload.person.nama : 'Sudah Tercatat';
          feedbackSubtitle.textContent = payload.message;
          if (payload.person) {
            feedbackNomorId.textContent = payload.person.nomor_id;
            feedbackTipe.textContent = payload.person.tipe_karyawan;
            feedbackTime.textContent = 'Tap Awal: ' + payload.tapped_at;
            feedbackMeta.classList.remove('d-none');
          }
        } else {
          feedbackPanel.classList.add('feedback-error');
          feedbackIcon.className = 'bi bi-x-octagon-fill fs-1 text-white mb-2';
          feedbackTitle.textContent = payload.person ? payload.person.nama : 'Tap Ditolak';
          feedbackSubtitle.textContent = payload.message || 'Terjadi kesalahan saat memproses kartu.';
          if (payload.person) {
            feedbackNomorId.textContent = payload.person.nomor_id;
            feedbackTipe.textContent = payload.person.tipe_karyawan;
            feedbackTime.textContent = 'UID: ' + (payload.card_uid || '-');
            feedbackMeta.classList.remove('d-none');
          }
        }
      }

      function updateStats(stats) {
        if (!stats) return;
        document.getElementById('statTarget').textContent = stats.total_target;
        document.getElementById('statHadir').textContent = stats.total_hadir;
        document.getElementById('statTidakHadir').textContent = stats.total_tidak_hadir;
      }

      function prependTapLog(payload) {
        const emptyNote = document.getElementById('emptyTapNote');
        if (emptyNote) {
          emptyNote.remove();
        }
        const item = document.createElement('div');
        item.className = 'list-group-item bg-transparent text-light border-secondary px-0 py-2 d-flex justify-content-between align-items-center';

        const leftDiv = document.createElement('div');
        const nameDiv = document.createElement('div');
        nameDiv.className = 'fw-semibold';
        nameDiv.textContent = payload.person.nama;

        const metaDiv = document.createElement('div');
        metaDiv.className = 'small text-secondary font-monospace';
        metaDiv.textContent = payload.person.nomor_id + ' • ' + payload.person.tipe_karyawan;

        leftDiv.appendChild(nameDiv);
        leftDiv.appendChild(metaDiv);

        const badge = document.createElement('span');
        badge.className = 'badge bg-success-subtle text-success font-monospace';
        badge.textContent = payload.tapped_at;

        item.appendChild(leftDiv);
        item.appendChild(badge);
        recentTapList.prepend(item);

        while (recentTapList.children.length > 10) {
          recentTapList.lastElementChild.remove();
        }
      }

      async function submitTap(rawUid, overrideFormat) {
        if (!isOngoing || !rawUid) return;

        try {
          const response = await fetch(tapUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
              card_uid: rawUid,
              input_format: overrideFormat || formatSelect.value
            })
          });

          const data = await response.json();

          if (response.ok && data.status === 'success') {
            playBeep('success');
            renderFeedback('success', data);
            updateStats(data.stats);
            prependTapLog(data);
          } else if (response.status === 409 || data.status === 'duplicate') {
            playBeep('duplicate');
            renderFeedback('duplicate', data);
            updateStats(data.stats);
          } else {
            playBeep('error');
            renderFeedback('error', data);
          }
        } catch (err) {
          playBeep('error');
          renderFeedback('error', { message: 'Koneksi ke server Laravel terputus.' });
        }
      }

      tapForm.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!isOngoing) return;

        const rawUid = rfidInput.value.trim();
        rfidInput.value = '';
        rfidInput.focus();

        submitTap(rawUid);
      });

      // --- AUTO-POLLING LIVE STREAM UNTUK HIKBRIDGE.EXE ---
      let liveEnabled = isOngoing;
      let isPolling = false;
      let lastScannedUid = '';
      let lastScannedTime = 0;
      const COOLDOWN_MS = 2500;

      btnToggleLive.addEventListener('click', function () {
        if (!isOngoing) return;
        liveEnabled = !liveEnabled;
        if (liveEnabled) {
          btnToggleLive.className = 'btn btn-success fw-semibold px-4 text-nowrap';
          btnToggleLive.innerHTML = '<i class="bi bi-broadcast me-1"></i> Live: ON';
          pollHikBridge();
        } else {
          btnToggleLive.className = 'btn btn-outline-secondary fw-semibold px-4 text-nowrap';
          btnToggleLive.innerHTML = '<i class="bi bi-pause-circle me-1"></i> Live: OFF';
        }
        rfidInput.focus();
      });

      async function pollHikBridge() {
        if (!liveEnabled || isPolling) return;
        isPolling = true;

        try {
          const controller = new AbortController();
          const timer = setTimeout(() => controller.abort(), 1800);

          const response = await fetch('http://localhost:18080/scan', {
            signal: controller.signal
          });
          clearTimeout(timer);

          const data = await response.json();

          // Update indikator status bridge di header
          if (data.error_code === 999) {
            bridgeStatusBadge.className = 'badge bg-warning text-dark';
            bridgeStatusBadge.innerHTML = '<i class="bi bi-usb-symbol me-1"></i> Reader USB Tidak Tercolok';
          } else {
            bridgeStatusBadge.className = 'badge bg-primary';
            bridgeStatusBadge.innerHTML = '<i class="bi bi-usb-symbol me-1"></i> Bridge: Terhubung';
          }

          if (data.status === 'ok' && data.hikperson) {
            const uid = String(data.hikperson).trim();
            const now = Date.now();

            if (uid !== lastScannedUid || (now - lastScannedTime) > COOLDOWN_MS) {
              lastScannedUid = uid;
              lastScannedTime = now;

              rfidInput.value = uid;
              await submitTap(uid, 'hikperson');
              rfidInput.value = '';
            }
          } else {
            // Kartu sudah diangkat dari atas reader
            lastScannedUid = '';
          }
        } catch (err) {
          bridgeStatusBadge.className = 'badge bg-secondary';
          bridgeStatusBadge.innerHTML = '<i class="bi bi-usb-symbol me-1"></i> Bridge: Offline';
        } finally {
          isPolling = false;
          if (liveEnabled) {
            setTimeout(pollHikBridge, 250);
          }
        }
      }

      if (liveEnabled) {
        pollHikBridge();
      }
    })();
  </script>
</body>
</html>