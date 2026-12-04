<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->constrained('buildings')->cascadeOnDelete();
            $table->unsignedTinyInteger('floor')->default(1);
            $table->string('code')->unique();
            $table->string('name');
            $table->string('type', 30)->default('kelas');
            $table->string('qr_token')->unique();
            $table->integer('iso_x')->default(0);
            $table->integer('iso_y')->default(0);
            $table->integer('iso_w')->default(120);
            $table->integer('iso_h')->default(90);
            $table->string('color', 20)->default('#0ea5e9');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('radius_meters')->default(35);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['building_id', 'floor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
