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
        Schema::create('panen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blok_kebun_id')->constrained('blok_kebun')->onDelete('cascade');
            $table->foreignId('periode_panen_id')->constrained('periode_panen')->onDelete('cascade');
            $table->decimal('berat', 15, 2); // kilogram
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('panen');
    }
};
