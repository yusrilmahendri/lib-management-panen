<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetailUpah extends Model
{
    use HasFactory;

    protected $table = 'detail_upah';

    protected $fillable = [
        'pekerja_id',
        'periode_panen_id',
        'metode_pembayaran',
        'hari_kerja',
        'tarif_harian',
        'jumlah_kg',
        'tarif_per_kg',
        'jumlah_jam',
        'tarif_per_jam',
        'total_upah',
        'upah_harian',
    ];

    protected $casts = [
        'tarif_harian' => 'decimal:2',
        'jumlah_kg' => 'decimal:2',
        'tarif_per_kg' => 'decimal:2',
        'jumlah_jam' => 'decimal:2',
        'tarif_per_jam' => 'decimal:2',
        'total_upah' => 'decimal:2',
        'upah_harian' => 'decimal:2',
    ];

    public function pekerja()
    {
        return $this->belongsTo(Pekerja::class, 'pekerja_id');
    }

    public function periodePanen()
    {
        return $this->belongsTo(PeriodePanen::class, 'periode_panen_id');
    }
}
