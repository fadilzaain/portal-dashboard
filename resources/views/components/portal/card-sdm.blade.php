@props(['sdm', 'tahun'])

@php
    $medisSdm = $sdm['medis']     ?? 0;
    $nonSdm   = $sdm['non_medis'] ?? 0;
    $totalSdm = ($sdm['total'] ?? 0) ?: ($medisSdm + $nonSdm);
    $bez      = $sdm['bezetting'] ?? null;

    $shiftPagi  = $sdm['shift_pagi']  ?? 0;
    $shiftSiang = $sdm['shift_siang'] ?? 0;
    $shiftMalam = $sdm['shift_malam'] ?? 0;

    // [label, jumlah jabatan, token warna]
    $bezItem = [
        ['Kurang',  $bez['totalKurang'] ?? 0, 'danger'],
        ['Cukup',   $bez['totalCukup']  ?? 0, 'success'],
        ['Surplus', $bez['totalLebih']  ?? 0, 'sky'],
    ];
@endphp

<a href="{{ route('sdm.portal.sdm') }}" class="app-card theme-purple">
    <span class="card-shine"></span>

    <x-portal.card-header
        theme="purple"
        icon="users"
        title="SDM"
        subtitle="Ringkasan Pegawai"
        :badge="$tahun"
    />

    {{-- Total pegawai --}}
    <div class="sdm-row">
        <div>
            <div class="sdm-big-num" data-count-target="{{ $totalSdm }}">
                <span class="count-num">{{ number_format($totalSdm) }}</span>
            </div>
            <div class="sdm-orang">Orang</div>
        </div>
        <div class="sdm-legend">
            <div class="legend-row">
                <span class="legend-dot legend-dot-sky"></span>
                Medis <span class="legend-val">{{ number_format($medisSdm) }}</span>
            </div>
            <div class="legend-row">
                <span class="legend-dot legend-dot-violet"></span>
                Non Medis <span class="legend-val">{{ number_format($nonSdm) }}</span>
            </div>
        </div>
    </div>

    {{-- Bezetting: komposisi jabatan kurang / cukup / surplus --}}
    <div class="sdm-bez">
        <div class="sdm-bez-judul">Bezetting SDM RSUD Jombang</div>
        @if (($bez['total'] ?? 0) > 0)
            <div class="sdm-bez-bar">
                @foreach ($bezItem as [$label, $jumlah, $warna])
                    @if ($jumlah > 0)<span style="flex-grow: {{ $jumlah }}; background: var(--{{ $warna }})"></span>@endif
                @endforeach
            </div>
            <div class="sdm-bez-legend">
                @foreach ($bezItem as [$label, $jumlah, $warna])
                    <span style="--k: var(--{{ $warna }})">{{ $label }} <b>{{ $jumlah }}</b></span>
                @endforeach
            </div>
        @else
            <div class="sdm-bez-legend">Data bezetting belum tersedia</div>
        @endif
    </div>

    {{-- Shift hari ini --}}
    <div class="sdm-shift-grid">
        <div class="stat-box stat-box-compact">
            <div class="stat-box-label shift-pagi">Pagi</div>
            <div class="stat-box-val">{{ number_format($shiftPagi) }}</div>
        </div>
        <div class="stat-box stat-box-compact">
            <div class="stat-box-label shift-siang">Siang</div>
            <div class="stat-box-val">{{ number_format($shiftSiang) }}</div>
        </div>
        <div class="stat-box stat-box-compact">
            <div class="stat-box-label shift-malam">Malam</div>
            <div class="stat-box-val">{{ number_format($shiftMalam) }}</div>
        </div>
    </div>

    <x-portal.card-footer />
</a>