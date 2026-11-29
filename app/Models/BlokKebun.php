<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BlokKebun extends Model
{
    use HasFactory;

    protected $table = 'blok_kebun';

    protected $fillable = ['nama', 'lokasi'];

    public function panens()
    {
        return $this->hasMany(Panen::class, 'blok_kebun_id');
    }
}
