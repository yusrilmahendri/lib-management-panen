<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BiayaOperasional extends Model
{
    /** @use HasFactory<\Illuminate\Database\Eloquent\Factories\Factory<static>> */
    use HasFactory;

    protected $table = 'biaya_operasional';

    protected $fillable = [
        'periode_panen_id',
        'tanggal','blok_kebun_id','kategori',
        'jumlah',
    ];

    protected $casts = [
        'jumlah' => 'decimal:2',
    ];

    /** @return \Illuminate\Database\Eloquent\Relations\BelongsTo<PeriodePanen,$this> */
    public function periodePanen():\Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PeriodePanen::class, 'periode_panen_id');
    }
}
