<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScanPlat extends Model
{
    protected $table = "scan_plats";

    protected $fillable = [
        'transaksi_id',
        'status',
        'foto_path',
        'plat_terbaca',
        'confidence',
        'dikoreksi_manual',
    ];

    protected $casts = [
        'confidence' => 'decimal:2',
        'dikoreksi_manual' => 'boolean',
    ];

    public function transaksi()
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }
}
