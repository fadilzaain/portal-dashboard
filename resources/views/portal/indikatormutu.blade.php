{{-- resources/views/portal/indikatormutu.blade.php --}}
@extends('layouts.app')
@section('title', 'Indikator Mutu')

@push('styles')
    @vite(['resources/css/portal/portal-navbar.css', 'resources/css/portal/indikator-mutu.css'])
@endpush

@section('content')
<div class="im-wrap">

    {{-- Navbar bersama + filter (langsung diterapkan saat diganti) --}}
    <x-portal.navbar title="Portal Indikator Mutu">
        <div class="im-filter">
            <select id="filter-triwulan" aria-label="Triwulan">
                @foreach ([1 => 'Triwulan I', 2 => 'Triwulan II', 3 => 'Triwulan III', 4 => 'Triwulan IV'] as $v => $lbl)
                    <option value="{{ $v }}" @selected($v == ($filters['triwulan'] ?? 1))>{{ $lbl }}</option>
                @endforeach
            </select>
            <select id="filter-tahun" aria-label="Tahun">
                @foreach ($tahunList as $t)
                    <option value="{{ $t }}" @selected($t == $filters['tahun'])>{{ $t }}</option>
                @endforeach
            </select>
        </div>
    </x-portal.navbar>

    {{-- Ringkasan --}}
    <div class="pc-kpi-grid">
        <x-portal.kpi-card id="meta-total"    label="Total Indikator" value="–" icon="clipboard"      color="sky"     :i="0" />
        <x-portal.kpi-card id="meta-tercapai" label="Tercapai"        value="–" icon="check-circle"   color="success" :i="1" />
        <x-portal.kpi-card id="meta-belum"    label="Belum Tercapai"  value="–" icon="alert-triangle" color="danger"  :i="2" />
        <x-portal.kpi-card id="meta-persen"   label="Persentase Tercapai" value="–" icon="trend-up"   color="violet"  :i="3" />
    </div>

    {{-- Grafik angka kematian --}}
    <div class="pc-grid-2 im-grafik">
        @foreach ([['gdr', 'Gross Death Rate (GDR)'], ['ndr', 'Net Death Rate (NDR)']] as $n => [$key, $judul])
            <x-portal.panel :title="$judul" :i="4 + $n">
                <div class="pc-panel-body">
                    <div class="im-canvas"><canvas id="grafik-{{ $key }}"></canvas></div>
                    <p class="im-insight" id="insight-{{ $key }}">Memuat data…</p>
                </div>
            </x-portal.panel>
        @endforeach
    </div>

    {{-- Tabel capaian --}}
    <x-portal.panel title="Capaian Indikator Mutu" :i="6">
        <x-slot:actions>
            <div class="im-filter">
                <input type="search" id="filter-cari" placeholder="Cari indikator..." aria-label="Cari indikator">
                <select id="filter-jenis" aria-label="Jenis mutu">
                    <option value="">Semua jenis</option>
                    <option value="nasional">Nasional</option>
                    <option value="prioritas">Prioritas</option>
                </select>
            </div>
        </x-slot:actions>
        <div class="im-scroll">
            <table class="im-table">
                <thead><tr id="thead-row"></tr></thead>
                <tbody id="tbody-indikator"><tr><td class="im-pesan">Memuat data…</td></tr></tbody>
            </table>
        </div>
    </x-portal.panel>

</div>
@endsection

@push('scripts')
    <script>
        window.IM_CONFIG = {
            routes: {
                data:   "{{ route('portal.indikatormutu.data') }}",
                gdrndr: "{{ route('portal.indikatormutu.gdrndr') }}"
            }
        };
    </script>
    @vite('resources/js/portal/indikator-mutu.js')
@endpush