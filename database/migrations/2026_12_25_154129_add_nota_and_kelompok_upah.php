<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('panen', function (Blueprint $table): void {
            $table->unsignedBigInteger('blok_kebun_id')->nullable()->change();
            $table->date('tanggal')->nullable();
            $table->string('nomor', 100)->nullable();
            $table->decimal('harga', 15, 2)->nullable();
            $table->decimal('aktual', 15, 2)->nullable();
            $table->boolean('rekap')->default(false);
            $table->text('catatan')->nullable();
            $table->string('foto')->nullable();
            $table->unique(['periode_panen_id', 'nomor']);
        });
        Schema::create('blok_kebun_panen', function (Blueprint $table): void {
            $table->foreignId('panen_id')->constrained('panen')->cascadeOnDelete();
            $table->foreignId('blok_kebun_id')->constrained('blok_kebun')->restrictOnDelete();
            $table->decimal('berat', 15, 2)->nullable();
            $table->primary(['panen_id', 'blok_kebun_id']);
        });
        DB::table('blok_kebun_panen')->insertUsing(['panen_id', 'blok_kebun_id', 'berat'], DB::table('panen')->select('id', 'blok_kebun_id', 'berat'));

        Schema::create('kelompok_upah', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('periode_panen_id')->constrained('periode_panen')->cascadeOnDelete();
            $table->foreignId('panen_id')->nullable()->constrained('panen')->nullOnDelete();
            $table->date('tanggal');
            $table->string('tugas', 100)->nullable();
            $table->string('metode', 3);
            $table->decimal('berat', 15, 2)->nullable();
            $table->decimal('tarif', 15, 2);
            $table->decimal('jam', 5, 2)->nullable();
            $table->timestamps();
        });
        Schema::create('blok_kebun_kelompok_upah', function (Blueprint $table): void {
            $table->foreignId('kelompok_upah_id')->constrained('kelompok_upah')->cascadeOnDelete();
            $table->foreignId('blok_kebun_id')->constrained('blok_kebun')->restrictOnDelete();
            $table->primary(['kelompok_upah_id', 'blok_kebun_id']);
        });
        Schema::table('detail_upah', function (Blueprint $table): void {
            $table->foreignId('kelompok_upah_id')->nullable()->constrained('kelompok_upah')->cascadeOnDelete();
            $table->decimal('bobot', 8, 2)->nullable();
            $table->unique(['kelompok_upah_id', 'pekerja_id']);
        });
    }

    public function down(): void
    {
        if (DB::table('kelompok_upah')->exists() || DB::table('panen')->whereNotNull('tanggal')->exists()) {
            throw new RuntimeException('Arsipkan dan pindahkan nota serta kelompok upah sebelum rollback.');
        }
        Schema::table('detail_upah', function (Blueprint $table): void {
            $table->dropUnique(['kelompok_upah_id', 'pekerja_id']);
            $table->dropConstrainedForeignId('kelompok_upah_id');
            $table->dropColumn('bobot');
        });
        Schema::drop('blok_kebun_kelompok_upah');
        Schema::drop('kelompok_upah');
        Schema::drop('blok_kebun_panen');
        Schema::table('panen', function (Blueprint $table): void {
            $table->dropUnique(['periode_panen_id', 'nomor']);
            $table->dropColumn(['tanggal', 'nomor', 'harga', 'aktual', 'rekap', 'catatan', 'foto']);
            $table->unsignedBigInteger('blok_kebun_id')->nullable(false)->change();
        });
    }
};
