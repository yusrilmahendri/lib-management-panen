<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PeriodePanen extends Model
{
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

    public function panens()
    {
        return $this->hasMany(Panen::class, 'periode_panen_id');
    }

    public function detailUpahs()
    {
        return $this->hasMany(DetailUpah::class, 'periode_panen_id');
    }

    public function perhitunganUpah()
    {
        return $this->hasOne(PerhitunganUpah::class, 'periode_panen_id');
    }

    public function biayaOperasionals()
    {
        return $this->hasMany(BiayaOperasional::class, 'periode_panen_id');
    }

    /**
     * Hitung total berat panen (kg) pada periode ini.
     */
    public function totalBeratKg(): float
    {
        return (float) $this->panens()->sum('berat');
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

    /**
     * Total biaya operasional pada periode ini.
     */
    public function totalBiayaOperasional(): float
    {
        return (float) $this->biayaOperasionals()->sum('jumlah');
    }

    /**
     * Total biaya = upah aktual (sesuai metode) + biaya operasional.
     */
    public function totalBiaya(): float
    {
        $upah = match ($this->metode_pembayaran) {
            'kg' => $this->hitungUpahKg(),
            'jam' => $this->hitungUpahJam(),
            default => $this->hitungUpahHarian(),
        };

        return $upah + $this->totalBiayaOperasional();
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
}
