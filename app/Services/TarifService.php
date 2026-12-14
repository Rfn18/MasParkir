<?php

namespace App\Services;

use App\Models\Transaksi;
use Carbon\CarbonInterface;

/**
 * Satu-satunya tempat biaya dihitung. Hasil dari sini hanya disimpan oleh
 * ParkirService saat transaksi ditutup; di halaman detail dipakai sebagai preview.
 *
 * Aturan:
 * - Durasi dibulatkan ke atas per jam, minimum 1 jam.
 * - Durasi <= parkir.tarif.menit_gratis berarti gratis (0 = tidak ada masa gratis).
 * - Tarif per jam memakai snapshot di transaksi (biaya_per_jam), bukan tarif terbaru.
 * - Kalau tarif punya batas harian, tiap blok 24 jam dibatasi sebesar itu.
 */
class TarifService
{
    /**
     * @return array{durasi_menit:int, durasi_jam:int, biaya_per_jam:float, biaya_total:float, gratis:bool, waktu_keluar:string}
     */
    public function hitung(Transaksi $transaksi, CarbonInterface $waktuKeluar): array
    {
        $detik = max(0, $waktuKeluar->getTimestamp() - $transaksi->waktu_masuk->getTimestamp());
        $menit = (int) ceil($detik / 60);
        $perJam = (float) $transaksi->biaya_per_jam;
        $menitGratis = (int) config('parkir.tarif.menit_gratis', 0);
        $gratis = $menitGratis > 0 && $menit <= $menitGratis;

        if ($gratis) {
            $jam = 0;
            $total = 0.0;
        } else {
            $jam = max(1, (int) ceil($menit / 60));
            $total = $this->totalDenganBatasHarian($jam, $perJam, $this->batasHarian($transaksi));
        }

        return [
            'durasi_menit' => $menit,
            'durasi_jam' => $jam,
            'biaya_per_jam' => $perJam,
            'biaya_total' => round($total, 2),
            'gratis' => $gratis,
            'waktu_keluar' => $waktuKeluar->toIso8601String(),
        ];
    }

    private function batasHarian(Transaksi $transaksi): ?float
    {
        $maks = $transaksi->tarif?->tarif_maks_harian;

        return ($maks !== null && (float) $maks > 0) ? (float) $maks : null;
    }

    private function totalDenganBatasHarian(int $jam, float $perJam, ?float $maksHarian): float
    {
        if ($maksHarian === null) {
            return $jam * $perJam;
        }

        $hariPenuh = intdiv($jam, 24);
        $sisaJam = $jam % 24;

        return ($hariPenuh * $maksHarian) + min($sisaJam * $perJam, $maksHarian);
    }
}
