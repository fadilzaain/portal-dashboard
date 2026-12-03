@extends('layouts.app')

@section('title', 'Dash-i')
@section('page_title', 'DASH-i')
@section('page_subtitle', 'Pilih Dashboard')

@push('styles')
@vite('resources/css/portal/dashboard.css')
@endpush

@section('content')
@php
    // Jumlah kartu dashboard di bawah. Ubah angka ini kalau menambah/mengurangi kartu (dipakai hero dan judul seksi).
    $totalDashboard = 6;
@endphp
<div class="fade-up">

    <x-portal.greeting-card
        :bulan="$bulan ?? now()->month"
        :tahun="$tahun ?? now()->year"
        :bulanLabel="$bulanLabel ?? 'Mei'"
        :total="$totalDashboard"
    />

    <div class="section-header">
        <span class="section-title">Dashboards Tersedia</span>
        <span class="section-count">{{ $totalDashboard }} aplikasi</span>
    </div>

    <div class="app-grid">
        <x-portal.card-pelayanan :pelayanan="$pelayanan" :bulanLabel="$bulanLabelPelayanan" :tahun="$tahunPelayanan" />
        <x-portal.card-keuangan  :keuangan="$keuangan"   :bulanLabel="$bulanLabel ?? 'Mei'" :tahun="$tahun ?? now()->year" />
        <x-portal.card-sdm       :sdm="$sdm"             :tahun="$tahun ?? now()->year" />
        <x-portal.card-mutu      :mutu="$mutu"            :bulanLabel="$bulanLabel ?? 'Mei'" :tahun="$tahun ?? now()->year" />
        <x-portal.card-bpjs      :bpjs="$bpjs"            :bulanLabel="$bulanLabelBpjs ?? $bulanLabel ?? 'Mei'" :tahun="$tahunBpjs ?? $tahun ?? now()->year" />
        <x-portal.card-iku       :iku="$iku ?? []" />
    </div>

    <p class="text-xs text-center mt-8" style="color:#334155">
        Dashboard Integrasi
        <span style="color:#3b82f6;font-weight:600">RSUD JOMBANG</span>
        &nbsp;·&nbsp;
        Support by <span style="color:#10b981;font-weight:600">IT WORKS RSUD JOMBANG</span>
    </p>

</div>
@endsection

{{-- Panel + toast lonceng "Yang baru": hanya di Beranda, di luar hero supaya tidak terpotong --}}
@push('overlay')
<x-pembaruan />
@endpush

@push('scripts')
<script>
    window.DASHBOARD_DATA = {
        dashboardRoute: @json(route('dashboard')),
    };
</script>
@vite('resources/js/portal/dashboard.js')
@endpush