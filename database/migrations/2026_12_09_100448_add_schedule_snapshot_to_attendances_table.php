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
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('attendance_mode', 30)->nullable()->after('status');
            $table->string('scheduled_start_time', 8)->nullable()->after('attendance_mode');
            $table->string('scheduled_end_time', 8)->nullable()->after('scheduled_start_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['attendance_mode', 'scheduled_start_time', 'scheduled_end_time']);
        });
    }
};
