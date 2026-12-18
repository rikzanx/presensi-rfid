<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\Person;
use App\Models\PersonCard;
use Carbon\Carbon;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;

class HikvisionAccessRecordService
{
    /**
     * @var string
     */
    protected $apiHost;

    /**
     * @var string
     */
    protected $apiVersion;

    /**
     * @var string
     */
    protected $appKey;

    /**
     * @var string
     */
    protected $appSecret;

    public function __construct()
    {
        $this->apiHost = (string) config('services.hikvision.host', '');
        $this->apiVersion = (string) config('services.hikvision.version', 'v1');
        $this->appKey = (string) config('services.hikvision.app_key', '');
        $this->appSecret = (string) config('services.hikvision.app_secret', '');
    }

    /**
     * Kirim request POST ke Artemis OpenAPI dengan signature HMAC-SHA256.
     *
     * @param  string  $url
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    protected function postApi(string $url, array $body): array
    {
        if ($this->apiHost === '' || $this->appKey === '' || $this->appSecret === '') {
            throw new RuntimeException('Konfigurasi HIKVISION_API_HOST / APP_KEY / APP_SECRET belum diisi di .env.');
        }

        $signature = PersonImportService::generateSignature($this->appSecret, $this->apiVersion, $url);

        $client = new Client([
            'timeout' => 20,
            'connect_timeout' => 5,
            'verify' => false,
        ]);

        $response = $client->post($url, [
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json;charset=UTF-8',
                'X-Ca-Key' => $this->appKey,
                'X-Ca-Signature' => $signature,
            ],
            'json' => $body,
        ]);

        return json_decode((string) $response->getBody(), true) ?: [];
    }

    /**
     * Ambil daftar Door (Pintu / Reader) dari Hikvision HCP API.
     *
     * @return array<int, array{doorIndexCode: string, doorName: string}>
     */
    public function getDoors(): array
    {
        $endpoints = [
            "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/acsDoor/acsDoorList",
            "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/acsDoor/advance/acsDoorList",
        ];

        $lastError = null;

        foreach ($endpoints as $url) {
            try {
                $doors = [];
                $pageNo = 1;
                $pageSize = 80;

                do {
                    $res = $this->postApi($url, [
                        'pageNo' => $pageNo,
                        'pageSize' => $pageSize,
                    ]);

                    if (($res['msg'] ?? '') !== 'Success') {
                        $lastError = $res['msg'] ?? 'Response tidak valid';
                        break;
                    }

                    $list = $res['data']['list'] ?? [];
                    foreach ($list as $item) {
                        $code = (string) ($item['doorIndexCode'] ?? $item['indexCode'] ?? '');
                        $name = (string) ($item['doorName'] ?? $item['name'] ?? $code);
                        if ($code !== '') {
                            $doors[] = [
                                'doorIndexCode' => $code,
                                'doorName' => $name,
                            ];
                        }
                    }

                    $total = (int) ($res['data']['total'] ?? count($doors));
                    $totalPages = $total > 0 ? (int) ceil($total / $pageSize) : 1;
                    $pageNo++;
                } while ($pageNo <= $totalPages && ! empty($list));

                if (! empty($doors)) {
                    usort($doors, function ($a, $b) {
                        return strcasecmp($a['doorName'], $b['doorName']);
                    });

                    return $doors;
                }
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
                Log::warning("Hikvision getDoors failed on {$url}: {$lastError}");
            }
        }

        throw new RuntimeException('Gagal mengambil daftar door dari Hikvision HCP' . ($lastError ? ": {$lastError}" : '.'));
    }

