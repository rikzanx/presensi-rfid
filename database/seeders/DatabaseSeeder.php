<?php

namespace Database\Seeders;

use App\Models\Person;
use App\Models\PersonCard;
use App\Models\User;
use App\Services\RfidConverter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $personsData = [
            [
                'nomor_id' => 'TKO-001',
                'nama' => 'Ahmad Fauzi',
                'tipe_karyawan' => 'TKO',
                'is_active' => true,
                'cards' => [
                    ['card_uid' => RfidConverter::toHikPerson('00548558', RfidConverter::FORMAT_READERA), 'label' => 'Kartu Utama', 'is_active' => true],
                    ['card_uid' => RfidConverter::toHikPerson('00548559', RfidConverter::FORMAT_READERA), 'label' => 'Kartu Cadangan', 'is_active' => true],
                ],
            ],
            [
                'nomor_id' => 'TKO-002',
                'nama' => 'Budi Santoso',
                'tipe_karyawan' => 'TKO',
                'is_active' => true,
                'cards' => [
                    ['card_uid' => RfidConverter::toHikPerson('00548560', RfidConverter::FORMAT_READERA), 'label' => 'Kartu Utama', 'is_active' => true],
                ],
            ],
            [
                'nomor_id' => 'TKO-003',
                'nama' => 'Citra Lestari',
                'tipe_karyawan' => 'TKO',
                'is_active' => true,
                'cards' => [
                    ['card_uid' => RfidConverter::toHikPerson('00548561', RfidConverter::FORMAT_READERA), 'label' => 'Kartu Utama', 'is_active' => true],
                    ['card_uid' => RfidConverter::toHikPerson('00548562', RfidConverter::FORMAT_READERA), 'label' => 'KIB Sementara', 'is_active' => false],
                ],
            ],
            [
                'nomor_id' => 'TKO-004',
                'nama' => 'Dedi Pratama',
                'tipe_karyawan' => 'TKO',
                'is_active' => false,
                'cards' => [
                    ['card_uid' => RfidConverter::toHikPerson('00548563', RfidConverter::FORMAT_READERA), 'label' => 'Kartu Utama', 'is_active' => false],
                ],
            ],
            [
                'nomor_id' => 'TKNO-001',
                'nama' => 'Eko Prasetyo',
                'tipe_karyawan' => 'TKNO',
                'is_active' => true,
                'cards' => [
                    ['card_uid' => RfidConverter::toHikPerson('00548564', RfidConverter::FORMAT_READERA), 'label' => 'Kartu Utama', 'is_active' => true],
                    ['card_uid' => RfidConverter::toHikPerson('00548565', RfidConverter::FORMAT_READERA), 'label' => 'Kartu Cadangan', 'is_active' => true],
                ],
            ],
            [
                'nomor_id' => 'TKNO-002',
                'nama' => 'Fitri Handayani',
                'tipe_karyawan' => 'TKNO',
                'is_active' => true,
                'cards' => [
                    ['card_uid' => RfidConverter::toHikPerson('00548566', RfidConverter::FORMAT_READERA), 'label' => 'Kartu Utama', 'is_active' => true],
                ],
            ],
            [
                'nomor_id' => 'TKNO-003',
                'nama' => 'Gilang Ramadhan',
                'tipe_karyawan' => 'TKNO',
                'is_active' => true,
                'cards' => [
                    ['card_uid' => RfidConverter::toHikPerson('00548567', RfidConverter::FORMAT_READERA), 'label' => 'Kartu Utama', 'is_active' => true],
                    ['card_uid' => RfidConverter::toHikPerson('00548568', RfidConverter::FORMAT_READERA), 'label' => 'Kartu Cadangan', 'is_active' => true],
                ],
            ],
            [
                'nomor_id' => 'TKNO-004',
                'nama' => 'Hendra Wijaya',
                'tipe_karyawan' => 'TKNO',
                'is_active' => true,
                'cards' => [
                    ['card_uid' => RfidConverter::toHikPerson('00548569', RfidConverter::FORMAT_READERA), 'label' => 'Kartu Utama', 'is_active' => true],
                ],
            ],
        ];

        DB::transaction(function () use ($personsData) {
            User::firstOrCreate(
                ['email' => 'admin@presensi.local'],
                [
                    'name' => 'Administrator',
                    'password' => Hash::make('password'),
                ]
            );

            foreach ($personsData as $item) {
                $cards = $item['cards'];
                unset($item['cards']);

                $person = Person::firstOrCreate(
                    ['nomor_id' => $item['nomor_id']],
                    $item
                );

                foreach ($cards as $cardData) {
                    PersonCard::firstOrCreate(
                        ['card_uid' => $cardData['card_uid']],
                        [
                            'person_id' => $person->id,
                            'label' => $cardData['label'],
                            'is_active' => $cardData['is_active'],
                        ]
                    );
                }
            }
        });
    }
}
