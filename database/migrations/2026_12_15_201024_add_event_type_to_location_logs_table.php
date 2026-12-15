<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('location_logs', function (Blueprint $table) {
            $table->string('event_type', 30)->default('heartbeat')->after('gps_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('location_logs', function (Blueprint $table) {
            $table->dropColumn('event_type');
        });
    }
};
