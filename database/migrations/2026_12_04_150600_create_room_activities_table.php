<?php

use App\Enums\GpsStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->timestamp('entered_at');
            $table->timestamp('exited_at')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->decimal('entry_lat', 10, 7)->nullable();
            $table->decimal('entry_lng', 10, 7)->nullable();
            $table->decimal('exit_lat', 10, 7)->nullable();
            $table->decimal('exit_lng', 10, 7)->nullable();
            $table->decimal('last_lat', 10, 7)->nullable();
            $table->decimal('last_lng', 10, 7)->nullable();
            $table->float('last_accuracy')->nullable();
            $table->float('last_distance_meters')->nullable();
            $table->string('last_gps_status', 30)->default(GpsStatus::Unknown->value);
            $table->timestamp('last_gps_at')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['room_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_activities');
    }
};
