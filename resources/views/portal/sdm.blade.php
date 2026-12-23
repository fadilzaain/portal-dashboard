@extends('layouts.app')

@section('title', 'SDM')
@section('page_title', 'SDM')
@section('page_subtitle', 'Monitoring Pegawai')

@push('styles')
@vite(['resources/css/portal/portal-navbar.css'])
@vite(['resources/css/portal/sdm.css'])
@endpush

@section('content')
<div class="sdm-wrap">

    <x-portal.navbar title="Portal SDM">
        <div class="pp-filter-pill">
            <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true" class="pp-filter-icon">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                <line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/>
                <line x1="3" y1="10" x2="21" y2="10"/>
            </svg>
            <span class="pp-nav-date">{{ \Carbon\Carbon::now()->translatedFormat('d M Y') }}</span>
        </div>
    </x-portal.navbar>

    {{-- ═══ KOMPOSISI PEGAWAI ═══ --}}
    <x-portal.sdm-komposisi :total="$totalPegawai" :aktif="$totalAktif"
        :status="[
            'PNS'             => [$totalPns, 'teal'],
            'P3K'             => [$totalP3k, 'violet'],
            'P3K Paruh Waktu' => [$totalP3kParuhWaktu, 'champagne'],
            'CPNS'            => [$totalCpns, 'warning'],
            'Kontrak'         => [$totalKontrak, 'gold'],
            'Tetap'           => [$totalTetap, 'success'],
            'Orientasi'       => [$totalOrientasi, 'text-low'],
        ]"
        :jenis="['Medis' => [$totalMedis, 'rose'], 'Non Medis' => [$totalNonMedis, 'sky']]" />

    {{-- ═══ UNIT & JABATAN PERLU PERHATIAN ═══ --}}
    <div class="mon-section">
        <div class="mon-section-title">Unit &amp; Jabatan Perlu Perhatian</div>
        <div class="pc-grid-2">

            {{-- Unit Perlu Perhatian → chart batang horizontal (Chart.js) --}}
            <x-portal.panel title="Unit Perlu Perhatian" subtitle="Total kekurangan formasi per unit" :i="10">
                <div class="pc-panel-body">
                    @if (empty($prioritasUnit))
                        <div class="rk-empty-state">Tidak ada unit yang perlu perhatian saat ini.</div>
                    @else
                        <div class="uprio-chart-wrap">
                            <canvas id="prioUnitChart"></canvas>
                        </div>
                    @endif
                </div>
            </x-portal.panel>

            {{-- Jabatan Perlu Perhatian --}}
            <x-portal.panel title="Jabatan Perlu Perhatian" subtitle="Ranking jabatan dengan kekurangan formasi terbanyak" :i="11">
                @php
                    // Warna badge kategori disamakan dengan tabel Bezetting
                    $katCls        = ['Dokter' => 'kat-dokter', 'Perawat' => 'kat-perawat', 'Farmasi' => 'kat-farmasi', 'Medis Lainnya' => 'kat-medis'];
                    $maxKekJabatan = collect($prioritasJabatan)->max('kekurangan') ?: 1;
                @endphp
                <div class="pc-panel-body">
                    <div class="jprio-list">
                        @forelse ($prioritasJabatan as $i => $p)
                            @php $trackPct = min((int) round($p['kekurangan'] / $maxKekJabatan * 100), 100); @endphp
                            <button type="button" class="jprio-item" style="--n: {{ $i }}" onclick="sdmScrollToUnit('{{ $p['slug'] }}')">
                                <span class="jprio-rank">{{ $i + 1 }}</span>
                                <div class="jprio-body">
                                    <div class="jprio-top">
                                        <span class="jprio-jabatan">{{ $p['jabatan'] }}</span>
                                        <span class="jprio-kekurangan">-{{ $p['kekurangan'] }}</span>
                                    </div>
                                    <div class="jprio-track">
                                        <div class="jprio-track-fill" data-target-width="{{ $trackPct }}%" style="width:0%"></div>
                                    </div>
                                    <div class="jprio-meta">
                                        <span class="jprio-unit">{{ $p['unit'] }}</span>
                                        <span class="kat-badge {{ $katCls[$p['kategori']] ?? 'kat-lainnya' }}">{{ $p['kategori'] }}</span>
                                    </div>
                                </div>
                            </button>
                        @empty
                            <div class="rk-empty-state">Tidak ada jabatan yang perlu perhatian saat ini.</div>
                        @endforelse
                    </div>
                </div>
            </x-portal.panel>

        </div>
    </div>

    {{-- ═══ BEZETTING SDM ═══ --}}
    <x-portal.sdm-bezetting :summary="$bezSummary" />

    {{-- ═══ BOTTOM ROW: BAR CHART + SHIFT ═══ --}}
    <div class="pc-grid-2">

        <x-portal.panel title="Distribusi Pegawai Berdasarkan Status Kepegawaian" :i="13">
            <div class="pc-panel-body">
                <canvas id="statusBarChart" height="200"></canvas>
            </div>
        </x-portal.panel>

        <x-portal.panel title="Shift Hari Ini" :i="14">
            <div class="pc-panel-body">
                <div class="shift-list">
                    @php $shiftCls = ['PAGI' => 'pagi', 'SIANG' => 'siang', 'MALAM' => 'malam']; @endphp
                    @foreach (['PAGI', 'SIANG', 'MALAM'] as $shift)
                        @php
                            $cls     = $shiftCls[$shift];
                            $summary = $shiftSummary[$shift] ?? ['total' => 0, 'detail' => []];
                        @endphp
                        <div class="shift-item">
                            <div class="shift-side {{ $cls }}">
                                <div class="shift-name">{{ $shift }}</div>
                            </div>
                            <div class="shift-detail">
                                @forelse ($summary['detail'] as $profesi => $jumlah)
                                    <div class="shift-prof-row">
                                        <span class="shift-prof-name">{{ $profesi }}</span>
                                        <span class="shift-prof-val">{{ $jumlah }}</span>
                                    </div>
                                @empty
                                    <div style="font-size:.68rem; color:var(--text-low); grid-column:1/-1; align-self:center;">
                                        Detail profesi belum tersedia
                                    </div>
                                @endforelse
                            </div>
                            <div class="shift-total-bubble">
                                <div class="stb-val {{ $cls }}">{{ number_format($summary['total']) }}</div>
                                <div class="stb-label">Orang</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </x-portal.panel>

    </div>

    {{-- ═══ DETAIL RASIO KECUKUPAN SDM PER UNIT ═══ --}}
    <div class="mon-section">
        <div class="mon-section-title">Detail Rasio Kecukupan SDM per Unit</div>

        @php
            // Badge status per baris jabatan (kolom "Status" tabel detail tiap unit)
            $ketBadge = ['KURANG' => 'rk-badge-red', 'LEBIH' => 'rk-badge-blue', 'CUKUP' => 'rk-badge-green'];

            // Rekap jumlah unit per status, untuk angka di pill filter
            $rkTotalUnit    = count($unitDetail);
            $rkStatusCounts = collect($unitDetail)->countBy('status');
        @endphp

        {{-- Legend: diloop dari $ketBadge supaya satu sumber dengan tabel detail --}}
        <div class="rk-legend">
            <span class="rk-legend-label">Keterangan status jabatan:</span>
            @foreach ($ketBadge as $ket => $cls)
                <span class="rk-badge {{ $cls }}">{{ ucfirst(strtolower($ket)) }}</span>
            @endforeach
        </div>

        {{-- Toolbar: cari unit + filter status + buka/tutup semua --}}
        <div class="rk-toolbar">
            <div class="bez-search-input-wrap rk-unit-search-wrap">
                <x-icon name="search" width="14" height="14" />
                <input type="text" id="rk-unit-search" placeholder="Cari nama unit / ruangan..." oninput="rkUnitRender()">
            </div>
            <div class="bez-tabs" data-role="rk-status-tabs">
                <div class="bez-tab-indicator" data-role="rk-status-indicator"></div>
                <button type="button" class="bez-tab t-semua is-active" data-tone="slate" onclick="rkSetStatusTab('', this)">
                    Semua <span class="cnt">{{ $rkTotalUnit }}</span>
                </button>
                <button type="button" class="bez-tab t-kritis" data-tone="red" onclick="rkSetStatusTab('kritis', this)">
                    Kurang <span class="cnt">{{ $rkStatusCounts->get('kritis', 0) }}</span>
                </button>
                <button type="button" class="bez-tab t-waspada" data-tone="amber" onclick="rkSetStatusTab('waspada', this)">
                    Waspada <span class="cnt">{{ $rkStatusCounts->get('waspada', 0) }}</span>
                </button>
                <button type="button" class="bez-tab t-aman" data-tone="green" onclick="rkSetStatusTab('aman', this)">
                    Aman <span class="cnt">{{ $rkStatusCounts->get('aman', 0) }}</span>
                </button>
            </div>
            <div class="rk-toolbar-actions">
                <button type="button" class="rk-bulk-btn" onclick="rkToggleAll(true)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="7 8 12 13 17 8"></polyline><polyline points="7 15 12 20 17 15"></polyline>
                    </svg>
                    Buka semua
                </button>
                <button type="button" class="rk-bulk-btn" onclick="rkToggleAll(false)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="7 16 12 11 17 16"></polyline><polyline points="7 9 12 4 17 9"></polyline>
                    </svg>
                    Tutup semua
                </button>
            </div>
        </div>

        <div class="rk-grid" id="sdm-unit-grid">
            @forelse ($unitDetail as $i => $u)
                <x-portal.rk-unit-card :u="$u" :i="$i" :ket-badge="$ketBadge" />
            @empty
                <div class="rk-empty-state">Data detail per unit belum tersedia.</div>
            @endforelse
        </div>
    </div>

</div>
@endsection

@push('scripts')
@php
    // Data yang dibutuhin sdm.js, dikumpulin di satu object biar gak nyebar di banyak tempat
    $sdmJsData = [
        'prioritasUnit' => $prioritasUnit,
        'statusLabels'  => $statusLabels,
        'statusValues'  => $statusValues,
        // Ketiga daftar bentuknya sama, cukup 1 kali mapping
        'bezetting'     => collect($bezSummary)->only(['kurang', 'cukup', 'lebih']),
    ];
@endphp
<script>
    window.SDM_DATA = @json($sdmJsData);
</script>
@vite(['resources/js/portal/sdm.js'])
@endpush