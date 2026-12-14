<?php

namespace App\Http\Controllers\Petugas;

use App\Exceptions\ParkirException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Petugas\TransaksiMasukRequest;
use App\JenisKendaraan;
use App\Models\AreaParkir;
use App\Services\ParkirService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TransaksiMasukController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('petugas/masuk', [
            'areas' => AreaParkir::query()->where('is_aktif', true)->get(['id', 'nama_area', 'kapasitas']),
            'jenisKendaraan' => collect(JenisKendaraan::cases())
                ->map(fn ($j) => ['value' => $j->value, 'label' => $j->label()]),
        ]);
    }

    public function store(TransaksiMasukRequest $request, ParkirService $parkir): RedirectResponse
    {
        try {
            $transaksi = $parkir->catatMasuk($request->user(), $request->validated());
        } catch (ParkirException $e) {
            return back()->withErrors(['plat_nomor' => $e->getMessage()])->withInput();
        }

        return redirect()->route('petugas.masuk.create')
            ->with('success', "{$transaksi->kendaraan->plat_nomor} tercatat masuk.");
    }
}
