<?php

use App\Models\BiayaOperasional;
use App\Models\BlokKebun;
use App\Models\DetailUpah;
use App\Models\KelompokUpah;
use App\Models\Panen;
use App\Models\Pekerja;
use App\Models\PeriodePanen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    $this->period = PeriodePanen::create(['tanggal_mulai' => '2026-11-01', 'metode_pembayaran' => 'kg']);
    $this->blocks = collect(['A', 'B'])->map(fn (string $name): int => BlokKebun::create(['nama' => $name])->id)->all();
    $this->nota = ['tanggal' => '2026-11-02', 'nomor' => 'S1', 'mode' => 'gabungan', 'blok' => array_map(fn (int $id): array => ['id' => $id], $this->blocks), 'berat' => 6005, 'harga' => 3000, 'aktual' => 18014000];
    $this->payload = ['periode_panen_id' => $this->period->id, 'nota' => [$this->nota]];
});

it('counts each sale once and excludes recap sheets and unconfirmed revenue', function (): void {
    $split = [...$this->nota, 'nomor' => 'S2', 'mode' => 'blok', 'blok' => [['id' => $this->blocks[0], 'berat' => 60], ['id' => $this->blocks[1], 'berat' => 40]], 'harga' => 3100, 'aktual' => 310000];
    $this->post(route('panen.store'), [...$this->payload, 'nota' => [$this->nota, $split, [...$this->nota, 'rekap' => true, 'nomor' => 'R'], [...$this->nota, 'nomor' => 'S3', 'aktual' => null]]])->assertRedirect(route('panen.index'));
    expect(Panen::first()->bloks->pluck('pivot.berat')->all())->toBe([null, null]);
    expect(Panen::where('nomor', 'S2')->first()->berat)->toBe('100.00');
    expect($this->period->totalBeratKg())->toBe(12110.0);
    $this->get(route('panen.index'))->assertInertia(fn (Assert $page) => $page->where('panens.3.sistem', 18015000)->where('panens.3.selisih', -1000));
    $this->get(route('perhitungan-upah.index'))->assertInertia(fn (Assert $page) => $page->where('laporan.0.blok.0.belum_berat', 2)->where('laporan.0.blok.0.berat', 60)->where('laporan.0.blok.0.pendapatan', 186000));
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('summary.totalPanenKg', 12110)->where('summary.pendapatan', 18324000));
});

it('rolls back duplicate notes and files and refreshes reports on edit and delete', function (): void {
    Storage::fake('local');
    $nota = [...$this->nota, 'foto' => UploadedFile::fake()->create('nota.jpg', 10, 'image/jpeg')];
    $this->post(route('panen.store'), [...$this->payload, 'nota' => [$nota, $this->nota]])->assertSessionHasErrors('nota.1.nomor');
    expect(Panen::count())->toBe(0);
    expect(Storage::disk('local')->allFiles())->toBe([]);
    $this->post(route('panen.store'), [...$this->payload, 'nota' => [$nota]])->assertSessionHasNoErrors();
    $panen = Panen::firstOrFail();
    Storage::disk('local')->assertExists($panen->foto);
    $this->put(route('panen.update', $panen), [...$this->payload, 'nota' => [[...$this->nota, 'aktual' => 123]]])->assertSessionHasNoErrors();
    expect(PeriodePanen::laporan()->first()['pendapatan'])->toBe(123.0);
    $this->delete(route('panen.destroy', $panen))->assertRedirect(route('panen.index'));
    expect($this->period->totalBeratKg())->toBe(0.0);
    Storage::disk('local')->assertMissing($panen->foto);
});

