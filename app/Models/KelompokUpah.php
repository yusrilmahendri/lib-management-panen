<?php

namespace App\Models;

use Database\Factories\KelompokUpahFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KelompokUpah extends Model
{
    /** @use HasFactory<KelompokUpahFactory> */
    use HasFactory;

    protected $table = 'kelompok_upah';

    protected $fillable = ['periode_panen_id', 'tanggal', 'panen_id', 'metode', 'tarif', 'jam', 'berat', 'tugas'];

    /** @return BelongsTo<PeriodePanen, $this> */
    public function periodePanen(): BelongsTo
    {
        return $this->belongsTo(PeriodePanen::class);
    }

    /** @return BelongsTo<Panen, $this> */
    public function panen(): BelongsTo
    {
        return $this->belongsTo(Panen::class);
    }

    /** @return BelongsToMany<BlokKebun, $this> */
    public function bloks(): BelongsToMany
    {
        return $this->belongsToMany(BlokKebun::class, 'blok_kebun_kelompok_upah');
    }

    /** @return HasMany<DetailUpah, $this> */
    public function details(): HasMany
    {
        return $this->hasMany(DetailUpah::class);
    }
}
