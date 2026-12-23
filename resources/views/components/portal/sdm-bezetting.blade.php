{{-- Bezetting SDM: 3 tab ringkasan + pencarian + tabel (baris diisi sdm.js) --}}
@props(['summary'])

@php
    $tabs = [
        // key => [label, jumlah jabatan, keterangan orang, token warna]
        'kurang' => ['Kekurangan', $summary['totalKurang'], $summary['totalOrangKurang'] . ' orang belum terpenuhi', 'danger'],
        'cukup'  => ['Cukup', $summary['totalCukup'], 'sesuai kebutuhan', 'success'],
        'lebih'  => ['Surplus', $summary['totalLebih'], $summary['lebih']->sum('delta') . ' orang di atas kebutuhan', 'sky'],
    ];
@endphp

<x-portal.panel title="Bezetting SDM" :subtitle="$summary['total'] . ' jabatan di seluruh unit'" :i="12">
    <div class="bz-tabs">
        @foreach ($tabs as $key => [$label, $jumlah, $ket, $warna])
            <button type="button" class="bz-tab {{ $loop->first ? 'is-active' : '' }}" style="--k: var(--{{ $warna }})"
                    aria-pressed="{{ $loop->first ? 'true' : 'false' }}" onclick="bezSetTab('{{ $key }}', this)">
                <span class="bz-tab-label">{{ $label }}</span>
                <strong>{{ $jumlah }} <small>jabatan</small></strong>
                <span class="bz-tab-ket">{{ $ket }}</span>
            </button>
        @endforeach
    </div>

    <div class="bz-filter">
        <div class="bez-search-input-wrap">
            <x-icon name="search" width="14" height="14" />
            <input type="text" id="bez-search" placeholder="Cari jabatan..." oninput="bezRender()">
        </div>
        <select id="bez-kat" onchange="bezRender()" aria-label="Kategori">
            <option value="">Semua Kategori</option>
            @foreach (\App\Services\Sdm\JabatanKategori::URUTAN as $kategori)
                <option>{{ $kategori }}</option>
            @endforeach
        </select>
    </div>

    <div class="bz-scroll">
        <table class="bz-table">
            <thead>
                <tr><th>Jabatan</th><th>Terisi dari kebutuhan</th><th class="bz-num">Selisih</th></tr>
            </thead>
            <tbody id="bez-tbody"></tbody>
        </table>
        <p class="bz-kosong" id="bez-empty-state" hidden>Tidak ada jabatan yang cocok. Coba kata kunci atau kategori lain.</p>
    </div>
</x-portal.panel>