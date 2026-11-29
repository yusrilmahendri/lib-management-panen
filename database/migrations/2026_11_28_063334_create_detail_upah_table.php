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
        Schema::create('detail_upah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pekerja_id')->constrained('pekerja')->onDelete('cascade');
            $table->foreignId('periode_panen_id')->constrained('periode_panen')->onDelete('cascade');
            $table->integer('hari_kerja');
            $table->decimal('tarif_harian', 15, 2);
            $table->decimal('upah_harian', 15, 2)->generatedAs('hari_kerja * tarif_harian');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_upah');
    }
};
