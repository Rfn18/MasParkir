<?php

namespace App\Support;

final class Plat
{
    public static function normalize(string $raw): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper($raw));
    }

    public static function isValid(string $plat): bool
    {
        return (bool) preg_match(config('parkir.plat_regex'), $plat);
    }
}