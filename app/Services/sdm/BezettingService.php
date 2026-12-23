<?php

namespace App\Services\Sdm;

use Illuminate\Support\Collection;

/**
 * Rekap bezetting per jabatan (se-rumah sakit).
 * Sumber datanya sama dengan section "Detail Rasio Kecukupan SDM per Unit"
 * (API SI KAWAN lewat SdmPerJenisService), jadi gak perlu API terpisah lagi.
 */
class BezettingService
{
    public function __construct(private SdmPerJenisService $sdmPerJenis) {}

    // Gabungkan baris (unit, jabatan) jadi 1 baris per jabatan
    public function getData(): Collection
    {
        return $this->sdmPerJenis->getData()
            // Nama jabatan disamakan dulu biar beda huruf besar/kecil gak jadi 2 baris
            ->groupBy(fn($r) => mb_strtolower($r->jabatan))
            ->map(function (Collection $rows) {
                $kebutuhan = $rows->sum('kebutuhan');
                $tersedia  = $rows->sum('jumlah');
                // Minus = kurang, nol = cukup, plus = surplus
                $delta     = $tersedia - $kebutuhan;

                return (object) [
                    'jabatan'    => $rows->first()->jabatan,
                    'kebutuhan'  => $kebutuhan,
                    'tersedia'   => $tersedia,
                    'delta'      => $delta,
                    'kekurangan' => max(0, -$delta),
                    'kategori'   => $rows->first()->kategori,
                    'pct'        => SdmPerJenisService::hitungPct($tersedia, $kebutuhan),
                ];
            })
            ->values();
    }

    // Ringkasan untuk tile dan tab
    public function getSummary(Collection $data): array
    {
        $kurang = $data->filter(fn($r) => $r->delta < 0);
        $cukup  = $data->filter(fn($r) => $r->delta === 0);
        $lebih  = $data->filter(fn($r) => $r->delta > 0);

        return [
            'total'            => $data->count(),
            'totalKurang'      => $kurang->count(),
            'totalOrangKurang' => $kurang->sum('kekurangan'),
            'totalLebih'       => $lebih->count(),
            'totalCukup'       => $cukup->count(),
            'kurang'           => $kurang->sortBy('delta')->values(),
            'cukup'            => $cukup->sortBy('jabatan')->values(),
            'lebih'            => $lebih->sortByDesc('delta')->values(),
        ];
    }

    // Flush cache manual (cache-nya nempel di SdmPerJenisService)
    public function flushCache(): void
    {
        $this->sdmPerJenis->flushCache();
    }
}