it('splits one kg pool and adds separate hourly work with individual overrides', function (): void {
    $this->post(route('panen.store'), $this->payload)->assertSessionHasNoErrors();
    $nota = Panen::firstOrFail();
    $a = Pekerja::create(['nama' => 'Adi'])->id;
    $b = Pekerja::create(['nama' => 'Ina'])->id;
    $kg = ['periode_panen_id' => $this->period->id, 'tanggal' => '2026-11-03', 'metode' => 'kg', 'blok' => $this->blocks, 'panen_id' => $nota->id, 'tarif' => 300, 'berat' => 1, 'anggota' => [['id' => $a], ['id' => $b, 'bobot' => 0.5]]];
    $jam = [...$kg, 'metode' => 'jam', 'panen_id' => null, 'blok' => [$this->blocks[0]], 'tarif' => 20000, 'jam' => 3, 'anggota' => [['id' => $a], ['id' => $b, 'jam' => 2, 'tarif' => 25000]]];
    $this->post(route('detail-upah.store'), ['kelompok' => [$kg, $kg]])->assertSessionHasErrors('kelompok.1.panen_id');
    expect(KelompokUpah::count())->toBe(0);
    $this->post(route('detail-upah.store'), ['kelompok' => [$kg, $jam, [...$jam, 'blok' => [$this->blocks[1]]]]])->assertRedirect(route('detail-upah.index'));
    expect($this->period->hitungUpahKg())->toBe(1801500.0);
    expect((float) DetailUpah::where('pekerja_id', $a)->sum('total_upah'))->toBe(1321000.0);
    expect($this->period->hitungUpahJam())->toBe(220000.0);
    BiayaOperasional::create(['periode_panen_id' => $this->period->id, 'kategori' => 'Bensin', 'jumlah' => 100000]);
    $this->get(route('perhitungan-upah.index'))->assertInertia(fn (Assert $page) => $page->where('laporan.0.laba', 15892500));
    $this->post(route('detail-upah.store'), ['kelompok' => [$jam]])->assertSessionHasErrors('kelompok.0');
    $this->delete(route('panen.destroy', $nota))->assertSessionHasErrors('hapus');
    $detail = DetailUpah::firstOrFail();
    $this->put(route('detail-upah.update', $detail), ['kelompok' => [[...$kg, 'tarif' => 100]]])->assertSessionHasNoErrors();
    expect($this->period->hitungUpahKg())->toBe(600500.0);
    $this->delete(route('detail-upah.destroy', $detail))->assertRedirect(route('detail-upah.index'));
    expect($this->period->totalBiaya())->toBe(320000.0);
});

it('commits notes with their wage groups together or rolls the entire submission back', function (): void {
    $worker = Pekerja::create(['nama' => 'Ani']);
    $group = ['tanggal' => '2026-11-02', 'metode' => 'kg', 'tarif' => 300, 'anggota' => [['id' => $worker->id]]];
    $first = [...$this->nota, 'kelompok' => [$group]];
    $second = [...$this->nota, 'nomor' => 'S2', 'berat' => 100, 'harga' => 3200, 'aktual' => 320000, 'kelompok' => [$group]];
    $this->post(route('panen.store'), [...$this->payload, 'nota' => [$first, [...$second, 'kelompok' => [$group, $group]]]])->assertSessionHasErrors('kelompok.2.panen_id');
    expect(Panen::count())->toBe(0);
    expect(DetailUpah::count())->toBe(0);
    $this->post(route('panen.store'), [...$this->payload, 'nota' => [$first, $second]])->assertRedirect(route('panen.index'));
    expect(Panen::count())->toBe(2);
    expect($this->period->totalBiaya())->toBe(1831500.0);
    $this->get(route('detail-upah.create'))->assertInertia(fn (Assert $page) => $page->has('panens.0.bloks', 2));
});

it('migrates an original single-block harvest without inventing a sale or changing daily wages', function (): void {
    $migration = require database_path('migrations/2026_12_25_154129_add_nota_and_kelompok_upah.php');
    $filters = require database_path('migrations/2026_12_25_155700_add_dashboard_filters.php');
    $filters->down();
    $migration->down();
    $id = Panen::create(['periode_panen_id' => $this->period->id, 'blok_kebun_id' => $this->blocks[0], 'berat' => 501.25])->id;
    $worker = Pekerja::create(['nama' => 'Ina']);
    $detail = DetailUpah::create(['periode_panen_id' => $this->period->id, 'pekerja_id' => $worker->id, 'hari_kerja' => 2, 'tarif_harian' => 50000, 'upah_harian' => 100000, 'total_upah' => 100000]);
    $migration->up();
    $filters->up();
    $panen = Panen::findOrFail($id);
    expect($panen->bloks->sole()->id)->toBe($this->blocks[0]);
    expect((float) $panen->bloks->sole()->pivot->berat)->toBe(501.25);
    expect(PeriodePanen::laporan()->first())->toMatchArray(['produksi' => 501.25, 'pendapatan' => 0.0, 'upah' => 100000.0, 'laba' => -100000.0]);
    $this->put(route('detail-upah.update', $detail), ['hari_kerja' => 3, 'tarif_harian' => 50000])->assertRedirect(route('detail-upah.index'));
    expect($this->period->totalBiaya())->toBe(150000.0);
});

