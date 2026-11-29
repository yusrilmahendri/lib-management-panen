<?php

use App\Models\DetailUpah;
use App\Models\Pekerja;
use App\Models\PeriodePanen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function makePeriodePanen(): PeriodePanen
{
    return PeriodePanen::create([
        'nama' => 'Panen November',
        'tanggal_mulai' => '2026-11-01',
        'metode_pembayaran' => 'kg',
        'tarif_kg' => 300,
    ]);
}

function makePekerja(string $nama): Pekerja
{
    return Pekerja::create(['nama' => $nama]);
}

it('stores kilogram wages for one worker', function () {
    $periode = makePeriodePanen();
    $pekerja = makePekerja('Along');

    $response = $this->post(route('detail-upah.store'), [
        'periode_panen_id' => $periode->id,
        'metode_pembayaran' => 'kg',
        'pekerja_ids' => [$pekerja->id],
        'jumlah_kg' => 2000,
        'tarif_per_kg' => 300,
    ]);

    $response->assertRedirect(route('detail-upah.index'));
    $this->assertDatabaseHas('detail_upah', [
        'pekerja_id' => $pekerja->id,
        'periode_panen_id' => $periode->id,
        'metode_pembayaran' => 'kg',
        'total_upah' => 600000,
    ]);
});

it('stores kilogram wages for several workers in one request', function () {
    $periode = makePeriodePanen();
    $pekerjas = [makePekerja('Along'), makePekerja('Bas'), makePekerja('Doyok')];

    $response = $this->post(route('detail-upah.store'), [
        'periode_panen_id' => $periode->id,
        'metode_pembayaran' => 'kg',
        'pekerja_ids' => collect($pekerjas)->pluck('id')->all(),
        'jumlah_kg' => 2000,
        'tarif_per_kg' => 300,
    ]);

    $response->assertRedirect(route('detail-upah.index'));
    expect(DetailUpah::where('periode_panen_id', $periode->id)->count())->toBe(3);
    expect((float) DetailUpah::where('periode_panen_id', $periode->id)->sum('total_upah'))->toBe(1800000.0);
});

it('stores hourly wages for several workers and includes them in period totals', function () {
    $periode = makePeriodePanen();
    $pekerjas = [makePekerja('Eng'), makePekerja('Herman')];

    $response = $this->post(route('detail-upah.store'), [
        'periode_panen_id' => $periode->id,
        'metode_pembayaran' => 'jam',
        'pekerja_ids' => collect($pekerjas)->pluck('id')->all(),
        'jumlah_jam' => 3,
        'tarif_per_jam' => 25000,
    ]);

    $response->assertRedirect(route('detail-upah.index'));
    expect(DetailUpah::where('periode_panen_id', $periode->id)->where('metode_pembayaran', 'jam')->count())->toBe(2);
    expect($periode->fresh()->hitungUpahJam())->toBe(150000.0);
});

it('rejects duplicate workers in the same harvest period without adding rows', function () {
    $periode = makePeriodePanen();
    $pekerja = makePekerja('Along');
    DetailUpah::create([
        'pekerja_id' => $pekerja->id,
        'periode_panen_id' => $periode->id,
        'metode_pembayaran' => 'kg',
        'hari_kerja' => 0,
        'tarif_harian' => 0,
        'jumlah_kg' => 200,
        'tarif_per_kg' => 300,
        'total_upah' => 60000,
        'upah_harian' => 60000,
    ]);

    $response = $this->from(route('detail-upah.create'))->post(route('detail-upah.store'), [
        'periode_panen_id' => $periode->id,
        'metode_pembayaran' => 'jam',
        'pekerja_ids' => [$pekerja->id],
        'jumlah_jam' => 3,
        'tarif_per_jam' => 25000,
    ]);

    $response->assertRedirect(route('detail-upah.create'));
    $response->assertSessionHasErrors('pekerja_ids');
    expect(DetailUpah::where('periode_panen_id', $periode->id)->count())->toBe(1);
});

it('rejects negative quantities and rates', function () {
    $periode = makePeriodePanen();
    $pekerja = makePekerja('Bas');

    $response = $this->from(route('detail-upah.create'))->post(route('detail-upah.store'), [
        'periode_panen_id' => $periode->id,
        'metode_pembayaran' => 'kg',
        'pekerja_ids' => [$pekerja->id],
        'jumlah_kg' => -1,
        'tarif_per_kg' => -300,
    ]);

    $response->assertRedirect(route('detail-upah.create'));
    $response->assertSessionHasErrors(['jumlah_kg', 'tarif_per_kg']);
    expect(DetailUpah::count())->toBe(0);
});

it('shows saved payment methods and totals in the detail list', function () {
    $periode = makePeriodePanen();
    $pekerja = makePekerja('Doyok');

    $this->post(route('detail-upah.store'), [
        'periode_panen_id' => $periode->id,
        'metode_pembayaran' => 'kg',
        'pekerja_ids' => [$pekerja->id],
        'jumlah_kg' => 2000,
        'tarif_per_kg' => 300,
    ]);

    $this->get(route('detail-upah.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('DetailUpah/Index')
            ->has('detailUpahs', 1)
            ->where('detailUpahs.0.total_upah', '600000.00')
            ->where('detailUpahs.0.periode_panen.id', $periode->id));
});

it('records and summarizes the hourly method for a harvest period', function () {
    $periode = makePeriodePanen();
    $pekerja = makePekerja('Herman');

    $this->post(route('detail-upah.store'), [
        'periode_panen_id' => $periode->id,
        'metode_pembayaran' => 'jam',
        'pekerja_ids' => [$pekerja->id],
        'jumlah_jam' => 3,
        'tarif_per_jam' => 25000,
    ]);

    $this->post(route('perhitungan-upah.store'), [
        'periode_panen_id' => $periode->id,
        'metode_pembayaran' => 'jam',
    ])->assertRedirect(route('perhitungan-upah.index'));

    $this->assertDatabaseHas('perhitungan_upah', [
        'periode_panen_id' => $periode->id,
        'metode_pembayaran' => 'jam',
        'total_jam' => 75000,
        'total_biaya' => 75000,
    ]);
});
