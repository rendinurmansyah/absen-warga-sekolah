<?php

use Database\Seeders\SchoolFloorplanSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        (new SchoolFloorplanSeeder)->run();
    }

    public function down(): void
    {
        // Tidak menghapus data gedung saat rollback agar log absensi/aktivitas tetap aman
    }
};
