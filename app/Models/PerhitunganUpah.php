<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerhitunganUpah extends Model
{
    /** @use HasFactory<Factory<static>> */
    use HasFactory;

    protected $table = 'perhitungan_upah';

    protected $fillable = [
        'periode_panen_id',
        'metode_pembayaran',
        'total_kg',
        'total_harian',
        'total_jam',
        'total_operasional',
        'total_biaya',
        'selisih',
    ];

    protected $casts = [
        'total_kg' => 'decimal:2',
        'total_harian' => 'decimal:2',
        'total_jam' => 'decimal:2',
        'total_operasional' => 'decimal:2',
        'total_biaya' => 'decimal:2',
        'selisih' => 'decimal:2',
    ];

    /** @return BelongsTo<PeriodePanen, $this> */
    public function periodePanen(): BelongsTo
    {
        return $this->belongsTo(PeriodePanen::class, 'periode_panen_id');
    }
}
