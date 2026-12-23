@extends('layouts.app')

@section('title', 'Klaim BPJS')

@push('styles')
    @vite(['resources/css/portal/portal-navbar.css', 'resources/css/portal/klaimbpjs.css'])
@endpush

@section('content')
<div class="bpjs-wrap">

    <x-portal.navbar title="Portal Klaim BPJS">
        <div class="bpjs-filter">
            <div class="bpjs-periode">
                @foreach (['weekly' => ['Mingguan', '7 hari terakhir'], 'monthly' => ['Bulanan', 'Bulan ini'], 'yearly' => ['Tahunan', 'Tahun ini']] as $key => [$teks, $label])
                    <button type="button" class="period-btn {{ $loop->first ? 'active' : '' }}" data-label="{{ $label }}" onclick="setPeriod(this,'{{ $key }}')">{{ $teks }}</button>
                @endforeach
            </div>
            <input type="date" id="date-from" aria-label="Dari tanggal">
            <input type="date" id="date-to" aria-label="Sampai tanggal">
            <button type="button" class="bpjs-terapkan" onclick="applyCustomRange()">Terapkan</button>
        </div>
    </x-portal.navbar>

    {{-- Ringkasan nominal (angka diisi klaimbpjs.js) --}}
    <x-portal.panel title="Ringkasan Nominal" :i="0">
        {{-- 2 kelompok, kolom sejajar: status | jumlah kasus | nominal | perubahan --}}
        <div class="bpjs-ringkas">
            @foreach ([
                'Per layanan' => ['rinap' => ['Rawat Inap', 'teal'], 'rjalan' => ['Rawat Jalan', 'violet']],
                'Per status'  => ['terbayar' => ['Terbayar', 'success'], 'pending' => ['Pending', 'warning'], 'tidaklayak' => ['Tidak Layak', 'danger']],
            ] as $grup => $item)
                <div>
                    <h3>{{ $grup }}</h3>
                    @foreach ($item as $key => [$label, $warna])
                        <div class="bpjs-baris" style="--k: var(--{{ $warna }})">
                            <span class="bpjs-label">{{ $label }}</span>
                            <span class="bpjs-kasus" id="sum-{{ $key }}-kasus">– kasus</span>
                            <strong id="sum-{{ $key }}-rp">Rp –</strong>
                            <span class="bpjs-delta" id="sum-{{ $key }}-delta"></span>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    </x-portal.panel>

    {{-- Grafik rawat inap & rawat jalan --}}
    <div class="pc-grid-2">
        @foreach (['rinap' => 'Rawat Inap', 'rjalan' => 'Rawat Jalan'] as $key => $judul)
            <x-portal.panel :title="$judul" subtitle="Jumlah kasus dan nominal terbayar" :i="$loop->iteration">
                <x-slot:actions><span class="pc-panel-meta" id="label-{{ $key }}">Memuat periode…</span></x-slot:actions>
                <div class="chart-loading" id="loading-{{ $key }}">Memuat data…</div>
                <div class="chart-loading chart-error" id="error-{{ $key }}">Gagal memuat data {{ $judul }}. Coba muat ulang halaman.</div>
                <div class="pc-panel-body">
                    <div class="bpjs-legend">
                        <span style="--k: {{ $key === 'rinap' ? '#14b8a6' : '#6366f1' }}">Pengajuan</span>
                        <span style="--k: {{ $key === 'rinap' ? '#22c55e' : '#3b82f6' }}">Terbayar</span>
                        <span style="--k: #f59e0b">Nominal (Rp)</span>
                    </div>
                    <div class="bpjs-canvas"><canvas id="chart-{{ $key }}"></canvas></div>
                </div>
            </x-portal.panel>
        @endforeach
    </div>

    {{-- Komposisi status --}}
    <x-portal.panel title="Komposisi Status Klaim" subtitle="Seluruh klaim pada periode ini" :i="3">
        <x-slot:actions><span class="pc-panel-meta" id="label-komposisi">Memuat periode…</span></x-slot:actions>
        <div class="bpjs-komposisi">
            <div class="bpjs-donut">
                <canvas id="donutChart" width="180" height="180"></canvas>
                <div class="bpjs-donut-tengah"><strong id="donut-total">–</strong><small>Total klaim</small></div>
            </div>
            <ul class="bpjs-status">
                @foreach (['terbayar' => ['Terbayar', '#22c55e'], 'pending' => ['Pending', '#f59e0b'], 'tidaklayak' => ['Tidak Layak', '#ef4444'], 'diproses' => ['Diproses', '#6366f1']] as $key => [$label, $hex])
                    <li style="--k: {{ $hex }}">
                        <span>{{ $label }}</span>
                        <strong id="leg-{{ $key }}">–</strong>
                        <small id="pct-{{ $key }}"></small>
                    </li>
                @endforeach
            </ul>
        </div>
    </x-portal.panel>

</div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    @vite('resources/js/portal/klaimbpjs.js')
@endpush