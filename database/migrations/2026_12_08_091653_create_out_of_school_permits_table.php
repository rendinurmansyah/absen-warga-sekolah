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
        Schema::create('out_of_school_permits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('permit_type', 40)->default('pembelajaran_luar');
            $table->string('destination_or_note', 200)->nullable();
            $table->timestamp('departed_at');
            $table->timestamp('returned_at')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->decimal('depart_lat', 10, 7)->nullable();
            $table->decimal('depart_lng', 10, 7)->nullable();
            $table->decimal('return_lat', 10, 7)->nullable();
            $table->decimal('return_lng', 10, 7)->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['user_id', 'date']);
            $table->index(['status', 'departed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('out_of_school_permits');
    }
};
