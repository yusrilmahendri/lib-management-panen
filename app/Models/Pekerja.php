<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pekerja extends Model
{
    use HasFactory;

    protected $table = 'pekerja';

    protected $fillable = ['nama'];

    public function detailUpahs()
    {
        return $this->hasMany(DetailUpah::class, 'pekerja_id');
    }
}
