<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\Transaksi;
use App\Models\User;

class ActivityLogger
{
    public function catat(User $user, string $aktivitas, ?Transaksi $transaksi = null): LogAktivitas
    {
        return LogAktivitas::forceCreate([
            'user_id' => $user->id,
            'transaksi_id' => $transaksi?->id,
            'aktivitas' => mb_strimwidth($aktivitas, 0, 255, '...'), // kolom string 255
        ]);
    }
}
