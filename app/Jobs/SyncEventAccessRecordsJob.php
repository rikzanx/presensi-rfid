<?php

namespace App\Jobs;

use App\Models\Event;
use App\Services\HikvisionAccessRecordService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class SyncEventAccessRecordsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @var int
     */
    public $eventId;

    /**
     * @var array<int, string>
     */
    public $doorIndexCodes;

    /**
     * @var string
     */
    public $startTimeIso;

    /**
     * @var string
     */
    public $endTimeIso;

    /**
     * @var string|null
     */
    public $eventTypes;

    /**
     * Create a new job instance.
     *
     * @param  int  $eventId
     * @param  array<int, string>  $doorIndexCodes
     * @param  string  $startTimeIso
     * @param  string  $endTimeIso
     * @param  string|null  $eventTypes
     * @return void
     */
    public function __construct(
        int $eventId,
        array $doorIndexCodes,
        string $startTimeIso,
        string $endTimeIso,
        ?string $eventTypes = '196890,196893,198914,200516'
    ) {
        $this->eventId = $eventId;
        $this->doorIndexCodes = $doorIndexCodes;
        $this->startTimeIso = $startTimeIso;
        $this->endTimeIso = $endTimeIso;
        $this->eventTypes = $eventTypes;
    }

    /**
     * Execute the job.
     *
     * @param  \App\Services\HikvisionAccessRecordService  $service
     * @return void
     */
    public function handle(HikvisionAccessRecordService $service)
    {
        $cacheKey = "event_access_sync_{$this->eventId}";
        $event = Event::find($this->eventId);

        if (! $event) {
            return;
        }

        Cache::put($cacheKey, [
            'state' => 'processing',
            'message' => 'Sedang mengambil access record dari Hikvision HCP...',
            'updated_at' => now()->format('d/m/Y H:i:s'),
        ], now()->addHours(6));

        try {
            $result = $service->syncEventAccessRecords(
                $event,
                $this->doorIndexCodes,
                $this->startTimeIso,
                $this->endTimeIso,
                $this->eventTypes,
                function (int $processed, int $total, int $newlyAttended) use ($cacheKey) {
                    Cache::put($cacheKey, [
                        'state' => 'processing',
                        'message' => "Memproses {$processed} / {$total} access record ({$newlyAttended} dicatat hadir)...",
                        'updated_at' => now()->format('d/m/Y H:i:s'),
                    ], now()->addHours(6));
                }
            );

            $summary = "Sinkron Access Record selesai ({$result['total_remote']} log): "
                . "{$result['newly_attended']} dicatat hadir baru, "
                . "{$result['already_attended']} sudah hadir sebelumnya, "
                . "{$result['out_of_target']} di luar target event, "
                . "{$result['unregistered_cards']} kartu tidak terdaftar/nonaktif.";

            Cache::put($cacheKey, [
                'state' => 'completed',
                'message' => $summary,
                'updated_at' => now()->format('d/m/Y H:i:s'),
            ], now()->addHours(6));

            Log::info("SyncEventAccessRecordsJob completed for event {$this->eventId}", $result);
        } catch (Throwable $e) {
            Cache::put($cacheKey, [
                'state' => 'failed',
                'message' => 'Gagal mengambil access record: ' . $e->getMessage(),
                'updated_at' => now()->format('d/m/Y H:i:s'),
            ], now()->addHours(6));

            Log::error("SyncEventAccessRecordsJob failed for event {$this->eventId}: " . $e->getMessage(), [
                'exception' => $e,
            ]);

            throw $e;
        }
    }
}
