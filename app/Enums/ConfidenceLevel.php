<?php

namespace App;

enum ConfidenceLevel: string
{
    case Tinggi = 'tinggi';
    case Sedang = 'sedang';
    case Rendah = 'rendah';
    case Gagal = 'gagal';

    public static function fromScore(?float $score): self
    {
        if ($score === null) {
            return self::Gagal;
        }

        return match (true) {
            $score >= config('parkir.confidence.tinggi') => self::Tinggi,
            $score >= config('parkir.confidence.sedang') => self::Sedang,
            default => self::Rendah,
        };
    }
}