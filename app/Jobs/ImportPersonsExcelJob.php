<?php

namespace App\Jobs;

use App\Models\Person;
use App\Models\PersonCard;
use App\Services\RfidConverter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use Throwable;

class ImportPersonsExcelJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @var string
     */
    public $filePath;

    /**
     * @var string
     */
    public $inputFormat;

    /**
     * @var int
     */
    public $chunkSize = 200;

    /**
     * Create a new job instance.
     *
     * @param  string  $filePath
     * @param  string  $inputFormat
     * @return void
     */
    public function __construct(string $filePath, string $inputFormat = RfidConverter::FORMAT_HIKPERSON)
    {
        $this->filePath = $filePath;
        $this->inputFormat = $inputFormat;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        Cache::put('excel_import_status', [
            'state' => 'processing',
            'message' => 'Sedang membaca dan memproses file Excel...',
            'updated_at' => now()->format('d/m/Y H:i:s'),
        ], now()->addHours(6));

        try {
            $fullPath = Storage::path($this->filePath);
            $spreadsheet = IOFactory::load($fullPath);
            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);

            // Bebaskan memory spreadsheet setelah array diambil
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            if (count($rows) < 2) {
                throw new RuntimeException('File Excel kosong atau tidak memiliki baris data.');
            }

            $rawHeaders = array_shift($rows);
            $headerMap = [];
            foreach ($rawHeaders as $index => $header) {
                $normalized = strtolower(str_replace(' ', '_', trim((string) $header)));
                if ($normalized !== '') {
                    $headerMap[$normalized] = $index;
                }
            }

            foreach (['nomor_id', 'nama', 'tipe_karyawan'] as $requiredCol) {
                if (! array_key_exists($requiredCol, $headerMap)) {
                    throw new RuntimeException("Kolom wajib '{$requiredCol}' tidak ditemukan pada baris header Excel.");
                }
            }

            $totalRows = count($rows);
            $createdCount = 0;
            $updatedCount = 0;
            $cardsAddedCount = 0;
            $rowErrors = [];
            $processedRows = 0;

            foreach (array_chunk($rows, $this->chunkSize, true) as $chunk) {
                DB::transaction(function () use (
                    $chunk,
                    $headerMap,
                    &$createdCount,
                    &$updatedCount,
                    &$cardsAddedCount,
                    &$rowErrors,
                    &$processedRows
                ) {
                    foreach ($chunk as $idx => $row) {
                        $rowNumber = $idx + 2;
                        $processedRows++;

                        $nomorId = trim((string) ($row[$headerMap['nomor_id']] ?? ''));
                        $nama = trim((string) ($row[$headerMap['nama']] ?? ''));
                        $tipe = strtoupper(trim((string) ($row[$headerMap['tipe_karyawan']] ?? '')));

                        if ($nomorId === '' && $nama === '' && $tipe === '') {
                            continue;
                        }

                        if ($nomorId === '' || $nama === '' || ! in_array($tipe, ['TKO', 'TKNO', 'EXTERNAL'], true)) {
                            $rowErrors[] = "Baris {$rowNumber}: nomor_id, nama wajib diisi dan tipe_karyawan harus TKO, TKNO, atau EXTERNAL.";
                            continue;
                        }

                        $isActive = true;
                        if (isset($headerMap['is_active'])) {
                            $rawActive = strtolower(trim((string) ($row[$headerMap['is_active']] ?? '1')));
                            $isActive = ! in_array($rawActive, ['0', 'false', 'nonaktif', 'tidak', 'no'], true);
                        }

                        $existingPerson = Person::where('nomor_id', $nomorId)->first();
                        if ($existingPerson) {
                            $existingPerson->update([
                                'nama' => $nama,
                                'tipe_karyawan' => $tipe,
                                'is_active' => $isActive,
                            ]);
                            $person = $existingPerson;
                            $updatedCount++;
                        } else {
                            $person = Person::create([
                                'nomor_id' => $nomorId,
                                'nama' => $nama,
                                'tipe_karyawan' => $tipe,
                                'is_active' => $isActive,
                            ]);
                            $createdCount++;
                        }

                        if (isset($headerMap['card_uid'])) {
                            $rawUidCell = trim((string) ($row[$headerMap['card_uid']] ?? ''));
                            if ($rawUidCell !== '') {
                                $rawUids = array_values(array_filter(array_map('trim', explode(';', $rawUidCell)), function ($val) {
                                    return $val !== '';
                                }));

                                $rawLabelCell = isset($headerMap['card_label'])
                                    ? trim((string) ($row[$headerMap['card_label']] ?? ''))
                                    : '';
                                $rawLabels = $rawLabelCell !== '' ? array_map('trim', explode(';', $rawLabelCell)) : [];

                                foreach ($rawUids as $cardIdx => $rawUid) {
                                    try {
                                        $normalizedUid = RfidConverter::toHikPerson($rawUid, $this->inputFormat);
                                    } catch (InvalidArgumentException $e) {
                                        $rowErrors[] = "Baris {$rowNumber} ({$nomorId}): UID '{$rawUid}' - {$e->getMessage()}";
                                        continue;
                                    }

                                    $existingCard = PersonCard::where('card_uid', $normalizedUid)->first();
                                    if ($existingCard && $existingCard->person_id !== $person->id) {
                                        $rowErrors[] = "Baris {$rowNumber} ({$nomorId}): Kartu {$normalizedUid} sudah dimiliki personel lain.";
                                        continue;
                                    }

                                    if (! $existingCard) {
                                        $label = $rawLabels[$cardIdx] ?? ($rawLabels[0] ?? '');
                                        if ($label === '') {
                                            $label = $cardIdx === 0 ? 'Kartu Utama' : 'Kartu Cadangan';
                                        }

                                        $person->cards()->create([
                                            'card_uid' => $normalizedUid,
                                            'label' => $label,
                                            'is_active' => true,
                                        ]);
                                        $cardsAddedCount++;
                                    }
                                }
                            }
                        }
                    }
                });

                Cache::put('excel_import_status', [
                    'state' => 'processing',
                    'message' => "Memproses {$processedRows} / {$totalRows} baris ({$createdCount} baru, {$updatedCount} diperbarui, {$cardsAddedCount} kartu)...",
                    'updated_at' => now()->format('d/m/Y H:i:s'),
                ], now()->addHours(6));
            }

            $summary = "Import Excel selesai ({$totalRows} baris): {$createdCount} personel baru, {$updatedCount} diperbarui, {$cardsAddedCount} kartu RFID ditambahkan.";

            Cache::put('excel_import_status', [
                'state' => 'completed',
                'message' => $summary,
                'warnings' => array_slice($rowErrors, 0, 30),
                'updated_at' => now()->format('d/m/Y H:i:s'),
            ], now()->addHours(6));

            Log::info('ImportPersonsExcelJob completed', [
                'total_rows' => $totalRows,
                'created' => $createdCount,
                'updated' => $updatedCount,
                'cards_added' => $cardsAddedCount,
                'errors_count' => count($rowErrors),
            ]);
        } catch (Throwable $e) {
            Cache::put('excel_import_status', [
                'state' => 'failed',
                'message' => 'Import Excel gagal: ' . $e->getMessage(),
                'updated_at' => now()->format('d/m/Y H:i:s'),
            ], now()->addHours(6));

            Log::error('ImportPersonsExcelJob failed: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            throw $e;
        } finally {
            if (Storage::exists($this->filePath)) {
                Storage::delete($this->filePath);
            }
        }
    }
}
