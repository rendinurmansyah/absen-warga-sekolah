<?php

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nip')->unique()->nullable()->after('id');
            $table->string('role', 20)->default(UserRole::Guru->value)->after('password');
            $table->string('photo_path')->nullable()->after('role');
            $table->string('phone', 30)->nullable()->after('photo_path');
            $table->string('gender', 10)->nullable()->after('phone');
            $table->text('address')->nullable()->after('gender');
            $table->string('position')->nullable()->after('address');
            $table->string('additional_duty')->nullable()->after('position');
            $table->json('subjects')->nullable()->after('additional_duty');
            $table->foreignId('work_room_id')->nullable()->after('subjects')->constrained('rooms')->nullOnDelete();
            $table->string('work_shift')->nullable()->after('work_room_id');
            $table->string('qr_secret')->unique()->nullable()->after('work_shift');
            $table->unsignedInteger('token_version')->default(1)->after('qr_secret');
            $table->boolean('is_active')->default(true)->after('token_version');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('work_room_id');
            $table->dropColumn([
                'nip',
                'role',
                'photo_path',
                'phone',
                'gender',
                'address',
                'position',
                'additional_duty',
                'subjects',
                'work_shift',
                'qr_secret',
                'token_version',
                'is_active',
            ]);
        });
    }
};
