<?php

namespace App\Services;

use App\Models\Person;
use App\Models\PersonCard;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class HikvisionSyncService
{
    /**
     * @var \App\Services\PersonImportService
     */
    protected $hikService;

    public function __construct(PersonImportService $hikService)
    {
        $this->hikService = $hikService;
    }

    /**
     * Sinkronisasi data personel dan kartu RFID dari Hikvision HCP API ke database lokal.
     *
     * Aturan:
     * - Jika departemen (orgPathName / orgName) adalah "All Departments/External" atau sub-subnya -> EXTERNAL.
     * - Selain itu gunakan $defaultTipeKaryawan (default: TKNO).
     * - Jika personel dengan nomor_id yang sama sudah ada di lokal:
     *   HANYA update/tambahkan kartu RFID-nya saja (tidak mengubah tipe_karyawan lokal).
     *
     * @param  string  $defaultTipeKaryawan  'TKNO', 'TKO', atau 'EXTERNAL'
     * @param  string  $cardFormat  Format kartu dari Hikvision (default: hikperson)
     * @return array<string, mixed>
     */
    public function sync(string $defaultTipeKaryawan = 'TKNO', string $cardFormat = RfidConverter::FORMAT_HIKPERSON): array
    {
        $totalRemote = $this->hikService->get_count_all_person();
        if ($totalRemote === null) {
            $host = config('services.hikvision.host') ?: 'Hikvision HCP';
            throw new RuntimeException("Gagal terhubung ke server Hikvision HCP ({$host}). Pastikan jaringan/API tersedia.");
        }

        $pageSize = 200;
        $totalPages = max(1, (int) ceil($totalRemote / $pageSize));

        $createdCount = 0;
        $updatedCount = 0;
        $cardsAddedCount = 0;
        $skippedCount = 0;
        $warnings = [];

        for ($page = 1; $page <= $totalPages; $page++) {
            $list = $this->hikService->get_all_person($page, $pageSize);
            if ($list === null) {
                throw new RuntimeException("Gagal mengambil data halaman {$page} dari Hikvision HCP.");
            }

            if (empty($list)) {
                break;
            }

            DB::transaction(function () use (
                $list,
                $defaultTipeKaryawan,
                $cardFormat,
                &$createdCount,
                &$updatedCount,
                &$cardsAddedCount,
                &$skippedCount,
                &$warnings
            ) {
                foreach ($list as $item) {
                    $nomorId = trim((string) ($item['personCode'] ?? $item['personId'] ?? ''));
                    $nama = trim((string) ($item['personName'] ?? trim(($item['personGivenName'] ?? '') . ' ' . ($item['personFamilyName'] ?? ''))));

                    if ($nomorId === '' || $nama === '') {
                        $skippedCount++;
                        continue;
                    }

                    $existingPerson = Person::where('nomor_id', $nomorId)->first();
                    if ($existingPerson) {
                        // Data sudah ada di lokal: hanya update card-nya saja, tidak ubah tipe_karyawan (TKO/TKNO/EXTERNAL)
                        $person = $existingPerson;
                        $updatedCount++;
                    } else {
                        $tipeKaryawan = $this->detectTipeKaryawan($item, $defaultTipeKaryawan);

                        $person = Person::create([
                            'nomor_id' => $nomorId,
                            'nama' => $nama,
                            'tipe_karyawan' => $tipeKaryawan,
                            'is_active' => true,
                        ]);
                        $createdCount++;
                    }

                    $cards = $item['cards'] ?? [];
                    if (! is_array($cards)) {
                        continue;
                    }

                    foreach ($cards as $cardItem) {
                        $rawCardNo = is_array($cardItem)
                            ? trim((string) ($cardItem['cardNo'] ?? ''))
                            : trim((string) $cardItem);

                        if ($rawCardNo === '') {
                            continue;
                        }

                        try {
                            $normalizedUid = RfidConverter::toHikPerson($rawCardNo, $cardFormat);
                        } catch (InvalidArgumentException $e) {
                            $warnings[] = "{$nomorId} ({$nama}): UID '{$rawCardNo}' tidak valid ({$e->getMessage()}).";
                            continue;
                        }

                        $existingCard = PersonCard::where('card_uid', $normalizedUid)->first();
                        if ($existingCard) {
                            if ($existingCard->person_id !== $person->id) {
                                $warnings[] = "{$nomorId} ({$nama}): Kartu {$normalizedUid} sudah terdaftar pada personel lain.";
                            }
                            continue;
                        }

                        $person->cards()->create([
                            'card_uid' => $normalizedUid,
                            'label' => 'Sinkron Hikvision',
                            'is_active' => true,
                        ]);
                        $cardsAddedCount++;
                    }
                }
            });
        }

        return [
            'total_remote' => (int) $totalRemote,
            'created' => $createdCount,
            'updated' => $updatedCount,
            'cards_added' => $cardsAddedCount,
            'skipped' => $skippedCount,
            'warnings' => $warnings,
        ];
    }

    /**
     * Deteksi TKO / TKNO / EXTERNAL:
     * - Jika departemen (orgPathName / orgName) berada di bawah "All Departments/External" -> EXTERNAL.
     * - Jika ada field Position yang eksplisit TKO/TKNO/EXTERNAL -> gunakan itu.
     * - Selain itu gunakan $defaultTipe (default: TKNO).
     *
     * @param  array<string, mixed>  $item
     * @param  string  $defaultTipe
     * @return string
     */
    private function detectTipeKaryawan(array $item, string $defaultTipe): string
    {
        $orgText = trim((string) ($item['orgPathName'] ?? $item['orgName'] ?? ''));
        $orgUpper = strtoupper($orgText);

        // Khusus departemen All Departments/External dan sub-subnya -> EXTERNAL
        if ($orgUpper !== '' && (
            strpos($orgUpper, 'ALL DEPARTMENTS/EXTERNAL') !== false
            || strpos($orgUpper, 'ALL PERSONS AND VEHICLES/EXTERNAL') !== false
            || $orgUpper === 'EXTERNAL'
            || strpos($orgUpper, '/EXTERNAL/') !== false
            || substr($orgUpper, -9) === '/EXTERNAL'
        )) {
            return 'EXTERNAL';
        }

        $positionText = strtoupper(trim((string) (
            $item['positionName']
            ?? $item['positionPathName']
            ?? $item['position']
            ?? ($item['positionInfo']['positionName'] ?? '')
        )));

        if ($positionText !== '') {
            if (strpos($positionText, 'EXTERNAL') !== false) {
                return 'EXTERNAL';
            }
            if (strpos($positionText, 'TKNO') !== false) {
                return 'TKNO';
            }
            if (strpos($positionText, 'TKO') !== false) {
                return 'TKO';
            }
        }

        return in_array($defaultTipe, ['TKO', 'TKNO', 'EXTERNAL'], true) ? $defaultTipe : 'TKNO';
    }
}
