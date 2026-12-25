<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BlokKebun extends Model
{
    /** @use HasFactory<Factory<static>> */
    use HasFactory;

    protected $table = 'blok_kebun';

    protected $fillable = ['nama', 'lokasi'];

    /** @return BelongsToMany<Panen, $this> */
    public function panens(): BelongsToMany
    {
        return $this->belongsToMany(Panen::class, 'blok_kebun_panen')->withPivot('berat');
    }

    /** @return BelongsToMany<KelompokUpah, $this> */
    public function kelompokUpahs(): BelongsToMany
    {
        return $this->belongsToMany(KelompokUpah::class, 'blok_kebun_kelompok_upah');
    }
}
