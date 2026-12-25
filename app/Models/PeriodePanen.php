<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * @property-read numeric|null $produksi
 * @property-read numeric|null $pendapatan
 * @property-read numeric|null $operasional
 * @property-read numeric|null $upah
 */
class PeriodePanen extends Model
{
    /** @use HasFactory<Factory<static>> */
    use HasFactory;

    protected $table = 'periode_panen';

    protected $fillable = [
        'nama',
        'tanggal_mulai',
        'tanggal_selesai',
        'metode_pembayaran',
        'tarif_kg',
        'tarif_harian',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'tarif_kg' => 'decimal:2',
        'tarif_harian' => 'decimal:2',
    ];

    /** @return HasMany<Panen, $this> */
    public function panens(): HasMany
    {
        return $this->hasMany(Panen::class, 'periode_panen_id');
    }

    /** @return HasMany<KelompokUpah, $this> */
    public function kelompokUpahs(): HasMany
    {
        return $this->hasMany(KelompokUpah::class);
    }

    /** @return HasMany<DetailUpah, $this> */
    public function detailUpahs(): HasMany
    {
        return $this->hasMany(DetailUpah::class, 'periode_panen_id');
    }

    /** @return HasOne<PerhitunganUpah, $this> */
    public function perhitunganUpah(): HasOne
    {
        return $this->hasOne(PerhitunganUpah::class, 'periode_panen_id');
    }

    /** @return HasMany<BiayaOperasional, $this> */
    public function biayaOperasionals(): HasMany
    {
        return $this->hasMany(BiayaOperasional::class, 'periode_panen_id');
    }

    /**
     * Hitung total berat panen (kg) pada periode ini.
     */
    public function totalBeratKg(): float
    {
        return (float) $this->panens()->where('rekap', false)->sum('berat');
    }

    /**
     * Hitung upah metode per kilogram.
     * U_kg = Total Berat × Tarif/kg
     */
    public function hitungUpahKg(): float
    {
        $detailUpahKg = $this->detailUpahs()->where('metode_pembayaran', 'kg');

        if ($detailUpahKg->exists()) {
            return (float) $detailUpahKg->sum('total_upah');
        }

        return $this->totalBeratKg() * (float) $this->tarif_kg;
    }

    /**
     * Hitung upah metode harian.
     * U_h = Σ (hari_kerja × tarif_harian) per pekerja
     */
    public function hitungUpahHarian(): float
    {
        return (float) $this->detailUpahs()->where('metode_pembayaran', 'harian')->sum('total_upah');
    }

    public function hitungUpahJam(): float
    {
        return (float) $this->detailUpahs()->where('metode_pembayaran', 'jam')->sum('total_upah');
    }

    public function validasiTanggal(string $tanggal, string $key): void
    {
        if ($tanggal < $this->tanggal_mulai->toDateString() || ($this->tanggal_selesai && $tanggal > $this->tanggal_selesai->toDateString())) {
            throw ValidationException::withMessages([$key => 'Tanggal di luar periode panen.']);
        }
    }

    public function totalBiayaOperasional(): float
    {
        return (float) $this->biayaOperasionals()->sum('jumlah');
    }

    public function totalBiaya(): float
    {
        return $this->detailUpahs()->sum('total_upah') + $this->totalBiayaOperasional();
    }

    /**
     * Selisih antara metode harian dan metode kg (B_h - B_kg).
     */
    public function selisih(): float
    {
        $totalBiayaKg = $this->hitungUpahKg() + $this->totalBiayaOperasional();
        $totalBiayaHarian = $this->hitungUpahHarian() + $this->totalBiayaOperasional();

        return $totalBiayaHarian - $totalBiayaKg;
    }

    /** @return Collection<int, array{id:int,nama:string,blok:list<array{nama:string,berat:float,pendapatan:float,belum_berat:int,belum_pendapatan:int}>,produksi:float,pendapatan:float,upah:float,operasional:float,biaya:float,laba:float}> */
    public static function laporan(bool $withBlocks = false): Collection
    {
        return self::query()->select(['id', 'nama', 'tanggal_mulai'])
            ->when($withBlocks, fn ($query) => $query->with(['panens' => fn ($panens) => $panens->where('rekap', false)->with('bloks')]))
            ->withSum(['panens as produksi' => fn ($q) => $q->transaksi()], 'berat')
            ->withSum(['panens as pendapatan' => fn ($q) => $q->transaksi()], 'aktual')
            ->withSum('detailUpahs as upah', 'total_upah')
            ->withSum('biayaOperasionals as operasional', 'jumlah')
            ->latest('tanggal_mulai')->get()->map(function (self $period) use ($withBlocks): array {
                $cost = round($period->upah + $period->operasional, 2);

                return [
                    'id' => $period->id, 'nama' => $period->nama ?? $period->tanggal_mulai->format('d/m/Y'),
                    'blok' => $withBlocks ? $period->laporanBlok() : [], 'produksi' => (float) $period->produksi, 'pendapatan' => (float) $period->pendapatan,
                    'upah' => (float) $period->upah, 'operasional' => (float) $period->operasional,
                    'biaya' => $cost, 'laba' => round($period->pendapatan - $cost, 2),
                ];
            });
    }

    /** @return list<array{nama:string,berat:float,pendapatan:float,belum_berat:int,belum_pendapatan:int}> */
    private function laporanBlok(): array
    {
        $summary = [];
        foreach ($this->panens as $nota) {
            foreach ($nota->alokasi() as $id => $row) {
                $summary[$id] ??= ['nama' => $row['nama'], 'berat' => 0.0, 'pendapatan' => 0.0, 'belum_berat' => 0, 'belum_pendapatan' => 0];
                foreach (['berat', 'pendapatan'] as $field) {
                    if ($row[$field] === null) {
                        $summary[$id]['belum_'.$field]++;
                    } else {
                        $summary[$id][$field] = round($summary[$id][$field] + $row[$field], 2);
                    }
                }
            }
        }

        return array_values($summary);
    }
}
