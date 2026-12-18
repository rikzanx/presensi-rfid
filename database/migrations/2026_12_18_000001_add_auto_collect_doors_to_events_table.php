<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAutoCollectDoorsToEventsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('events', function (Blueprint $table) {
            $table->boolean('auto_collect_enabled')->default(false)->after('status');
            $table->text('subscribed_door_codes')->nullable()->after('auto_collect_enabled');
            $table->string('access_event_types', 255)->nullable()->after('subscribed_door_codes');
            $table->timestamp('last_auto_collect_at')->nullable()->after('access_event_types');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn([
                'auto_collect_enabled',
                'subscribed_door_codes',
                'access_event_types',
                'last_auto_collect_at',
            ]);
        });
    }
}
