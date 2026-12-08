<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bendungan extends Model
{
    protected $fillable = [
        'nama',
        'alamat',
        'latitude',
        'longitude',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'unit_b');
    }

    public function monevs(): HasMany
    {
        return $this->hasMany(Monev::class, 'bendungan_id');
    }
}