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
        Schema::table('room_activities', function (Blueprint $table) {
            $table->boolean('wifi_verified')->default(false)->after('last_gps_at');
            $table->timestamp('last_push_reminded_at')->nullable()->after('wifi_verified');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('room_activities', function (Blueprint $table) {
            $table->dropColumn(['wifi_verified', 'last_push_reminded_at']);
        });
    }
};
