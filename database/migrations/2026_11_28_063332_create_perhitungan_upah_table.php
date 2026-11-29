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
        Schema::create('perhitungan_upah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_panen_id')->constrained('periode_panen')->onDelete('cascade');
            $table->enum('metode_pembayaran', ['kg', 'harian']);
            $table->decimal('total_kg', 15, 2)->nullable();
            $table->decimal('total_harian', 15, 2)->nullable();
            $table->decimal('total_operasional', 15, 2)->nullable();
            $table->decimal('total_biaya', 15, 2)->nullable();
            $table->decimal('selisih', 15, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('perhitungan_upah');
    }
};
