<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\Person;
use App\Models\PersonCard;
use App\Services\RfidConverter;
use Illuminate\Http\Request;
use InvalidArgumentException;

class LiveTapController extends Controller
{
    /**
     * Show the Live Tap Kiosk page for an event.
     *
     * @param  \App\Models\Event  $event
     * @return \Illuminate\View\View
     */
    public function show(Event $event)
    {
        $stats = $this->calculateStats($event);
        $recentAttendances = EventAttendance::with('person')
            ->where('event_id', $event->id)
            ->orderByDesc('tapped_at')
            ->limit(10)
            ->get();
        $formats = RfidConverter::formats();

        return view('events.live-tap', compact('event', 'stats', 'recentAttendances', 'formats'));
    }

    /**
     * Process an RFID tap from USB Keyboard Wedge via AJAX.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Event  $event
     * @return \Illuminate\Http\JsonResponse
     */
    public function tap(Request $request, Event $event)
    {
        
        $validated = $request->validate([
            'card_uid' => ['required', 'string', 'max:64'],
            'input_format' => ['nullable', 'string'],
        ]);

        if ($event->status !== 'ongoing') {
            return response()->json([
                'status' => 'error',
                'message' => "Event berstatus {$event->status}. Ubah status ke Ongoing untuk melakukan Live Tap.",
            ], 422);
        }

        $inputFormat = $validated['input_format'] ?? RfidConverter::FORMAT_HIKPERSON;

        try {
            $normalizedUid = RfidConverter::toHikPerson($validated['card_uid'], $inputFormat);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'raw_uid' => RfidConverter::normalizeRaw($validated['card_uid']),
            ], 422);
        }

        $card = PersonCard::with('person')->where('card_uid', $normalizedUid)->first();
        // return response()->json([
        //     'status' => 'error',
        //     'message' => "Error unknown.",
        //     'card_uid' => $normalizedUid,
        // ], 404);
        if (! $card) {
            return response()->json([
                'status' => 'error',
                'message' => "Kartu ({$normalizedUid}) tidak terdaftar di sistem.",
                'card_uid' => $normalizedUid,
            ], 404);
        }

        if (! $card->is_active || ! $card->person || ! $card->person->is_active) {
            $nama = $card->person ? $card->person->nama : '-';

            return response()->json([
                'status' => 'error',
                'message' => "Kartu atau personel ({$nama}) berstatus nonaktif.",
                'card_uid' => $normalizedUid,
                'person' => $card->person ? [
                    'nama' => $card->person->nama,
                    'nomor_id' => $card->person->nomor_id,
                    'tipe_karyawan' => $card->person->tipe_karyawan,
                ] : null,
            ], 422);
        }

        $person = $card->person;

        if ($event->target_peserta !== 'ALL' && $person->tipe_karyawan !== $event->target_peserta) {
            return response()->json([
                'status' => 'error',
                'message' => "Event ini khusus personel {$event->target_peserta}.",
                'card_uid' => $normalizedUid,
                'person' => [
                    'nama' => $person->nama,
                    'nomor_id' => $person->nomor_id,
                    'tipe_karyawan' => $person->tipe_karyawan,
                ],
            ], 422);
        }

        $existing = EventAttendance::where('event_id', $event->id)
            ->where('person_id', $person->id)
            ->first();

        if ($existing) {
            return response()->json([
                'status' => 'duplicate',
                'message' => 'Sudah tercatat hadir pada pukul ' . $existing->tapped_at->format('H:i:s'),
                'card_uid' => $normalizedUid,
                'tapped_at' => $existing->tapped_at->format('H:i:s'),
                'person' => [
                    'nama' => $person->nama,
                    'nomor_id' => $person->nomor_id,
                    'tipe_karyawan' => $person->tipe_karyawan,
                ],
                'stats' => $this->calculateStats($event),
            ], 409);
        }

        $attendance = EventAttendance::create([
            'event_id' => $event->id,
            'person_id' => $person->id,
            'person_card_id' => $card->id,
            'card_uid_snapshot' => $normalizedUid,
            'tapped_at' => now(),
            'keterangan' => null,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Presensi berhasil dicatat.',
            'card_uid' => $normalizedUid,
            'tapped_at' => $attendance->tapped_at->format('H:i:s'),
            'person' => [
                'nama' => $person->nama,
                'nomor_id' => $person->nomor_id,
                'tipe_karyawan' => $person->tipe_karyawan,
            ],
            'stats' => $this->calculateStats($event),
        ], 200);
    }

    /**
     * Calculate live attendance statistics for an event.
     *
     * @param  \App\Models\Event  $event
     * @return array<string, int>
     */
    private function calculateStats(Event $event): array
    {
        $targetQuery = Person::where('is_active', true);
        if ($event->target_peserta !== 'ALL') {
            $targetQuery->where('tipe_karyawan', $event->target_peserta);
        }

        $totalTarget = $targetQuery->count();
        $totalHadir = EventAttendance::where('event_id', $event->id)->count();
        $attendedTargetIds = EventAttendance::where('event_id', $event->id)->pluck('person_id');
        $totalTidakHadir = (clone $targetQuery)->whereNotIn('id', $attendedTargetIds)->count();

        return [
            'total_target' => $totalTarget,
            'total_hadir' => $totalHadir,
            'total_tidak_hadir' => $totalTidakHadir,
        ];
    }
}
