<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\Sdm\BezettingService;
use App\Services\Sdm\SdmPerJenisService;
use App\Services\Sdm\SikawanService;

class SdmController extends Controller
{
    public function __construct(
        private SikawanService     $sikawan,
        private BezettingService   $bezetting,
        private SdmPerJenisService $sdmPerJenis,
    ) {}

    public function index()
    {
        // ── Sikawan ──────────────────────────────────────────
        $raw     = $this->sikawan->getSdmData();
        $sdm     = $this->sikawan->parse($raw);

        // ── Bezetting ────────────────────────────────────────
        $bezData    = $this->bezetting->getData();
        $bezSummary = $this->bezetting->getSummary($bezData);

        // ── SDM Per Jenis (per unit x per jabatan) ────────────
        $unitDetail       = $this->sdmPerJenis->getRingkasanPerUnit();
        $prioritasUnit    = $this->sdmPerJenis->getPrioritasUnit();
        $prioritasJabatan = $this->sdmPerJenis->getPrioritasJabatan();

        // ── View ─────────────────────────────────────────────
        return view('portal.sdm', [
            // Stat cards
            'totalPegawai'       => $sdm['totalPegawai'],
            'totalAktif'         => $sdm['totalAktif'],
            'totalPns'           => $sdm['totalPns'],
            'totalP3k'           => $sdm['totalP3k'],
            'totalP3kParuhWaktu' => $sdm['totalP3kParuhWaktu'],
            'totalCpns'          => $sdm['totalCpns'],
            'totalKontrak'       => $sdm['totalKontrak'],
            'totalTetap'         => $sdm['totalTetap'],
            'totalOrientasi'     => $sdm['totalOrientasi'],
            'totalMedis'         => $sdm['totalMedis'],
            'totalNonMedis'      => $sdm['totalNonMedis'],

            // Chart
            'statusLabels' => $sdm['statusLabels'],
            'statusValues' => $sdm['statusValues'],

            // Shift
            'shiftSummary' => $sdm['shiftSummary'],
            'shiftTimes'   => $sdm['shiftTimes'],

            // Bezetting
            'bezSummary'   => $bezSummary,

            // Detail per unit (bawah) + 2 card ringkasan prioritas (atas Bezetting)
            'unitDetail'       => $unitDetail,
            'prioritasUnit'    => $prioritasUnit,
            'prioritasJabatan' => $prioritasJabatan,
        ]);
    }
}