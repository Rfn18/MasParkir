<?php

namespace App\Services;

use App\Support\Plat;
use App\Support\PlateReading;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Client HTTP ke service Python (FastAPI).
 *
 * Aturan: method ini TIDAK PERNAH melempar exception ke pemanggil.
 * Service mati, lambat, atau membalas aneh = PlateReading::tidakTersedia(),
 * dan UI otomatis pindah ke input manual.
 */
class PlateRecognitionClient
{
    private const PERINGATAN_DIKENAL = [
        'gambar_buram',
        'terlalu_gelap',
        'plat_tidak_ditemukan',
        'banyak_plat',
    ];

    private const PANJANG_PLAT_MAKS = 15; // sama dengan kolom plat_nomor / plat_terbaca

    public function recognize(string $path): PlateReading
    {
        $isi = Storage::disk('local')->get($path);

        if ($isi === null) {
            Log::error('File scan tidak ditemukan saat dikirim ke OCR', ['path' => $path]);

            return new PlateReading(null, null, ['file_tidak_terbaca'], serviceTersedia: true);
        }

        $cfg = config('parkir.plate_service');

        try {
            $response = Http::baseUrl(rtrim((string) $cfg['url'], '/'))
                ->acceptJson()
                ->withHeaders(array_filter(['X-API-Key' => $cfg['key'] ?? null]))
                ->connectTimeout(2)
                ->timeout((int) $cfg['timeout'])
                ->attach('image', $isi, basename($path))
                ->post('/recognize');
        } catch (ConnectionException $e) {
            Log::warning('Plate service tidak terjangkau atau timeout', ['error' => $e->getMessage()]);

            return PlateReading::tidakTersedia();
        }

        if ($response->failed()) {
            Log::warning('Plate service membalas error', ['status' => $response->status()]);

            return PlateReading::tidakTersedia();
        }

        $data = $response->json();

        if (! is_array($data)) {
            Log::warning('Plate service membalas non-JSON');

            return PlateReading::tidakTersedia();
        }

        return $this->susun($data);
    }

    /** Jangan percaya Python mentah-mentah: normalisasi dan batasi semuanya di sini. */
    private function susun(array $data): PlateReading
    {
        $plat = is_string($data['plat'] ?? null) ? Plat::normalize($data['plat']) : '';
        $plat = ($plat !== '' && strlen($plat) <= self::PANJANG_PLAT_MAKS) ? $plat : null;

        $confidence = is_numeric($data['confidence'] ?? null)
            ? max(0.0, min(1.0, (float) $data['confidence']))
            : null;

        // Plat tanpa confidence tidak boleh dianggap yakin.
        if ($plat !== null && $confidence === null) {
            $confidence = 0.0;
        }

        $peringatan = array_values(array_filter(
            (array) ($data['peringatan'] ?? []),
            fn ($p) => is_string($p) && in_array($p, self::PERINGATAN_DIKENAL, true),
        ));

        if ($plat === null && ! in_array('plat_tidak_ditemukan', $peringatan, true)) {
            $peringatan[] = 'plat_tidak_ditemukan';
        }

        $raw = is_string($data['raw_text'] ?? null) ? mb_substr($data['raw_text'], 0, 50) : null;

        return new PlateReading($plat, $confidence, $peringatan, serviceTersedia: true, rawText: $raw);
    }
}
