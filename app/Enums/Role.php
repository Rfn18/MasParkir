<?php

namespace App;

enum Role: string
{
    case Admin = 'admin';
    case Petugas = 'petugas';
    case Owner = 'owner';

    public function label(): string {
        return ucfirst($this->value); 
    }
    public static function values(): array { 
        return array_column(self::cases(), 'value'); 
    }
}