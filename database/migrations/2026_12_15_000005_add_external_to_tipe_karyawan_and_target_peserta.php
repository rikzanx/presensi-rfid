<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddExternalToTipeKaryawanAndTargetPeserta extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement("ALTER TABLE persons MODIFY COLUMN tipe_karyawan ENUM('TKO', 'TKNO', 'EXTERNAL') NOT NULL");
        DB::statement("ALTER TABLE events MODIFY COLUMN target_peserta ENUM('TKO', 'TKNO', 'EXTERNAL', 'ALL') NOT NULL");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement("ALTER TABLE persons MODIFY COLUMN tipe_karyawan ENUM('TKO', 'TKNO') NOT NULL");
        DB::statement("ALTER TABLE events MODIFY COLUMN target_peserta ENUM('TKO', 'TKNO', 'ALL') NOT NULL");
    }
}