    /**
     * Ambil access record dari /artemis/api/acs/{ver}/door/events dan catat hadir otomatis.
     *
     * @param  \App\Models\Event  $event
     * @param  array<int, string>  $doorIndexCodes
     * @param  string  $startTimeIso
     * @param  string  $endTimeIso
     * @param  string|null  $eventTypes
     * @param  callable|null  $onProgress
     * @return array<string, int>
     */
    public function syncEventAccessRecords(
        Event $event,
        array $doorIndexCodes,
        string $startTimeIso,
        string $endTimeIso,
        ?string $eventTypes = '196890,196893,198914,200516',
        ?callable $onProgress = null
    ): array {
        $url = "https://{$this->apiHost}/artemis/api/acs/{$this->apiVersion}/door/events";

        $eventTypeList = array_values(array_unique(array_filter(array_map(
            'intval',
            preg_split('/[\s,;]+/', (string) ($eventTypes ?: '200516'), -1, PREG_SPLIT_NO_EMPTY) ?: []
        ))));
        if (empty($eventTypeList)) {
            $eventTypeList = [200516];
        }

        $pageSize = 200;
        $totalRemoteAll = 0;
        $processedRecords = 0;
        $newlyAttended = 0;
        $alreadyAttended = 0;
        $outOfTarget = 0;
        $unregisteredCards = 0;

        $existingAttendedIds = EventAttendance::where('event_id', $event->id)
            ->pluck('person_id')
            ->flip()
            ->toArray();

        foreach ($eventTypeList as $singleEventType) {
            $pageNo = 1;

            do {
                $body = [
                    'startTime' => $startTimeIso,
                    'endTime' => $endTimeIso,
                    'eventType' => $singleEventType,
                    'doorIndexCodes' => array_values($doorIndexCodes),
                    'orderType' => 0,
                    'pageNo' => $pageNo,
                    'pageSize' => $pageSize,
                ];

                $res = $this->postApi($url, $body);

                if (($res['msg'] ?? '') !== 'Success') {
                    $msg = $res['msg'] ?? 'Response gagal dari Hikvision API';
                    throw new RuntimeException("Gagal mengambil access record (eventType {$singleEventType}, halaman {$pageNo}): {$msg}");
                }

                $totalRemote = (int) ($res['data']['total'] ?? 0);
                if ($pageNo === 1) {
                    $totalRemoteAll += $totalRemote;
                }
                $list = $res['data']['list'] ?? [];

                if (empty($list)) {
                    break;
                }

                DB::transaction(function () use (
                    $list,
                    $event,
                    &$existingAttendedIds,
                    &$processedRecords,
                    &$newlyAttended,
                    &$alreadyAttended,
                    &$outOfTarget,
                    &$unregisteredCards
                ) {
                    foreach ($list as $record) {
                        $processedRecords++;
                        $rawCardNo = trim((string) ($record['cardNo'] ?? ''));
                        $personCode = trim((string) ($record['personCode'] ?? ''));

                        $card = null;
                        $person = null;
                        $uidSnapshot = '';

                        if ($rawCardNo !== '') {
                            try {
                                $normalizedUid = RfidConverter::toHikPerson($rawCardNo, RfidConverter::FORMAT_HIKPERSON);
                                $card = PersonCard::with('person')->where('card_uid', $normalizedUid)->first();
                                if ($card && $card->person) {
                                    $person = $card->person;
                                    $uidSnapshot = $normalizedUid;
                                }
                            } catch (InvalidArgumentException $e) {
                                // Abaikan jika format cardNo tidak valid, coba fallback personCode
                            }
                        }

                        if (! $person && $personCode !== '') {
                            $person = Person::where('nomor_id', $personCode)->first();
                            $uidSnapshot = $rawCardNo !== '' ? $rawCardNo : 'FACE/ACCESS';
                        }

                        if (! $person || ! $person->is_active) {
                            $unregisteredCards++;
                            continue;
                        }

                        if ($event->target_peserta !== 'ALL' && $person->tipe_karyawan !== $event->target_peserta) {
                            $outOfTarget++;
                            continue;
                        }

                        if (isset($existingAttendedIds[$person->id])) {
                            $alreadyAttended++;
                            continue;
                        }

                        $eventTimeRaw = $record['eventTime'] ?? $record['deviceTime'] ?? null;
                        $tappedAt = $eventTimeRaw
                            ? Carbon::parse($eventTimeRaw)->timezone(config('app.timezone'))
                            : now();

                        $doorLabel = $record['doorName'] ?? $record['doorIndexCode'] ?? '-';
                        $typeCode = (int) ($record['eventType'] ?? $singleEventType);
                        $authLabel = $this->resolveEventTypeLabel($typeCode);
                        $keterangan = mb_substr("Access Record ({$authLabel}): {$doorLabel}", 0, 255);

                        EventAttendance::create([
                            'event_id' => $event->id,
                            'person_id' => $person->id,
                            'person_card_id' => $card ? $card->id : null,
                            'card_uid_snapshot' => $uidSnapshot,
                            'tapped_at' => $tappedAt,
                            'keterangan' => $keterangan,
                        ]);

                        $existingAttendedIds[$person->id] = true;
                        $newlyAttended++;
                    }
                });

                if ($onProgress !== null) {
                    $onProgress($processedRecords, $totalRemoteAll, $newlyAttended);
                }

                $pageNo++;
                $totalPages = $totalRemote > 0 ? (int) ceil($totalRemote / $pageSize) : 1;
            } while ($pageNo <= $totalPages);
        }

        return [
            'total_remote' => $totalRemoteAll,
            'processed_records' => $processedRecords,
            'newly_attended' => $newlyAttended,
            'already_attended' => $alreadyAttended,
            'out_of_target' => $outOfTarget,
            'unregistered_cards' => $unregisteredCards,
        ];
    }

    /**
     * Petakan kode eventType Hikvision ke label metode akses yang mudah dibaca.
     *
     * @param  int  $eventType
     * @return string
     */
    private function resolveEventTypeLabel(int $eventType): string
    {
        $labels = [
            196890 => 'Face and Card',
            196893 => 'Face',
            198914 => 'Card',
            200516 => 'Combined Auth',
        ];

        return $labels[$eventType] ?? "EventType {$eventType}";
    }
}
