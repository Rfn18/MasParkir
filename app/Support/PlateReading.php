<?php

namespace App\Support;

/**
 * Hasil baca plat yang sudah dibersihkan oleh Laravel.
 * Dibuat oleh PlateRecognitionClient, dipakai ScanPlatController.
 */
final readonly class PlateReading
{
    /** @param list<string> $peringatan */
    public function __construct(
        public ?string $plat,
        public ?float $confidence,
        public array $peringatan = [],
        public bool $serviceTersedia = true,
        public ?string $rawText = null,
    ) {}

    public static function tidakTersedia(string $peringatan = 'layanan_ocr_tidak_tersedia'): self
    {
        return new self(plat: null, confidence: null, peringatan: [$peringatan], serviceTersedia: false);
    }
}
