<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Monev extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_laporan' => 'date',
        'detail_irigasi' => 'array',
    ];

    public function bendungan(): BelongsTo
    {
        return $this->belongsTo(Bendungan::class, 'bendungan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}