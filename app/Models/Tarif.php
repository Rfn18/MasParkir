<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tarif extends Model
{
    protected $table = 'tarifs';

    protected $fillable = [
        'jenis_kendaraan',
        'tarif_per_jam',
        'tarif_maks_harian',
        'is_active',
    ];

    protected $casts = [
        'tarif_per_jam' => 'decimal:2',
        'tarif_maks_harian' => 'decimal:2',
        'is_active' => 'boolean',
    ];
}
