<?php

namespace Database\Seeders;

use App\Models\BlokKebun;
use App\Models\KelompokUpah;
use App\Models\Pekerja;
use Illuminate\Database\Seeder;

class KelompokUpahSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $blok = BlokKebun::firstOrCreate(['nama' => 'Blok contoh']);
        $pekerja = Pekerja::firstOrCreate(['nama' => 'Pekerja contoh']);
        $group = KelompokUpah::factory()->create();
        $group->bloks()->attach($blok);
        $group->details()->create([
            'periode_panen_id' => $group->periode_panen_id, 'pekerja_id' => $pekerja->id, 'metode_pembayaran' => 'jam',
            'jumlah_jam' => $group->jam, 'tarif_per_jam' => $group->tarif, 'hari_kerja' => 0, 'tarif_harian' => 0,
            'total_upah' => $group->jam * $group->tarif, 'upah_harian' => $group->jam * $group->tarif,
        ]);
    }
}
