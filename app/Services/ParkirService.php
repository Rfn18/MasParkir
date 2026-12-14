<?php

namespace App\Services;

use App\Enums\JenisKendaraan;
use App\Enums\StatusTransaksi;
use App\Exceptions\Parkir\AreaPenuhException;
use App\Exceptions\Parkir\KendaraanMasihParkirException;
use App\Exceptions\Parkir\ParkirException;
use App\Exceptions\Parkir\ScanTidakValidException;
use App\Models\AreaParkir;
use App\Models\Kendaraan;
use App\Models\ScanPlat;
use App\Models\Tarif;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Plat;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Alur inti: kendaraan masuk dan keluar.
 *
 * Urutan kunci baris selalu sama (area -> kendaraan -> transaksi) supaya tidak deadlock.
 * Pelindung terakhir kendaraan ganda adalah unique index kendaraan_aktif_id di tabel transaksis.
 */
class ParkirService
{
    public function __construct(
        private readonly TarifService $tarif,
        private readonly ActivityLogger $logger,
    ) {}

    /**
     * @param  array{scan_id?:?string, alasan_manual?:?string, plat_nomor:string, format_tidak_standar?:mixed,
     *               jenis_kendaraan:string, area_parkir_id:int|string, warna?:?string, pemilik?:?string}  $data
     */
    public function catatMasuk(User $petugas, array $data): Transaksi
    {
        $plat = Plat::normalize((string) $data['plat_nomor']);
        $jenis = JenisKendaraan::from($data['jenis_kendaraan']);
        $scanId = $data['scan_id'] ?? null;

        return $this->denganScan($scanId, function () use ($petugas, $data, $plat, $jenis, $scanId) {
            $scan = $scanId ? $this->ambilScan($scanId, $petugas, StatusTransaksi::Masuk) : null;

            return DB::transaction(function () use ($petugas, $data, $plat, $jenis, $scan) {
                $area = AreaParkir::query()
                    ->whereKey($data['area_parkir_id'])
                    ->where('is_aktif', true)
                    ->lockForUpdate()
                    ->first();

                if (! $area) {
                    throw new ParkirException('Area parkir tidak ditemukan atau tidak aktif.');
                }

                $terisi = Transaksi::query()
                    ->where('area_parkir_id', $area->id)
                    ->where('status', StatusTransaksi::Masuk->value)
                    ->count();

                if ($terisi >= $area->kapasitas) {
                    throw new AreaPenuhException($area->nama_area);
                }

                $kendaraan = $this->temukanAtauBuatKendaraan($plat, $jenis, $data);
                $catatan = [];

                if ($kendaraan->jenis_kendaraan !== $jenis) {
                    $catatan[] = "jenis diubah dari {$kendaraan->jenis_kendaraan->value}";
                    $kendaraan->update(['jenis_kendaraan' => $jenis]);
                }

                $sudahAktif = Transaksi::query()
                    ->where('kendaraan_id', $kendaraan->id)
                    ->where('status', StatusTransaksi::Masuk->value)
                    ->exists();

                if ($sudahAktif) {
                    throw new KendaraanMasihParkirException($plat);
                }

                $tarif = Tarif::query()
                    ->where('jenis_kendaraan', $jenis->value)
                    ->where('is_aktif', true)
                    ->first();

                if (! $tarif) {
                    throw new ParkirException("Tarif untuk {$jenis->label()} belum diatur. Hubungi admin.");
                }

                try {
                    $transaksi = Transaksi::forceCreate([
                        'kendaraan_id' => $kendaraan->id,
                        'area_parkir_id' => $area->id,
                        'tarif_id' => $tarif->id,
                        'user_masuk_id' => $petugas->id,
                        'waktu_masuk' => now(),
                        'biaya_per_jam' => $tarif->tarif_per_jam, // snapshot
                        'status' => StatusTransaksi::Masuk->value,
                    ]);
                } catch (UniqueConstraintViolationException) {
                    throw new KendaraanMasihParkirException($plat);
                }

                $terbaca = $scan ? Plat::normalize((string) ($scan['plat_terbaca'] ?? '')) : '';
                $dikoreksi = $scan !== null && $terbaca !== $plat;

                if ($scan) {
                    ScanPlat::forceCreate([
                        'transaksi_id' => $transaksi->id,
                        'status' => StatusTransaksi::Masuk->value,
                        'foto_path' => $this->simpanFoto($scan['path']),
                        'plat_terbaca' => $scan['plat_terbaca'] ?? null,
                        'confidence' => $scan['confidence'] ?? null,
                        'dikoreksi_manual' => $dikoreksi,
                    ]);
                }

                $pesan = "Masuk {$plat} ({$jenis->value}) di {$area->nama_area} via ".($scan ? 'scan' : 'manual');

                if ($dikoreksi) {
                    $pesan .= $terbaca !== '' ? ", plat dikoreksi dari {$terbaca}" : ', plat diketik manual';
                }
                if (! $scan) {
                    $pesan .= ', alasan: '.($data['alasan_manual'] ?? '-');
                }
                if (! empty($data['format_tidak_standar']) && ! Plat::isValid($plat)) {
                    $pesan .= ', format tidak standar';
                }
                if ($catatan) {
                    $pesan .= ', '.implode(', ', $catatan);
                }

                $this->logger->catat($petugas, $pesan, $transaksi);

                return $transaksi->setRelation('kendaraan', $kendaraan);
            });
        });
    }

