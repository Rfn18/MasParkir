<?php

namespace App\Http\Controllers\Petugas;

use App\ConfidenceLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Petugas\ScanPlatRequest;
use App\Services\ParkirService;            
use App\Services\PlateRecognitionClient;  
use App\StatusTransaksi;
use App\Support\Plat;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;   

class ScanPlatController extends Controller
{
    public function store(
        ScanPlatRequest $request,
        PlateRecognitionClient $client,
        ParkirService $parkir,
    ): JsonResponse {
        $tipe = StatusTransaksi::from($request->validated('tipe'));
        $path = $request->file('image')->store('scan/tmp'); // disk local = private

        $reading = $client->recognize($path); // tidak melempar exception kalau service mati

        $scanId = (string) Str::uuid();
        Cache::put("scan:{$scanId}", [
            'user_id' => $request->user()->id,
            'tipe' => $tipe->value,
            'path' => $path,
            'plat_terbaca' => $reading->plat,
            'confidence' => $reading->confidence,
        ], now()->addMinutes(config('parkir.scan_ttl_menit')));

        return response()->json([
            'scan_id' => $scanId,
            'plat' => $reading->plat,
            'confidence' => $reading->confidence,
            'level' => ConfidenceLevel::fromScore($reading->confidence)->value,
            'format_valid' => $reading->plat !== null && Plat::isValid($reading->plat),
            'peringatan' => $reading->peringatan,
            'service_tersedia' => $reading->serviceTersedia,
            'kandidat' => $tipe === StatusTransaksi::Keluar && $reading->plat
                ? $parkir->cariTransaksiAktif($reading->plat)
                : [],
        ]);
    }
}
