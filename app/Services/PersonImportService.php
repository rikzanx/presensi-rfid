<?php

namespace App\Services;

use DateTime;
use DateTimeZone;
use Carbon\Carbon;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use App\Models\HistoryImport;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use App\Jobs\ImportPersonJob;

class PersonImportService
{
    protected string $apiHost;
    protected string $apiVersion;
    protected string $appSecret;
    protected string $appKey;

    public function __construct()
    {
        $this->apiHost = (string) config('services.hikvision.host', '');
        $this->apiVersion = (string) config('services.hikvision.version', 'v1');
        $this->appKey = (string) config('services.hikvision.app_key', '');
        $this->appSecret = (string) config('services.hikvision.app_secret', '');
    }

    protected function postApi(string $url, array $body)
    {
        $signature = $this->generateSignature($this->appSecret, $this->apiVersion, $url);

        $client = new Client();
        $response = $client->post($url, [
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json;charset=UTF-8',
                'X-Ca-Key' => $this->appKey,
                'X-Ca-Signature' => $signature,
            ],
            'json' => $body,
            'verify' => false,
        ]);
        // dd($response->getBody()->getContents());

        // dd($response);

        return json_decode($response->getBody(), true);
    }

    protected function postApiOrigin(string $url, array $body)
    {
        $signature = $this->generateSignature($this->appSecret, $this->apiVersion, $url);

        $client = new Client();
        $response = $client->post($url, [
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json;charset=UTF-8',
                'X-Ca-Key' => $this->appKey,
                'X-Ca-Signature' => $signature,
            ],
            'json' => $body,
            'verify' => false,
        ]);

        return $response->getBody()->getContents();
        // dd($response->getBody()->getContents());

        // dd($response);

        return json_decode($response->getBody(), true);
    }

    public static function generateSignature(string $appSecret, string $apiVersion,string $link): string
    {
        $method = "POST";
        $textToSign = "POST". "\n";
        $textToSign .= "application/json" . "\n";
        $textToSign .= "application/json;charset=UTF-8" . "\n";
        $urlPath = parse_url($link, PHP_URL_PATH);
        $urlPath = str_replace("{{API_VER}}", $apiVersion, $urlPath);
        $textToSign .= $urlPath;
        $signature = base64_encode(hash_hmac('sha256', $textToSign, $appSecret, true));
        return $signature;
    }

    public function get_all_person($page_no = 1,$page_size = 10)
    {
        try {
            $responseArray = $this->postApi(
                "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/person/advance/personList",
                [
                    "pageNo"=> $page_no,
                    "pageSize" => $page_size,
                    "appendInfo" => [
                        6
                    ]
                ]
            );
            if (($responseArray["msg"] ?? null) !== "Success") {
                return null;
            }
            return $responseArray["data"]["list"] ?? [];
            
        } catch (\Exception $e) {
            Log::error('Error get all person', [
                'exception' => $e,
            ]);
            return null;
        }
    }

    public function get_count_all_person()
    {
        try {
            $responseArray = $this->postApi(
                "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/person/advance/personList",
                [
                    "pageNo"=> 1,
                    "pageSize" => 10,
                    "appendInfo" => [
                        6
                    ]
                ]
            );
            if (($responseArray["msg"] ?? null) !== "Success") {
                return null;
            }
            return $responseArray["data"]["total"] ?? 0;
            
        } catch (\Exception $e) {
            Log::error('Error get all person', [
                'exception' => $e,
            ]);
            return null;
        }
    }

    public function get_person_picture($person_code,$picUri)
    {
        try {
            $photoBase64 = $this->postApiOrigin(
                "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/person/picture_data",
                [
                    "picUri" => $picUri,
                    "personCode"=> $person_code
                ]
            );

            return $photoBase64;            
        } catch (\Exception $e) {
            Log::error('Error get all person', [
                'exception' => $e,
            ]);
            return null;
        }
    }

    public function add_face_to_database_face($personIndexCode, $personGivenName, $personFamilyName, $sex, $photoBase64)
    {
        try {
            $responseArray = $this->postApi(
                "https://{$this->apiHost}/artemis/api/frs/{$this->apiVersion}/face/single/addition",
                [
                    "personIndexCode"=> $personIndexCode,
                    "faceGroupIndexCode" => "7",
                    "faceInfo" => [
                        "personGivenName" => $personGivenName,
                        "personFamilyName" => $personFamilyName,
                        "sex" => 1,
                    ],
                    "facePic" => [
                        "faceBinaryData" => $photoBase64,
                    ]
                ]
            );
            if (($responseArray["msg"] ?? null) !== "Success") {
                return null;
            }
            return $responseArray["data"];
            
        } catch (\Exception $e) {
            Log::error('Error get all person', [
                'exception' => $e,
            ]);
            return null;
        }
    }

    public function get_id_access_level($group_level)
    {
        $group_level= explode("/",$group_level);
        $group_level= $group_level[count($group_level)-1];
        if($group_level == "Access-Gate Zona 1"){
            return "29";
        }else if($group_level == "Access-Gate Zona 2"){
            return "30";
        }else if($group_level == "Access-Gate Zona 3"){
            return "31";
        }else if($group_level == "Access-Gate Zona 5"){
            return "32";
        }else if($group_level == "Access-Gate Graha"){
            return "34";
        }else if($group_level == "Access-Depan Depkam"){
            return "35";
        }else if($group_level == "Access-Gate Motor Perumdin"){
            return "36";
        }else if($group_level == "Access-Gate Garbera"){
            return "37";
        }else if($group_level == "Lift-Lantai 1"){
            return "38";
        }else if($group_level == "Lift-Lantai 2"){
            return "39";
        }else if($group_level == "Lift-Lantai 3"){
            return "40";
        }else if($group_level == "Lift-Lantai 4"){
            return "41";
        }else if($group_level == "Lift-Lantai 5"){
            return "42";
        }else if($group_level == "Lift-Lantai 6"){
            return "43";
        }else if($group_level == "Lift-Lantai 7"){
            return "44";
        }else if($group_level == "Lift-Lantai 8"){
            return "45";
        }else if($group_level == "Lift-Lantai GF"){
            return "46";
        }else if($group_level == "Access-Gate Graha"){
            return "47";
        }else{
            return 0;
        }
    }

    public function get_id_group($groups, $next_counter = 0, $id_parent = null)
    {
        $groupParts = explode('/', $groups);
        $group = $groupParts[$next_counter] ?? null;

        if (!$group) return null;
        // Tentukan URL dan body berdasarkan apakah parent sudah diketahui
        if (is_null($id_parent)) {
            $url = "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/org/advance/orgList";
            $body = [
                "orgName" => $group,
                "pageNo" => 1,
                "pageSize" => 100
            ];
        } else {
            $url = "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/org/parentOrgIndexCode/subOrgList";
            $body = [
                "parentOrgIndexCode" => $id_parent,
                "pageNo" => 1,
                "pageSize" => 100
            ];
        }

        // Kirim request
        try {
            $responseArray = $this->postApi(
                $url,
                $body
            );
            if (($responseArray["msg"] ?? null) !== "Success") {
                return null;
            }
            $list = $responseArray["data"]["list"] ?? [];
            if (is_null($id_parent)) {
                if (($responseArray["data"]["total"] ?? 0) === 1) {
                    $id_parent = $list[0]["orgIndexCode"] ?? null;
                } else {
                    return null;
                }
            } else {
                foreach ($list as $item) {
                    if (
                        $item["orgName"] === $group &&
                        $item["parentOrgIndexCode"] === $id_parent
                    ) {
                        $id_parent = $item["orgIndexCode"];
                        break;
                    }
                }
                if (!$id_parent) {
                    Log::error('Id Group tidak ditemukan', [
                        'groups' => $groups
                    ]);
                    return null;
                }
            }
            if (count($groupParts) > ($next_counter + 1)) {
                return $this->get_id_group($groups, $next_counter + 1, $id_parent);
            }

            return $id_parent;

        } catch (\Exception $e) {
            Log::error('Error api', [
                'exception' => $e,
            ]);
            return null;
        }
    }

    public function get_id_group_new($groups, $next_counter = 0, $id_parent = null)
    {
        $person_group = $groups;
        $id_group = null;
        switch($person_group){
        case "All Persons and Vehicles/PERUMDIN":
            $id_group = "221";
        break;
        case "All Persons and Vehicles/PERUMDIN/Karyawan Organik":
            $id_group = "221";
        break;
        case "All Persons and Vehicles/PERUMDIN/PETROVOLI":
            $id_group = "230";
        break;
        case "All Persons and Vehicles/KANTOR PUSAT":
            $id_group = "170";
        break;
        case "All Persons and Vehicles/KANTOR PUSAT/BNI":
            $id_group = "175";
        break;
        case "All Persons and Vehicles/KANTOR PUSAT/MANDIRI":
            $id_group = "174";
        break;
        case "All Persons and Vehicles/KANTOR PUSAT/YAYASAN":
            $id_group = "176";
        break;
        case "All Persons and Vehicles/KANTOR PUSAT/VISITOR PKPM GRAHA":
            $id_group = "231";
        break;
        case "All Persons and Vehicles/DRIVER":
            $id_group = "219";
        break;
        case "All Persons and Vehicles/INTERNSHIP":
            $id_group = "220";
        break;
        case "All Persons and Vehicles/ANPER":
            $id_group = "169";
        break;
        case "All Persons and Vehicles/ANPER/PETRONIKA":
            $id_group = "183";
        break;
        case "All Persons and Vehicles/ANPER/AJG":
            $id_group = "189";
        break;
        case "All Persons and Vehicles/ANPER/AJG/INTERNSHIP":
            $id_group = "190";
        break;
        case "All Persons and Vehicles/ANPER/AJG/OUTSOURCE":
            $id_group = "191";
        break;
        case "All Persons and Vehicles/ANPER/FJM LAMA":
            $id_group = "193";
        break;
        case "All Persons and Vehicles/ANPER/PETROSIDA":
            $id_group = "177";
        break;
        case "All Persons and Vehicles/ANPER/PETROSIDA/OUTSOURCE":
            $id_group = "180";
        break;
        case "All Persons and Vehicles/ANPER/PETROSIDA/INTERNSHIP":
            $id_group = "179";
        break;
        case "All Persons and Vehicles/ANPER/RECARE":
            $id_group = "187";
        break;
        case "All Persons and Vehicles/ANPER/GRAHA SARANA GRESIK":
            $id_group = "195";
        break;
        case "All Persons and Vehicles/ANPER/PCS":
            $id_group = "197";
        break;
        case "All Persons and Vehicles/ANPER/GCS":
            $id_group = "198";
        break;
        case "All Persons and Vehicles/ANPER/PIU":
            $id_group = "186";
        break;
        case "All Persons and Vehicles/ANPER/K3PG":
            $id_group = "196";
        break;
        case "All Persons and Vehicles/ANPER/K3PG/PKN":
            $id_group = "199";
        break;
        case "All Persons and Vehicles/ANPER/PJA":
            $id_group = "182";
        break;
        case "All Persons and Vehicles/ANPER/PETROWIDADA":
            $id_group = "184";
        break;
        case "All Persons and Vehicles/ANPER/KIG":
            $id_group = "225";
        break;
        case "All Persons and Vehicles/ANPER/GARDU PLN":
            $id_group = "201";
        break;
        case "All Persons and Vehicles/ANPER/FJM":
            $id_group = "193";
        break;
        case "All Persons and Vehicles/ANPER/FJM/INTERN":
            $id_group = "194";
        break;
        case "All Persons and Vehicles/ANPER/KAYAKU":
            $id_group = "228";
        break;
        case "All Persons and Vehicles/ANPER/KAYAKU/VISITOR":
            $id_group = "226";
        break;
        case "All Persons and Vehicles/ANPER/KAYAKU/OUTSOURCE":
            $id_group = "227";
        break;
        case "All Persons and Vehicles/ANPER/RSPG":
            $id_group = "202";
        break;
        case "All Persons and Vehicles/ANPER/PETROCENTRAL":
            $id_group = "185";
        break;
        case "All Persons and Vehicles/ANPER/GPM":
            $id_group = "222";
        break;
        case "All Persons and Vehicles/ANPER/PKN":
            $id_group = "199";
        break;
        case "All Persons and Vehicles/ANPER/KCS":
            $id_group = "200";
        break;
        case "All Persons and Vehicles/PASIEN GRAHU":
            $id_group = "206";
        break;
        case "All Persons and Vehicles/GRAHU":
            $id_group = "205";
        break;
        case "All Persons and Vehicles/GRAHU/Kartu Berobat":
            $id_group = "207";
        break;
        case "All Persons and Vehicles/GRAHU/Travel":
            $id_group = "229";
        break;
        case "All Persons and Vehicles/PETROKIMIA FISHING":
            $id_group = "203";
        break;
        case "All Persons and Vehicles/EXTERNAL":
            $id_group = "173";
        break;
        case "All Persons and Vehicles/EXTERNAL/SWABINA GATRA":
            $id_group = "208";
        break;
        case "All Persons and Vehicles/EXTERNAL/KEL. KELANGONAN":
            $id_group = "215";
        break;
        case "All Persons and Vehicles/EXTERNAL/UPZ":
            $id_group = "211";
        break;
        case "All Persons and Vehicles/EXTERNAL/DINAS LINGKUNGAN HIDUP":
            $id_group = "212";
        break;
        case "All Persons and Vehicles/EXTERNAL/DCKPKP":
            $id_group = "213";
        break;
        case "All Persons and Vehicles/EXTERNAL/KEL. NGIPIK":
            $id_group = "216";
        break;
        case "All Persons and Vehicles/EXTERNAL/PLN":
            $id_group = "201";
        break;
        case "All Persons and Vehicles/EXTERNAL/DINAS CIPTA KARYA KAB GRESIK":
            $id_group = "214";
        break;
        case "All Persons and Vehicles/EXTERNAL/KEL SUKORAME":
            $id_group = "217";
        break;
        case "All Persons and Vehicles/EXTERNAL/KEL. KAWISANYAR":
            $id_group = "218";
        break;
        case "All Persons and Vehicles/EXTERNAL/BEA CUKAI GRESIK":
            $id_group = "209";
        break;
        case "All Persons and Vehicles/EXTERNAL/PGN SAKA":
            $id_group = "210";
        break;
        case "All Persons and Vehicles/VISITOR URGENT":
            $id_group = "224";
        break;
        case "All Persons and Vehicles/KIB 24 JAM":
            $id_group = "248";
        break;
        case "All Persons and Vehicles/KIB 24 JAM/Zona 1":
            $id_group = "249";
        break;
        case "All Persons and Vehicles/KIB 24 JAM/Zona 2":
            $id_group = "250";
        break;
        case "All Persons and Vehicles/KIB 24 JAM/Zona 3":
            $id_group = "251";
        break;
        case "All Persons and Vehicles/KIB 24 JAM/Zona 4":
            $id_group = "252";
        break;
        case "All Persons and Vehicles/KIB 24 JAM/Zona 5":
            $id_group = "253";
        break;
        case "All Persons and Vehicles/KIB 24 JAM/Kawasan":
            $id_group = "254";
        break;
        case "All Persons and Vehicles/KIB 24 JAM/Zona 1 New":
            $id_group = "255";
        break;
        case "All Persons and Vehicles/Visitor Zona Pabrik":
            $id_group = "232";
        break;
        case "All Persons and Vehicles/Visitor Zona Pabrik/Zona 1":
            $id_group = "233";
        break;
        case "All Persons and Vehicles/Visitor Zona Pabrik/Zona 1/Z1 Pejalan Kaki":
            $id_group = "240";
        break;
        case "All Persons and Vehicles/Visitor Zona Pabrik/Zona 1/Pos Induk":
            $id_group = "241";
        break;
        case "All Persons and Vehicles/Visitor Zona Pabrik/Zona 1/Portal Depkam":
            $id_group = "242";
        break;
        case "All Persons and Vehicles/Visitor Zona Pabrik/Zona 1/Pos 2":
            $id_group = "243";
        break;
        case "All Persons and Vehicles/Visitor Zona Pabrik/Zona 1/Portal AJG":
            $id_group = "244";
        break;
        case "All Persons and Vehicles/Visitor Zona Pabrik/Zona 2":
            $id_group = "234";
        break;
        case "All Persons and Vehicles/Visitor Zona Pabrik/Zona 2/Parkiran NPK":
            $id_group = "266";
        break;
        case "All Persons and Vehicles/Visitor Zona Pabrik/Zona 3":
            $id_group = "235";
        break;
        case "All Persons and Vehicles/Visitor Zona Pabrik/Zona 3/Dep. Produksi 1B":
            $id_group = "245";
        break;
        case "All Persons and Vehicles/Visitor Zona Pabrik/Zona 4":
            $id_group = "236";
        break;
        case "All Persons and Vehicles/Visitor Zona Pabrik/Zona 4/Proyek Pengembangan":
            $id_group = "246";
        break;
        case "All Persons and Vehicles/Visitor Zona Pabrik/Zona 4/Pergudangan":
            $id_group = "247";
        break;
        case "All Persons and Vehicles/Visitor Zona Pabrik/Zona 5":
            $id_group = "237";
        break;
        case "All Persons and Vehicles/Visitor Zona Pabrik/Zona Moh Yamin":
            $id_group = "238";
        break;
        case "All Persons and Vehicles/Visitor Zona Pabrik/Zona 2 New":
            $id_group = "239";
        break;
        case "All Persons and Vehicles/Antrian Truck":
            $id_group = "257";
        break;
        case "All Persons and Vehicles/Antrian Truck/Zona 1":
            $id_group = "258";
        break;
        case "All Persons and Vehicles/Antrian Truck/Zona 2":
            $id_group = "259";
        break;
        case "All Persons and Vehicles/Antrian Truck/Zona 3":
            $id_group = "260";
        break;
        case "All Persons and Vehicles/Antrian Truck/Zona 5":
            $id_group = "261";
        break;
        case "All Persons and Vehicles/Antrian Truck/KAWASAN":
            $id_group = "262";
        break;
        case "All Persons and Vehicles/KIB KHUSUS":
            $id_group = "263";
        break;
        case "All Persons and Vehicles/TKNO SAFETY INDUCTION":
            $id_group = "1";
        break;
        case "All Persons and Vehicles/TK NON ORGANIK":
            $id_group = "1";
        break;
        case "All Persons and Vehicles/TK NON ORGANIK/2026":
            $id_group = "1";
        break;
        case "All Persons and Vehicles/KENDARAAN RODA 4":
            $id_group = "295";
        break;
        case "All Persons and Vehicles/TENAGA KERJA ORGANIK":
            $id_group = "1";
        break;
        case "All Persons and Vehicles":
            $id_group = "0";
        break;
        default:
            $id_group = null;
        }
        return $id_group;
    }

    public function updatePersonCustomInformation($person_code, $kib, $tipe)
    {
        try {
            $jsonData = [
                "list"=> [
                    [
                        "id" => "1",
                        "customFiledName" => "KIB",
                        "customFieldType" => 0,
                        "customFieldValue" => strval($kib)
                    ],
                    [
                        "id" => "4",
                        "customFiledName" => "Tipe",
                        "customFieldType" => 0,
                        "customFieldValue" => strval($tipe)
                    ]
                ],
                "personCode" => $person_code
            ];
            $responseArray = $this->postApi(
                "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/person/personId/customFieldsUpdate",
                $jsonData
            );

            return $responseArray;
        } catch (\Exception $e) {
            Log::error('Error save custom information', [
                'person_code' => $person_code,
                'kib' => $kib,
                'tipe' => $tipe,
                'exception' => $e
            ]);
            return null;
        }
    }

    public function get_id_from_person_code($person_code)
    {
        try {
            $responseArray = $this->postApi(
                "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/person/personCode/personInfo",
                [
                    "personCode"=> $person_code,
                    "appendInfo" => [
                        6
                    ]
                ],
            );
            if (($responseArray["msg"] ?? null) !== "Success") {
                return null;
            }
            $personId = $responseArray["data"]["personId"] ?? null;
            return $personId;
            
        } catch (\Exception $e) {
            Log::error('Error get id from person code', [
                'person_code' => $person_code,
                'exception' => $e
            ]);
            return null;
        }
    }
    
    public function get_info_person_code($person_code)
    {
        try {
            $responseArray = $this->postApi(
                "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/person/personCode/personInfo",
                [
                    "personCode"=> $person_code,
                    "appendInfo" => [
                        6
                    ]
                ],
            );
            if (($responseArray["msg"] ?? null) !== "Success") {
                return null;
            }
            return $responseArray;
            // $personId = $responseArray["data"]["personId"] ?? null;
            // return $personId;
            
        } catch (\Exception $e) {
            Log::error('Error get id from person code', [
                'person_code' => $person_code,
                'exception' => $e
            ]);
            return null;
        }
    }

    public function get_info_person_code_by_kib($person_code)
    {
        try {
            $responseArray = $this->postApi(
                "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/person/personCode/personInfo",
                [
                    "personCode"=> $person_code,
                    "appendInfo" => [
                        6
                    ]
                ],
            );
            if (($responseArray["msg"] ?? null) !== "Success") {
                return null;
            }
            return $responseArray;
            // $personId = $responseArray["data"]["personId"] ?? null;
            // return $personId;
            
        } catch (\Exception $e) {
            Log::error('Error get id from person code', [
                'person_code' => $person_code,
                'exception' => $e
            ]);
            return null;
        }
    }

    public function remove_person_from_all_access_levels($id_person)
    {
        $access_levels = [
            "29",
            "30",
            "31",
            "32",
            "34",
            "35",
            "36",
            "37",
            "38",
            "39",
            "40",
            "41",
            "42",
            "43",
            "44",
            "45",
            "46",
            "47"
        ];
        foreach ($access_levels as $id_access_level) {
            try {
                $responseArray = $this->postApi(
                    "https://{$this->apiHost}/artemis/api/acs/{$this->apiVersion}/privilege/group/single/deletePersons",
                    [
                        "privilegeGroupId"=> $id_access_level,
                        "type" => 1,
                        "list" => [
                            [
                                "id" => $id_person
                            ]
                        ]
                    ]
                );
                if (($responseArray["msg"] ?? null) !== "Success") {
                    continue;
                }
                continue;
            } catch (\Exception $e) {
                Log::error('Error remove person from access level ', [
                    'exception' => $e,
                ]);
                continue;
            }
        }
        return true;
    }

    public function add_person_to_access_level($id_person,$id_access_level)
    {
        try {
            $responseArray = $this->postApi(
                "https://{$this->apiHost}/artemis/api/acs/{$this->apiVersion}/privilege/group/single/addPersons",
                [
                    "privilegeGroupId"=> $id_access_level,
                    "type" => 1,
                    "list" => [
                        [
                            "id" => $id_person
                        ]
                    ]
                ]
            );
            if (($responseArray["msg"] ?? null) !== "Success") {
                return null;
            }
            return true;
            
        } catch (\Exception $e) {
            Log::error('Error add person to access level ', [
                'exception' => $e,
            ]);
            return null;
        }
    }

    public function is_person_has_face($id_person)
    {
        try {
            $responseArray = $this->postApi(
                "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/person/personId/personInfo",
                [
                    "personCode"=> $id_person,
                    "appendInfo" => [
                        6
                    ]
                ],
            );
            if (($responseArray["msg"] ?? null) !== "Success") {
                return false;
            }

            $personPhoto = $responseArray['data']['personPhoto'] ?? null;
            $picUri = $personPhoto['picUri'] ?? null;

            // true = sudah ada face, false = belum ada
            return !empty($picUri);
            
        } catch (\Exception $e) {
            Log::error('Error get id from person code', [
                'person_code' => $id_person,
                'exception' => $e
            ]);
            return false;
        }
    }

    public function update_face_person($person,$id_person)
    {
        $jsonData = [
            "personId" => $id_person,
            "faceData"=> $person["photoDest"],
        ];
        $responseArray = $this->postApi(
            "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/person/face/update",
            $jsonData
        );

        return $responseArray;
    }

    public function send_person($person)
    {
        $jsonData = [
            "personCode" => (string)$person["id"],
            "personFamilyName" => "",
            "personGivenName" => $person["nama"],
            "orgIndexCode" => $person["id_group"],
            "remark" => $person["remark"] ?? "",
            "beginTime" => $person["beginTime"],
            "endTime" => $person["endTime"],
            "faces" => [
                [
                    "faceData"=> $person["photoDest"]
                ]
            ],
        ];
        
        if(!is_null($person["cardsAll"]) && !empty($person["cardsAll"])){
            $jsonData["cards"] = [];
            foreach($person["cardsAll"] as $cardNo){
                Log::alert("Card No 2: " . $cardNo);
                $convertCardNo = strval($this->convertCardHexToDec($cardNo));
                $jsonData["cards"][] = [
                    "cardNo" => $convertCardNo
                ];
            }
        }
        $responseArray = $this->postApi(
            "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/person/single/add",
            $jsonData
        );

        return $responseArray;
    }

    public function send_person_long_range($person)
    {
        $jsonData = [
            "personCode" => (string)$person["id"],
            "personFamilyName" => "",
            "personGivenName" => $person["nama"],
            "orgIndexCode" => $person["id_group"],
            "remark" => $person["remark"] ?? "",
            "beginTime" => $person["beginTime"],
            "endTime" => $person["endTime"],
            "faces" => [
                [
                    "faceData"=> $person["photoDest"]
                ]
            ],
        ];
        
        if(!is_null($person["cardsAll"]) && !empty($person["cardsAll"])){
            $jsonData["cards"] = [];
            foreach($person["cardsAll"] as $cardNo){
                Log::alert("Card No 2: " . $cardNo);
                $convertCardNo = strval($this->convertCardHexToDecLongRange($cardNo));
                $jsonData["cards"][] = [
                    "cardNo" => $convertCardNo
                ];
            }
        }
        $responseArray = $this->postApi(
            "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/person/single/add",
            $jsonData
        );

        return $responseArray;
    }

    public function update_person_card($cardsAll, $id)
    {
        $jsonData = [
            "personId" => $id,
        ];
        $jsonData["cards"] = [];
        foreach($cardsAll as $cardNo){
            Log::alert("Card No 1: " . $cardNo);
            $convertCardNo = strval($this->convertCardHexToDec($cardNo));
            $jsonData["cards"][] = [
                "cardNo" => $convertCardNo
            ];
        }
        $responseArray = $this->postApi(
            "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/person/single/update",
            $jsonData
        );
        $responseArray['card'] = $convertCardNo ?? null;
        return $responseArray;
    }

    public function update_person_card_long_range($cardsAll, $id)
    {
        $jsonData = [
            "personId" => $id,
        ];
        $jsonData["cards"] = [];
        foreach($cardsAll as $cardNo){
            Log::alert("Card No 1: " . $cardNo);
            $convertCardNo = strval($this->convertCardHexToDecLongRange($cardNo));
            $jsonData["cards"][] = [
                "cardNo" => $convertCardNo
            ];
        }
        $responseArray = $this->postApi(
            "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/person/single/update",
            $jsonData
        );
        $responseArray['card'] = $convertCardNo ?? null;
        return $responseArray;
    }

    public function get_person_id_by_card(string $cardNo)
    {
        $jsonData = [
            "pageNo"=> 1,
            "pageSize" => 10,
            "cardNo" => strval($this->convertCardHexToDec($cardNo)),
            "appendInfo" => [
                6
            ]
        ];
        $responseArray = $this->postApi(
            "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/person/advance/personList",
            $jsonData
        );

        if($responseArray["msg"] != "Success" || $responseArray["data"]["total"] == 0){
            return null;
        }
        return $responseArray["data"]["list"][0]["personId"] ?? null;
    }

    public function get_person_id_by_card_long_range(string $cardNo)
    {
        $jsonData = [
            "pageNo"=> 1,
            "pageSize" => 10,
            "cardNo" => strval($this->convertCardHexToDecLongRange($cardNo)),
            "appendInfo" => [
                6
            ]
        ];
        $responseArray = $this->postApi(
            "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/person/advance/personList",
            $jsonData
        );

        if($responseArray["msg"] != "Success" || $responseArray["data"]["total"] == 0){
            return null;
        }
        return $responseArray["data"]["list"][0]["personId"] ?? null;
    }

    public function delete_person_card($id_person_to_delete)
    {
        $jsonData = [
            "personId" => $id_person_to_delete,
        ];
        $jsonData["cards"] = [];
        $responseArray = $this->postApi(
            "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/person/single/update",
            $jsonData
        );
        return $responseArray;
    }

    public function update_person_info($jsonData)
    {
        $responseArray = $this->postApi(
            "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/person/single/update",
            $jsonData
        );

        return $responseArray;
    }

    public function convertCardHexToDec($hex){
        if (str_starts_with(strtolower($hex), '0x')) {
            $hex = substr($hex, 2);
        }
        if (strlen($hex) % 2 !== 0) {
            $hex = '0' . $hex;
        }
        $reversed = implode('', array_reverse(str_split($hex, 2)));
        $decimal = strval(hexdec($reversed));
        
        return str_pad($decimal, 10, '0', STR_PAD_LEFT);
    }

    public function convertCardHexToDecLongRange($hex){
        // Pastikan string bersih dari spasi dan ambil 6 karakter terakhir
        $hex = substr(trim($hex), -6);
        
        // Pisahkan menjadi 2 bagian
        $facilityHex = substr($hex, 0, 2);
        $cardHex = substr($hex, 2, 4);
        
        // Konversi hex ke desimal
        $facilityDec = hexdec($facilityHex);
        $cardDec = hexdec($cardHex);
        
        // Format: 3 digit Facility Code + 5 digit Card Number
        return sprintf("%03d%05d", $facilityDec, $cardDec);
    }

    public function excelDateToISO8601($excelDate)
    {
        $base = new DateTime('1899-12-30 00:00:00', new DateTimeZone('Asia/Jakarta'));

        $days = floor($excelDate);
        $seconds = round(($excelDate - $days) * 86400);

        $base->modify("+{$days} days");
        $base->modify("+{$seconds} seconds");

        return $base->format(DateTime::ATOM);
    }

    /**
     * Ambil daftar departemen / organisasi dari HCP API, dengan fallback daftar statis jika API tidak terjangkau.
     *
     * @return array<int, array{orgIndexCode: string, orgName: string}>
     */
    public function get_org_list(): array
    {
        try {
            $url = "https://{$this->apiHost}/artemis/api/resource/{$this->apiVersion}/org/advance/orgList";
            $res = $this->postApi($url, [
                'pageNo' => 1,
                'pageSize' => 500,
            ]);

            if (($res['msg'] ?? '') === 'Success' && !empty($res['data']['list'])) {
                $orgs = [];
                foreach ($res['data']['list'] as $item) {
                    if (!empty($item['orgIndexCode']) && !empty($item['orgName'])) {
                        $orgs[] = [
                            'orgIndexCode' => (string) $item['orgIndexCode'],
                            'orgName' => (string) ($item['orgPathName'] ?? $item['orgName']),
                        ];
                    }
                }
                if (!empty($orgs)) {
                    return $orgs;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('HCP get_org_list fallback: ' . $e->getMessage());
        }

        // Fallback daftar departemen yang terdaftar di HCP
        return [
            ['orgIndexCode' => '221', 'orgName' => 'All Persons and Vehicles/PERUMDIN'],
            ['orgIndexCode' => '230', 'orgName' => 'All Persons and Vehicles/PERUMDIN/PETROVOLI'],
            ['orgIndexCode' => '170', 'orgName' => 'All Persons and Vehicles/KANTOR PUSAT'],
            ['orgIndexCode' => '175', 'orgName' => 'All Persons and Vehicles/KANTOR PUSAT/BNI'],
            ['orgIndexCode' => '174', 'orgName' => 'All Persons and Vehicles/KANTOR PUSAT/MANDIRI'],
            ['orgIndexCode' => '176', 'orgName' => 'All Persons and Vehicles/KANTOR PUSAT/YAYASAN'],
            ['orgIndexCode' => '231', 'orgName' => 'All Persons and Vehicles/KANTOR PUSAT/VISITOR PKPM GRAHA'],
            ['orgIndexCode' => '219', 'orgName' => 'All Persons and Vehicles/DRIVER'],
            ['orgIndexCode' => '220', 'orgName' => 'All Persons and Vehicles/INTERNSHIP'],
            ['orgIndexCode' => '169', 'orgName' => 'All Persons and Vehicles/ANPER'],
            ['orgIndexCode' => '183', 'orgName' => 'All Persons and Vehicles/ANPER/PETRONIKA'],
            ['orgIndexCode' => '189', 'orgName' => 'All Persons and Vehicles/ANPER/AJG'],
            ['orgIndexCode' => '190', 'orgName' => 'All Persons and Vehicles/ANPER/AJG/INTERNSHIP'],
            ['orgIndexCode' => '191', 'orgName' => 'All Persons and Vehicles/ANPER/AJG/OUTSOURCE'],
            ['orgIndexCode' => '193', 'orgName' => 'All Persons and Vehicles/ANPER/FJM LAMA'],
            ['orgIndexCode' => '177', 'orgName' => 'All Persons and Vehicles/ANPER/PETROSIDA'],
            ['orgIndexCode' => '180', 'orgName' => 'All Persons and Vehicles/ANPER/PETROSIDA/OUTSOURCE'],
            ['orgIndexCode' => '179', 'orgName' => 'All Persons and Vehicles/ANPER/PETROSIDA/INTERNSHIP'],
            ['orgIndexCode' => '187', 'orgName' => 'All Persons and Vehicles/ANPER/RECARE'],
            ['orgIndexCode' => '195', 'orgName' => 'All Persons and Vehicles/ANPER/GRAHA SARANA GRESIK'],
            ['orgIndexCode' => '197', 'orgName' => 'All Persons and Vehicles/ANPER/PCS'],
            ['orgIndexCode' => '198', 'orgName' => 'All Persons and Vehicles/ANPER/GCS'],
        ];
    }

    /**
     * Petakan daftar akses_area pengajuan kartu akses ke ID Access Level HCP.
     *
     * @param array $aksesAreas
     * @return array<int, string>
     */
    public function mapAksesAreaToAccessLevels(array $aksesAreas): array
    {
        $map = [
            'Perumdin' => ['36'],
            'Kantor Pusat' => ['34', '46'],
            'Zona 1' => ['29'],
            'Zona 2' => ['30'],
            'Zona 3' => ['31'],
            'Zona 4' => ['32'],
            'Zona 5' => ['32'],
            'Jl Prof Moh Yamin' => ['35'],
            'Lift Lantai 1' => ['38'],
            'Lift Lantai 2' => ['39'],
            'Lift Lantai 3' => ['40'],
            'Lift Lantai 4' => ['41'],
            'Lift Lantai 5' => ['42'],
            'Lift Lantai 6' => ['43'],
            'Lift Lantai 7' => ['44'],
            'Lift Lantai 8' => ['45'],
            'Lift Lantai GF' => ['46'],
        ];

        $levels = [];
        foreach ($aksesAreas as $area) {
            if (isset($map[$area])) {
                foreach ($map[$area] as $idLvl) {
                    $levels[] = $idLvl;
                }
            }
        }

        return array_values(array_unique($levels));
    }
}
