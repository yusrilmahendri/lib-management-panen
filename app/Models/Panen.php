<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Panen extends Model
{
    use HasFactory;

    protected $table = 'panen';

    protected $fillable = [
        'blok_kebun_id',
        'periode_panen_id',
        'berat',
    ];

    protected $casts = [
        'berat' => 'decimal:2',
    ];

    public function blokKebun()
    {
        return $this->belongsTo(BlokKebun::class, 'blok_kebun_id');
    }

    public function periodePanen()
    {
        return $this->belongsTo(PeriodePanen::class, 'periode_panen_id');
    }
}
