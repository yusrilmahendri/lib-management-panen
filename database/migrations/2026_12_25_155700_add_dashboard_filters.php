<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biaya_operasional',function(Blueprint $table):void{
            $table->date('tanggal')->nullable();
            $table->foreignId('blok_kebun_id')->nullable()->constrained('blok_kebun')->restrictOnDelete();
            $table->index(['periode_panen_id','tanggal']);
        });
        foreach(['panen','kelompok_upah'] as $name){
            Schema::table($name,function(Blueprint $table):void{
                $table->index(['periode_panen_id','tanggal']);
            });
        }
        Schema::table('periode_panen',function(Blueprint $table):void{
            $table->index(['tanggal_mulai','id']);
        });
    }
    public function down():void
    {
        foreach(['biaya_operasional','panen','kelompok_upah'] as $name){
            Schema::table($name,function(Blueprint $table):void{
                $table->dropIndex(['periode_panen_id','tanggal']);
            });
        }
        Schema::table('biaya_operasional',function(Blueprint $table):void{
            $table->dropConstrainedForeignId('blok_kebun_id');
            $table->dropColumn('tanggal');
        });
        Schema::table('periode_panen',function(Blueprint $table):void{
            $table->dropIndex(['tanggal_mulai','id']);
        });
    }
};
