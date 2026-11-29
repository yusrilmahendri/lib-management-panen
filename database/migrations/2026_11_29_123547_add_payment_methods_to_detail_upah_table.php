<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('detail_upah', function (Blueprint $table): void {
            $table->enum('metode_pembayaran', ['kg', 'jam', 'harian'])->default('harian');
            $table->decimal('jumlah_kg', 15, 2)->nullable();
            $table->decimal('tarif_per_kg', 15, 2)->nullable();
            $table->decimal('jumlah_jam', 15, 2)->nullable();
            $table->decimal('tarif_per_jam', 15, 2)->nullable();
            $table->decimal('total_upah', 15, 2)->default(0);
        });

        DB::table('detail_upah')->update(['total_upah' => DB::raw('hari_kerja * tarif_harian')]);

        Schema::table('perhitungan_upah', function (Blueprint $table): void {
            $table->enum('metode_pembayaran', ['kg', 'jam', 'harian'])->change();
            $table->decimal('total_jam', 15, 2)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('perhitungan_upah')->where('metode_pembayaran', 'jam')->update(['metode_pembayaran' => 'harian']);

        Schema::table('detail_upah', function (Blueprint $table): void {
            $table->dropColumn(['metode_pembayaran', 'jumlah_kg', 'tarif_per_kg', 'jumlah_jam', 'tarif_per_jam', 'total_upah']);
        });

        Schema::table('perhitungan_upah', function (Blueprint $table): void {
            $table->dropColumn('total_jam');
            $table->enum('metode_pembayaran', ['kg', 'harian'])->change();
        });
    }
};
