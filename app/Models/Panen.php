<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Panen extends Model
{
    /** @use HasFactory<Factory<static>> */
    use HasFactory;

    protected $table = 'panen';

    protected $fillable = ['tanggal', 'nomor', 'harga', 'aktual', 'rekap', 'catatan', 'foto',
        'blok_kebun_id',
        'periode_panen_id',
        'berat',
    ];

    protected $casts = ['rekap' => 'boolean', 'harga' => 'decimal:2', 'aktual' => 'decimal:2',
        'berat' => 'decimal:2',
    ];

    /** @return BelongsTo<BlokKebun, $this> */
    public function blokKebun(): BelongsTo
    {
        return $this->belongsTo(BlokKebun::class, 'blok_kebun_id');
    }

    /** @return BelongsTo<PeriodePanen, $this> */
    public function periodePanen(): BelongsTo
    {
        return $this->belongsTo(PeriodePanen::class, 'periode_panen_id');
    }

    /** @return BelongsToMany<BlokKebun, $this> */
    public function bloks(): BelongsToMany
    {
        return $this->belongsToMany(BlokKebun::class, 'blok_kebun_panen')->withPivot('berat');
    }

    /** @return HasMany<KelompokUpah, $this> */
    public function kelompokUpahs(): HasMany
    {
        return $this->hasMany(KelompokUpah::class);
    }

    /** @param Builder<Panen> $query */
    public function scopeTransaksi(Builder $query): void
    {
        $query->where('rekap', false);
    }

    public function nilaiSistem(): ?float
    {
        return $this->harga === null ? null : round((float) $this->berat * (float) $this->harga, 2);
    }

    public function selisih(): ?float
    {
        return $this->aktual === null || $this->harga === null ? null : round((float) $this->aktual - $this->nilaiSistem(), 2);
    }

    /** @return array<int, array{nama:string,berat:?float,pendapatan:?float}> */
    public function alokasi(): array
    {
        $rows = [];
        $single = $this->bloks->count() === 1;
        foreach ($this->bloks as $blok) {
            $berat = $blok->getRelation('pivot')->berat;
            $rows[$blok->id] = [
                'nama' => $blok->nama,
                'berat' => $berat === null ? null : (float) $berat,
                'pendapatan' => $single && $this->aktual !== null ? (float) $this->aktual : null,
            ];
        }
        if (! $single && $this->selisih() === 0.0 && ! in_array(null, array_column($rows, 'berat'), true)) {
            $amounts = array_map(fn (array $row): float => round($row['berat'] * $this->harga, 2), $rows);
            if (round(array_sum($amounts), 2) === (float) $this->aktual) {
                foreach ($rows as $id => $row) {
                    $rows[$id] = [...$row, 'pendapatan' => $amounts[$id]];
                }
            }
        }

        return $rows;
    }
}
