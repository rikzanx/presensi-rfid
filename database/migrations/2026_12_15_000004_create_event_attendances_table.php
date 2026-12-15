<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEventAttendancesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('event_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->onDelete('cascade');
            $table->foreignId('person_id')->constrained('persons')->onDelete('restrict');
            $table->foreignId('person_card_id')->nullable()->constrained('person_cards')->onDelete('set null');
            $table->string('card_uid_snapshot', 64);
            $table->timestamp('tapped_at')->useCurrent();
            $table->string('keterangan', 255)->nullable();

            $table->unique(['event_id', 'person_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('event_attendances');
    }
}
