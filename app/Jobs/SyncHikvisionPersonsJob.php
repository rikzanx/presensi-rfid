<?php

namespace App\Jobs;

use App\Services\HikvisionSyncService;
use App\Services\RfidConverter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class SyncHikvisionPersonsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @var string
     */
    public $defaultTipeKaryawan;

    /**
     * @var string
     */
    public $cardFormat;

    /**
     * Create a new job instance.
     *
     * @param  string  $defaultTipeKaryawan
     * @param  string  $cardFormat
     * @return void
     */
    public function __construct(
        string $defaultTipeKaryawan = 'TKNO',
        string $cardFormat = RfidConverter::FORMAT_HIKPERSON
    ) {
        $this->defaultTipeKaryawan = $defaultTipeKaryawan;
        $this->cardFormat = $cardFormat;
    }

    /**
     * Execute the job.
     *
     * @param  \App\Services\HikvisionSyncService  $syncService
     * @return void
     */
    public function handle(HikvisionSyncService $syncService)
    {
        Cache::put('hikvision_sync_status', [
            'state' => 'processing',
            'message' => 'Sedang menjalankan sinkronisasi data dari Hikvision HCP...',
            'updated_at' => now()->format('d/m/Y H:i:s'),
        ], now()->addHours(6));

        try {
            $result = $syncService->sync($this->defaultTipeKaryawan, $this->cardFormat);

            $summary = "Sinkronisasi selesai ({$result['total_remote']} data di server): "
                . "{$result['created']} personel baru, {$result['updated']} personel existing dicek, "
                . "{$result['cards_added']} kartu ditambahkan.";

            Cache::put('hikvision_sync_status', [
                'state' => 'completed',
                'message' => $summary,
                'warnings' => array_slice($result['warnings'] ?? [], 0, 20),
                'updated_at' => now()->format('d/m/Y H:i:s'),
            ], now()->addHours(6));

            Log::info('SyncHikvisionPersonsJob completed', $result);
        } catch (Throwable $e) {
            Cache::put('hikvision_sync_status', [
                'state' => 'failed',
                'message' => 'Sinkronisasi gagal: ' . $e->getMessage(),
                'updated_at' => now()->format('d/m/Y H:i:s'),
            ], now()->addHours(6));

            Log::error('SyncHikvisionPersonsJob failed: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            throw $e;
        }
    }
}
