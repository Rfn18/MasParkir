<?php

namespace App\Exceptions\Parkir;

final class ScanTidakValidException extends ParkirException
{
    public static function kedaluwarsa(): self
    {
        return new self('Scan sudah kedaluwarsa atau sudah dipakai. Silakan ambil ulang.');
    }

    // Sengaja satu pesan untuk "milik orang lain" dan "tipe salah", supaya tidak membocorkan info.
    public static function tidakCocok(): self
    {
        return new self('Scan tidak valid untuk proses ini. Silakan ambil ulang.');
    }

    public static function sedangDiproses(): self
    {
        return new self('Scan ini sedang diproses. Tunggu sebentar.');
    }
}