it('refuses duplicate blocks, missing splits and dates outside the period', function (): void {
    $this->post(route('panen.store'), [...$this->payload, 'nota' => [[...$this->nota, 'mode' => 'blok']]])->assertSessionHasErrors('nota.0.blok');
    $block = $this->nota['blok'][0];
    $this->post(route('panen.store'), [...$this->payload, 'nota' => [[...$this->nota, 'blok' => [$block, $block]]]])->assertSessionHasErrors('nota.0.blok');
    $this->post(route('panen.store'), [...$this->payload, 'nota' => [[...$this->nota, 'tanggal' => '2026-10-01']]])->assertSessionHasErrors('nota.0.tanggal');
    expect(Panen::count())->toBe(0);
});

it('preserves cents on equal splits and rejects duplicate members, wrong periods and recap references', function (): void {
    $this->post(route('panen.store'), [...$this->payload, 'nota' => [$this->nota, [...$this->nota, 'nomor' => 'R', 'rekap' => true]]])->assertSessionHasNoErrors();
    $members = collect(['Ina', 'Ani', 'Adi'])->map(fn (string $nama): array => ['id' => Pekerja::create(['nama' => $nama])->id])->all();
    $group = ['periode_panen_id' => $this->period->id, 'tanggal' => '2026-11-02', 'metode' => 'kg', 'blok' => $this->blocks, 'panen_id' => Panen::first()->id, 'tarif' => 1, 'anggota' => $members];
    $other = PeriodePanen::create(['tanggal_mulai' => '2026-11-01', 'metode_pembayaran' => 'kg']);
    foreach ([['periode_panen_id' => $other->id], ['panen_id' => Panen::where('rekap', true)->first()->id], ['blok' => [$this->blocks[0]]]] as $case) {
        $this->post(route('detail-upah.store'), ['kelompok' => [[...$group, ...$case]]])->assertSessionHasErrors('kelompok.0.panen_id');
    }
    $this->post(route('detail-upah.store'), ['kelompok' => [[...$group, 'anggota' => [$members[0], $members[0]]]]])->assertSessionHasErrors('kelompok.0');
    $this->post(route('detail-upah.store'), ['kelompok' => [$group]])->assertSessionHasNoErrors();
    expect(DetailUpah::orderBy('id')->pluck('total_upah')->all())->toBe(['2001.67', '2001.66', '2001.67']);
    $this->put(route('panen.update', Panen::first()), [...$this->payload, 'nota' => [[...$this->nota, 'berat' => 200]]])->assertSessionHasErrors('nota.0.berat');
    $this->get(route('detail-upah.edit', DetailUpah::first()))->assertInertia(fn (Assert $page) => $page->has('detail.kelompok.details', 3));
});

it('recognizes a repeated unnumbered sale even if the block order changes', function (): void {
    $nota = [...$this->nota, 'nomor' => null];
    $this->post(route('panen.store'), [...$this->payload, 'nota' => [$nota]])->assertSessionHasNoErrors();
    $this->post(route('panen.store'), [...$this->payload, 'nota' => [[...$nota, 'blok' => array_reverse($nota['blok'])]]])->assertSessionHasErrors('nota.0.nomor');
    $this->post(route('panen.store'), $this->payload)->assertSessionHasErrors('nota.0.nomor');
    expect($this->period->totalBeratKg())->toBe(6005.0);
});

it('protects workers and blocks used in manual wages and rejects repeated manual work', function (): void {
    $worker = Pekerja::create(['nama' => 'Lia']);
    $row = ['tanggal' => '2026-11-03', 'periode_panen_id' => $this->period->id, 'metode' => 'kg', 'berat' => 120, 'blok' => $this->blocks, 'tarif' => 300, 'anggota' => [['id' => $worker->id]]];
    $this->post(route('detail-upah.store'), ['kelompok' => [$row]])->assertSessionHasNoErrors();
    $this->post(route('detail-upah.store'), ['kelompok' => [$row]])->assertSessionHasErrors('kelompok.0');
    $this->delete(route('pekerja.destroy', $worker))->assertSessionHasErrors('hapus');
    $this->delete(route('blok-kebun.destroy', $this->blocks[0]))->assertSessionHasErrors('hapus');
    expect($this->period->totalBiaya())->toBe(36000.0);
});
