<?php

namespace App\Console\Commands;

use App\Jobs\SyncEventAccessRecordsJob;
use App\Models\Event;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class AutoCollectAccessRecords extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'access:auto-collect';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ambil access record otomatis dari Hikvision HCP untuk event ongoing yang subscribe door';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $events = Event::where('status', 'ongoing')
            ->where('auto_collect_enabled', true)
            ->get();

        if ($events->isEmpty()) {
            $this->info('Tidak ada event ongoing dengan auto-collect aktif.');
            return 0;
        }

        $dispatched = 0;

        foreach ($events as $event) {
            $doors = is_array($event->subscribed_door_codes) ? array_filter($event->subscribed_door_codes) : [];
            if (empty($doors)) {
                continue;
            }

            // Hindari penumpukan antrean jika job event ini masih berjalan
            $currentStatus = Cache::get("event_access_sync_{$event->id}");
            if (is_array($currentStatus) && in_array($currentStatus['state'] ?? '', ['queued', 'processing'], true)) {
                continue;
            }

            $eventStart = Carbon::parse(
                $event->tanggal->format('Y-m-d') . ' ' . $event->waktu_mulai,
                config('app.timezone')
            );

            $startTime = $event->last_auto_collect_at
                ? $event->last_auto_collect_at->copy()->subMinutes(2)->max($eventStart)
                : $eventStart;

            $endTime = now();
            if ($endTime->lt($startTime)) {
                continue;
            }

            $eventTypes = $event->access_event_types ?: '196890,196893,198914,200516';

            Cache::put("event_access_sync_{$event->id}", [
                'state' => 'queued',
                'message' => 'Auto-collect dijadwalkan untuk ' . count($doors) . ' door.',
                'updated_at' => now()->format('d/m/Y H:i:s'),
            ], now()->addHours(6));

            SyncEventAccessRecordsJob::dispatch(
                $event->id,
                array_values($doors),
                $startTime->toIso8601String(),
                $endTime->toIso8601String(),
                $eventTypes
            );

            $event->update(['last_auto_collect_at' => $endTime]);
            $dispatched++;
        }

        $this->info("Auto-collect selesai menjadwalkan {$dispatched} event.");

        return 0;
    }
}
