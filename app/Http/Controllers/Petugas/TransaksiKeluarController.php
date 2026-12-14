<?php

namespace App\Http\Controllers\Petugas;

use App\Exceptions\ParkirException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Petugas\TransaksiKeluarRequest;
use App\Models\Transaksi;
use App\Services\ParkirService;
use App\Services\TarifService;
use App\StatusTransaksi;
use App\Support\Plat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TransaksiKeluarController extends Controller
{
    public function index(Request $request): Response
    {
        $q = Plat::normalize((string) $request->query('q'));

        return Inertia::render('petugas/keluar', [
            'filters' => ['q' => $q],
            'transaksi' => Transaksi::query()
                ->with(['kendaraan:id,plat_nomor,jenis_kendaraan', 'areaParkir:id,nama_area'])
                ->where('status', StatusTransaksi::Masuk)
                ->when($q !== '', fn ($query) => $query->whereHas(
                    'kendaraan', fn ($k) => $k->where('plat_nomor', 'like', "%{$q}%")
                ))
                ->latest('waktu_masuk')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function show(Transaksi $transaksi, TarifService $tarif): Response
    {
        abort_unless($transaksi->status === StatusTransaksi::Masuk, 404);

        return Inertia::render('petugas/keluar-detail', [
            'transaksi' => $transaksi->load('kendaraan', 'areaParkir'),
            'ringkasan' => $tarif->hitung($transaksi, now()), // preview saja, tidak disimpan
        ]);
    }

    public function update(
        TransaksiKeluarRequest $request,
        Transaksi $transaksi,
        ParkirService $parkir,
    ): RedirectResponse {
        try {
            $selesai = $parkir->catatKeluar($transaksi, $request->user(), $request->validated());
        } catch (ParkirException $e) {
            return back()->withErrors(['transaksi' => $e->getMessage()]);
        }

        return redirect()->route('petugas.keluar.index')
            ->with('success', 'Kendaraan keluar. Total Rp '.number_format($selesai->biaya_total, 0, ',', '.'));
    }
}