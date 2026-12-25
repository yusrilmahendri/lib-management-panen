<?php

namespace Database\Factories;

use App\Models\KelompokUpah;
use App\Models\PeriodePanen;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KelompokUpah>
 */
class KelompokUpahFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'periode_panen_id' => fn (): int => PeriodePanen::create(['tanggal_mulai' => today(), 'metode_pembayaran' => 'kg'])->id,
            'tanggal' => today()->toDateString(),
            'metode' => 'jam',
            'tarif' => 25000,
            'jam' => 4,
        ];
    }
}
