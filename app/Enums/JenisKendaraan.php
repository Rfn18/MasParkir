<?php

namespace App;

enum JenisKendaraan: string
{
    case Motor = 'motor';
    case Mobil = 'mobil';
    case Lainnya = 'lainnya';

    public function label(): string { 
        return ucfirst($this->value); 
    }
    public static function values(): array { 
        return array_column(self::cases(), 'value'); 
    }
}