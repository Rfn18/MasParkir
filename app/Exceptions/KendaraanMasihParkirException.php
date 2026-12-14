<?php

namespace App\Exceptions\Parkir;

final class KendaraanMasihParkirException extends ParkirException
{
    public function __construct(string $plat)
    {
        parent::__construct("Kendaraan {$plat} masih tercatat parkir. Selesaikan transaksi keluarnya terlebih dahulu.");
    }
}
