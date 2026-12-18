<?php

namespace App\Http\Controllers;

use App\Http\Requests\ManualAttendanceRequest;
use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Jobs\SyncEventAccessRecordsJob;
use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\Person;
use App\Services\HikvisionAccessRecordService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventController extends Controller
{
    /**
     * Display a listing of events.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status', '');
        $target = $request->query('target_peserta', '');

        $query = Event::withCount('attendances');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_event', 'like', "%{$search}%")
                    ->orWhere('lokasi', 'like', "%{$search}%");
            });
        }

        if (in_array($status, ['draft', 'ongoing', 'closed'], true)) {
            $query->where('status', $status);
        }

        if (in_array($target, ['TKO', 'TKNO', 'EXTERNAL', 'ALL'], true)) {
            $query->where('target_peserta', $target);
        }

        $events = $query->orderByDesc('tanggal')->orderByDesc('waktu_mulai')->paginate(12)->withQueryString();

        return view('events.index', compact('events', 'search', 'status', 'target'));
    }

    /**
     * Show the form for creating a new event.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('events.create');
    }

    /**
     * Store a newly created event in storage.
     *
     * @param  \App\Http\Requests\StoreEventRequest  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(StoreEventRequest $request)
    {
        $event = Event::create($request->validated());

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Event berhasil dibuat.');
    }

    /**
     * Display the specified event with Hadir & Tidak Hadir tabs.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Event  $event
     * @return \Illuminate\View\View
     */
    public function show(Request $request, Event $event)
    {
        $filterTipe = (string) $request->query('tipe_karyawan', '');
        $search = trim((string) $request->query('search', ''));
        $activeTab = $request->query('tab', 'hadir');

        $recap = $this->buildRecapData($event, $filterTipe, $search, true, $request);

        return view('events.show', array_merge($recap, [
            'event' => $event,
            'filterTipe' => $filterTipe,
            'search' => $search,
            'activeTab' => $activeTab,
        ]));
    }

    /**
     * Export event attendance recap (Ringkasan, Hadir, Tidak Hadir) to Excel (.xlsx).
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Event  $event
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function exportExcel(Request $request, Event $event): StreamedResponse
    {
        $filterTipe = (string) $request->query('tipe_karyawan', '');
        $recap = $this->buildRecapData($event, $filterTipe);

        $spreadsheet = new Spreadsheet();

        // Sheet 1: Ringkasan
        $summarySheet = $spreadsheet->getActiveSheet();
        $summarySheet->setTitle('Ringkasan');

        $waktu = Carbon::parse($event->waktu_mulai)->format('H:i')
            . ($event->waktu_selesai ? ' - ' . Carbon::parse($event->waktu_selesai)->format('H:i') : '');

        $summaryRows = [
            ['REKAPITULASI KEHADIRAN EVENT', ''],
            ['Nama Event', $event->nama_event],
            ['Tanggal', $event->tanggal->format('d/m/Y')],
            ['Waktu', $waktu],
            ['Lokasi', $event->lokasi ?: '-'],
            ['Target Peserta', $event->target_peserta],
            ['Filter Tipe', ($event->target_peserta === 'ALL' && $filterTipe !== '') ? $filterTipe : 'Semua'],
            ['Status Event', strtoupper($event->status)],
            ['', ''],
            ['Total Target Peserta', $recap['totalTarget']],
            ['Total Hadir', "{$recap['totalHadir']} ({$recap['persenHadir']}%)"],
            ['Total Tidak Hadir', "{$recap['totalTidakHadir']} ({$recap['persenTidakHadir']}%)"],
            ['Waktu Export', now()->format('d/m/Y H:i:s')],
        ];

        foreach ($summaryRows as $idx => $row) {
            $r = $idx + 1;
            $summarySheet->setCellValue("A{$r}", $row[0]);
            $summarySheet->setCellValue("B{$r}", $row[1]);
        }
        $summarySheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $summarySheet->getStyle('A2:A13')->getFont()->setBold(true);
        $summarySheet->getColumnDimension('A')->setAutoSize(true);
        $summarySheet->getColumnDimension('B')->setAutoSize(true);

        // Sheet 2: Hadir
        $hadirSheet = $spreadsheet->createSheet();
        $hadirSheet->setTitle('Hadir');
        $hadirHeaders = ['No', 'Waktu Tap', 'Nomor ID', 'Nama Personel', 'Tipe Karyawan', 'UID Kartu', 'Keterangan'];
        foreach ($hadirHeaders as $colIdx => $header) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
            $hadirSheet->setCellValue("{$col}1", $header);
            $hadirSheet->getStyle("{$col}1")->getFont()->setBold(true);
        }

        foreach ($recap['attendances'] as $idx => $att) {
            $r = $idx + 2;
            $hadirSheet->setCellValue("A{$r}", $idx + 1);
            $hadirSheet->setCellValue("B{$r}", $att->tapped_at->format('d/m/Y H:i:s'));
            $hadirSheet->setCellValueExplicit("C{$r}", (string) $att->person->nomor_id, DataType::TYPE_STRING);
            $hadirSheet->setCellValue("D{$r}", $att->person->nama);
            $hadirSheet->setCellValue("E{$r}", $att->person->tipe_karyawan);
            $hadirSheet->setCellValueExplicit("F{$r}", (string) $att->card_uid_snapshot, DataType::TYPE_STRING);
            $hadirSheet->setCellValue("G{$r}", $att->keterangan ?: '-');
        }
        foreach (range('A', 'G') as $col) {
            $hadirSheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 3: Tidak Hadir
        $tidakHadirSheet = $spreadsheet->createSheet();
        $tidakHadirSheet->setTitle('Tidak Hadir');
        $absentHeaders = ['No', 'Nomor ID', 'Nama Personel', 'Tipe Karyawan', 'Status'];
        foreach ($absentHeaders as $colIdx => $header) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
            $tidakHadirSheet->setCellValue("{$col}1", $header);
            $tidakHadirSheet->getStyle("{$col}1")->getFont()->setBold(true);
        }

        foreach ($recap['absentPersons'] as $idx => $person) {
            $r = $idx + 2;
            $tidakHadirSheet->setCellValue("A{$r}", $idx + 1);
            $tidakHadirSheet->setCellValueExplicit("B{$r}", (string) $person->nomor_id, DataType::TYPE_STRING);
            $tidakHadirSheet->setCellValue("C{$r}", $person->nama);
            $tidakHadirSheet->setCellValue("D{$r}", $person->tipe_karyawan);
            $tidakHadirSheet->setCellValue("E{$r}", 'Tidak Hadir');
        }
        foreach (range('A', 'E') as $col) {
            $tidakHadirSheet->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        $slug = Str::slug($event->nama_event) ?: 'event';
        $filename = "rekap_presensi_{$slug}_{$event->tanggal->format('Y-m-d')}.xlsx";
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Build attendance recap datasets and summary statistics for an event.
     *
     * @param  \App\Models\Event  $event
     * @param  string  $filterTipe
     * @param  string  $search
     * @param  bool  $paginate
     * @param  \Illuminate\Http\Request|null  $request
     * @return array<string, mixed>
     */
    private function buildRecapData(
        Event $event,
        string $filterTipe,
        string $search = '',
        bool $paginate = false,
        ?Request $request = null
    ): array {
        $targetQuery = Person::where('is_active', true);
        if ($event->target_peserta !== 'ALL') {
            $targetQuery->where('tipe_karyawan', $event->target_peserta);
        }

        $totalTarget = (clone $targetQuery)->count();

        $attendedPersonIds = EventAttendance::where('event_id', $event->id)
            ->pluck('person_id');

        $attendancesQuery = EventAttendance::with('person')
            ->where('event_id', $event->id);

        if ($event->target_peserta === 'ALL' && in_array($filterTipe, ['TKO', 'TKNO', 'EXTERNAL'], true)) {
            $attendancesQuery->whereHas('person', function ($q) use ($filterTipe) {
                $q->where('tipe_karyawan', $filterTipe);
            });
        }

        if ($search !== '') {
            $attendancesQuery->where(function ($q) use ($search) {
                $q->where('card_uid_snapshot', 'like', "%{$search}%")
                    ->orWhereHas('person', function ($personQuery) use ($search) {
                        $personQuery->where('nama', 'like', "%{$search}%")
                            ->orWhere('nomor_id', 'like', "%{$search}%");
                    });
            });
        }

        $absentQuery = (clone $targetQuery)->whereNotIn('id', $attendedPersonIds);
        if ($event->target_peserta === 'ALL' && in_array($filterTipe, ['TKO', 'TKNO', 'EXTERNAL'], true)) {
            $absentQuery->where('tipe_karyawan', $filterTipe);
        }

        if ($search !== '') {
            $absentQuery->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nomor_id', 'like', "%{$search}%");
            });
        }

        if ($paginate) {
            $baseQuery = $request ? $request->query() : [];
            $attendances = $attendancesQuery
                ->orderByDesc('tapped_at')
                ->paginate(25, ['*'], 'hadir_page')
                ->appends(array_merge($baseQuery, ['tab' => 'hadir']));

            $absentPersons = $absentQuery
                ->orderBy('nama')
                ->paginate(25, ['*'], 'tidak_hadir_page')
                ->appends(array_merge($baseQuery, ['tab' => 'tidak-hadir']));
        } else {
            $attendances = $attendancesQuery->orderByDesc('tapped_at')->get();
            $absentPersons = $absentQuery->orderBy('nama')->get();
        }

        $totalHadir = $attendedPersonIds->count();
        $totalTidakHadir = (clone $targetQuery)->whereNotIn('id', $attendedPersonIds)->count();
        $persenHadir = $totalTarget > 0 ? round(($totalHadir / $totalTarget) * 100, 1) : 0;
        $persenTidakHadir = $totalTarget > 0 ? round(($totalTidakHadir / $totalTarget) * 100, 1) : 0;

        return compact(
            'attendances',
            'absentPersons',
            'totalTarget',
            'totalHadir',
            'totalTidakHadir',
            'persenHadir',
            'persenTidakHadir'
        );
    }

    /**
     * Show the form for editing the specified event.
     *
     * @param  \App\Models\Event  $event
     * @return \Illuminate\View\View
     */
    public function edit(Event $event)
    {
        return view('events.edit', compact('event'));
    }

    /**
     * Update the specified event in storage.
     *
     * @param  \App\Http\Requests\UpdateEventRequest  $request
     * @param  \App\Models\Event  $event
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(UpdateEventRequest $request, Event $event)
    {
        $event->update($request->validated());

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Data event berhasil diperbarui.');
    }

    /**
     * Remove the specified event from storage.
     *
     * @param  \App\Models\Event  $event
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Event $event)
    {
        $event->delete();

        return redirect()
            ->route('events.index')
            ->with('success', 'Event berhasil dihapus.');
    }

    /**
     * Record manual attendance fallback for an absent person.
     *
     * @param  \App\Http\Requests\ManualAttendanceRequest  $request
     * @param  \App\Models\Event  $event
     * @return \Illuminate\Http\RedirectResponse
     */
    public function manualAttendance(ManualAttendanceRequest $request, Event $event)
    {
        $data = $request->validated();
        $person = Person::findOrFail($data['person_id']);

        if ($event->target_peserta !== 'ALL' && $person->tipe_karyawan !== $event->target_peserta) {
            return redirect()
                ->route('events.show', ['event' => $event->id, 'tab' => 'tidak-hadir'])
                ->with('error', "Event ini khusus personel {$event->target_peserta}.");
        }

        $exists = EventAttendance::where('event_id', $event->id)
            ->where('person_id', $person->id)
            ->exists();

        if ($exists) {
            return redirect()
                ->route('events.show', ['event' => $event->id, 'tab' => 'tidak-hadir'])
                ->with('error', "{$person->nama} sudah tercatat hadir pada event ini.");
        }

        EventAttendance::create([
            'event_id' => $event->id,
            'person_id' => $person->id,
            'person_card_id' => null,
            'card_uid_snapshot' => 'MANUAL',
            'tapped_at' => now(),
            'keterangan' => $data['keterangan'],
        ]);

        return redirect()
            ->route('events.show', ['event' => $event->id, 'tab' => 'tidak-hadir'])
            ->with('success', "Kehadiran manual untuk {$person->nama} berhasil dicatat.");
    }

    /**
     * Fetch available doors from Hikvision HCP API for the door-picker modal.
     *
     * @param  \App\Services\HikvisionAccessRecordService  $service
     * @return \Illuminate\Http\JsonResponse
     */
    public function doors(HikvisionAccessRecordService $service)
    {
        try {
            $doors = $service->getDoors();

            return response()->json([
                'status' => 'ok',
                'doors' => $doors,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Dispatch background job to fetch Hikvision door access records and mark matching persons as hadir.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Event  $event
     * @return \Illuminate\Http\RedirectResponse
     */
    public function syncAccessRecords(Request $request, Event $event)
    {
        $validated = $request->validate([
            'door_index_codes' => ['nullable', 'array'],
            'door_index_codes.*' => ['string', 'max:64'],
            'manual_door_codes' => ['nullable', 'string'],
            'start_time' => ['required', 'date'],
            'end_time' => ['required', 'date', 'after_or_equal:start_time'],
            'event_types' => ['nullable', 'string', 'max:255'],
        ]);

        $doors = $validated['door_index_codes'] ?? [];
        if (! empty($validated['manual_door_codes'])) {
            $manual = preg_split('/[\s,;]+/', trim($validated['manual_door_codes']), -1, PREG_SPLIT_NO_EMPTY);
            $doors = array_merge($doors, $manual ?: []);
        }
        $doors = array_values(array_unique(array_filter(array_map('trim', $doors))));

        if (empty($doors)) {
            return redirect()
                ->route('events.show', $event)
                ->with('error', 'Pilih minimal satu Door (atau isi Door Index Code secara manual).');
        }

        $startTimeIso = Carbon::parse($validated['start_time'], config('app.timezone'))->toIso8601String();
        $endTimeIso = Carbon::parse($validated['end_time'], config('app.timezone'))->toIso8601String();
        $eventTypes = ! empty(trim((string) ($validated['event_types'] ?? '')))
            ? preg_replace('/\s+/', '', trim((string) $validated['event_types']))
            : '196890,196893,198914,200516';

        Cache::put("event_access_sync_{$event->id}", [
            'state' => 'queued',
            'message' => 'Permintaan ambil Access Record masuk antrean (queue database) untuk ' . count($doors) . ' door.',
            'updated_at' => now()->format('d/m/Y H:i:s'),
        ], now()->addHours(6));

        SyncEventAccessRecordsJob::dispatch(
            $event->id,
            $doors,
            $startTimeIso,
            $endTimeIso,
            $eventTypes
        );

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Pengambilan Access Record Hikvision telah dijadwalkan di balik layar (queue database).');
    }

    /**
     * Save subscribed doors & auto-collect settings for an event.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Event  $event
     * @return \Illuminate\Http\RedirectResponse
     */
    public function saveAutoCollect(Request $request, Event $event)
    {
        $validated = $request->validate([
            'auto_collect_enabled' => ['nullable', 'boolean'],
            'door_index_codes' => ['nullable', 'array'],
            'door_index_codes.*' => ['string', 'max:64'],
            'manual_door_codes' => ['nullable', 'string'],
            'event_types' => ['nullable', 'string', 'max:255'],
        ]);

        $doors = $validated['door_index_codes'] ?? [];
        if (! empty($validated['manual_door_codes'])) {
            $manual = preg_split('/[\s,;]+/', trim($validated['manual_door_codes']), -1, PREG_SPLIT_NO_EMPTY);
            $doors = array_merge($doors, $manual ?: []);
        }
        $doors = array_values(array_unique(array_filter(array_map('trim', $doors))));

        $enabled = $request->boolean('auto_collect_enabled');

        if ($enabled && empty($doors)) {
            return redirect()
                ->route('events.show', $event)
                ->with('error', 'Pilih minimal satu Door untuk mengaktifkan Auto-Collect.');
        }

        $eventTypes = ! empty(trim((string) ($validated['event_types'] ?? '')))
            ? preg_replace('/\s+/', '', trim((string) $validated['event_types']))
            : '196890,196893,198914,200516';

        $event->update([
            'auto_collect_enabled' => $enabled,
            'subscribed_door_codes' => $doors,
            'access_event_types' => $eventTypes,
            'last_auto_collect_at' => $enabled ? null : $event->last_auto_collect_at,
        ]);

        $msg = $enabled
            ? 'Auto-Collect diaktifkan untuk ' . count($doors) . ' door (berjalan tiap 1 menit saat event Ongoing).'
            : 'Auto-Collect dinonaktifkan.';

        return redirect()
            ->route('events.show', $event)
            ->with('success', $msg);
    }
}