    /**
     * @param  array{scan_id?:?string, alasan?:?string}  $data
     */
    public function catatKeluar(Transaksi $transaksi, User $petugas, array $data): Transaksi
    {
        $scanId = $data['scan_id'] ?? null;
        $alasan = trim((string) ($data['alasan'] ?? '')) ?: null;

        return $this->denganScan($scanId, function () use ($transaksi, $petugas, $scanId, $alasan) {
            $scan = $scanId ? $this->ambilScan($scanId, $petugas, StatusTransaksi::Keluar) : null;

            return DB::transaction(function () use ($transaksi, $petugas, $scan, $alasan) {
                $t = Transaksi::query()
                    ->with(['kendaraan', 'tarif'])
                    ->whereKey($transaksi->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($t->status !== StatusTransaksi::Masuk) {
                    throw new ParkirException('Transaksi ini sudah selesai.');
                }

                $platMasuk = $t->kendaraan->plat_nomor;
                $terbaca = $scan ? Plat::normalize((string) ($scan['plat_terbaca'] ?? '')) : null;
                $cocok = $scan !== null && $terbaca === $platMasuk;

                if (! $cocok && $alasan === null) {
                    throw new ParkirException($scan === null
                        ? 'Keluar tanpa scan plat wajib disertai alasan.'
                        : 'Plat hasil scan ('.($terbaca ?: 'tidak terbaca')."), berbeda dengan plat masuk ({$platMasuk}). Isi alasan untuk melanjutkan.");
                }

                $waktuKeluar = now();
                $hasil = $this->tarif->hitung($t, $waktuKeluar);

                $t->forceFill([
                    'waktu_keluar' => $waktuKeluar,
                    'durasi' => $hasil['durasi_jam'],
                    'biaya_total' => $hasil['biaya_total'],
                    'user_keluar_id' => $petugas->id,
                    'status' => StatusTransaksi::Keluar->value,
                ])->save();

                if ($scan) {
                    ScanPlat::forceCreate([
                        'transaksi_id' => $t->id,
                        'status' => StatusTransaksi::Keluar->value,
                        'foto_path' => $this->simpanFoto($scan['path']),
                        'plat_terbaca' => $scan['plat_terbaca'] ?? null,
                        'confidence' => $scan['confidence'] ?? null,
                        'dikoreksi_manual' => ! $cocok,
                    ]);
                }

                $pesan = "Keluar {$platMasuk}, {$hasil['durasi_jam']} jam, total Rp ".number_format($hasil['biaya_total'], 0, ',', '.');
                $pesan .= $scan ? ' via scan' : ' tanpa scan';
                if (! $cocok) {
                    $pesan .= ", alasan: {$alasan}";
                }

                $this->logger->catat($petugas, $pesan, $t);

                return $t;
            });
        });
    }

    /**
     * Kandidat transaksi aktif untuk plat hasil scan: yang persis dulu,
     * lalu yang selisih satu karakter (salah baca khas OCR, misal 8 vs B).
     *
     * @return list<array{id:int, plat_nomor:string, waktu_masuk:string, persis:bool}>
     */
    public function cariTransaksiAktif(string $plat): array
    {
        $plat = Plat::normalize($plat);

        if ($plat === '') {
            return [];
        }

        return Transaksi::query()
            ->with('kendaraan:id,plat_nomor')
            ->where('status', StatusTransaksi::Masuk->value)
            ->get(['id', 'kendaraan_id', 'waktu_masuk'])
            ->map(fn (Transaksi $t) => [
                'id' => $t->id,
                'plat_nomor' => $t->kendaraan->plat_nomor,
                'waktu_masuk' => $t->waktu_masuk->toIso8601String(),
                'persis' => $t->kendaraan->plat_nomor === $plat,
                'jarak' => levenshtein($t->kendaraan->plat_nomor, $plat),
            ])
            ->filter(fn (array $k) => $k['jarak'] <= 1)
            ->sortBy([['jarak', 'asc'], ['waktu_masuk', 'desc']])
            ->take(5)
            ->map(fn (array $k) => array_diff_key($k, ['jarak' => true]))
            ->values()
            ->all();
    }

    /**
     * Satu scan hanya boleh diproses satu request pada satu waktu, dan hanya
     * dihapus kalau proses berhasil. Kalau gagal (misal area penuh), scan tetap
     * hidup sampai TTL dan petugas bisa mencoba lagi tanpa foto ulang.
     */
    private function denganScan(?string $scanId, Closure $proses): mixed
    {
        if ($scanId === null) {
            return $proses();
        }

        $lock = Cache::lock("scan-lock:{$scanId}", 15);

        if (! $lock->get()) {
            throw ScanTidakValidException::sedangDiproses();
        }

        try {
            $hasil = $proses();
            Cache::forget("scan:{$scanId}");

            return $hasil;
        } finally {
            $lock->release();
        }
    }

    /** @return array{user_id:int, tipe:string, path:string, plat_terbaca:?string, confidence:?float} */
    private function ambilScan(string $scanId, User $petugas, StatusTransaksi $tipe): array
    {
        $scan = Cache::get("scan:{$scanId}");

        // Kalau scan_id dikirim tapi tidak ada, tolak. Jangan diam-diam jatuh ke mode manual.
        if (! is_array($scan)) {
            throw ScanTidakValidException::kedaluwarsa();
        }

        if (($scan['user_id'] ?? null) !== $petugas->id || ($scan['tipe'] ?? null) !== $tipe->value) {
            throw ScanTidakValidException::tidakCocok();
        }

        if (! Storage::disk('local')->exists((string) ($scan['path'] ?? ''))) {
            throw ScanTidakValidException::kedaluwarsa();
        }

        return $scan;
    }

    private function temukanAtauBuatKendaraan(string $plat, JenisKendaraan $jenis, array $data): Kendaraan
    {
        $cari = fn () => Kendaraan::query()->where('plat_nomor', $plat)->lockForUpdate()->first();

        $kendaraan = $cari();

        if (! $kendaraan) {
            try {
                return Kendaraan::forceCreate([
                    'plat_nomor' => $plat,
                    'jenis_kendaraan' => $jenis->value,
                    'warna' => $data['warna'] ?? null,
                    'pemilik' => $data['pemilik'] ?? null,
                ]);
            } catch (UniqueConstraintViolationException) {
                // Petugas lain baru saja membuat plat yang sama, pakai yang itu.
                return $cari() ?? throw new ParkirException('Gagal menyimpan data kendaraan. Coba lagi.');
            }
        }

        // Lengkapi data opsional yang masih kosong, jangan menimpa yang sudah ada.
        $isi = array_filter([
            'warna' => $kendaraan->warna === null ? ($data['warna'] ?? null) : null,
            'pemilik' => $kendaraan->pemilik === null ? ($data['pemilik'] ?? null) : null,
        ]);

        if ($isi) {
            $kendaraan->update($isi);
        }

        return $kendaraan;
    }

    private function simpanFoto(string $pathTmp): string
    {
        $disk = Storage::disk('local');
        $ext = strtolower(pathinfo($pathTmp, PATHINFO_EXTENSION)) ?: 'jpg';
        $tujuan = 'scan/'.now()->format('Y/m').'/'.Str::uuid().'.'.$ext;

        if (! $disk->move($pathTmp, $tujuan)) {
            throw new ParkirException('Gagal menyimpan foto scan. Coba lagi.');
        }

        return $tujuan;
    }
}
