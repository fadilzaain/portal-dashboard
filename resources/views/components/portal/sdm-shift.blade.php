{{-- Shift hari ini: donut proporsi + angka per shift (tanpa jam karena jadwal tiap unit beda-beda) --}}
@props(['summary'])

@php
    $warna = ['PAGI' => 'warning', 'SIANG' => 'rose', 'MALAM' => 'sky'];
    $total = array_sum(array_column($summary, 'total'));

    // Susun potongan donut (conic-gradient), dipisah celah tipis
    $awal = 0;
    $potongan = [];
    $baris = [];
    foreach ($warna as $shift => $token) {
        $jumlah = $summary[$shift]['total'] ?? 0;
        $persen = $total > 0 ? $jumlah / $total * 100 : 0;
        $akhir  = $awal + $persen;
        $celah  = max($awal, $akhir - 0.8);
        $potongan[] = "var(--{$token}) {$awal}% {$celah}%, transparent {$celah}% {$akhir}%";
        $baris[] = [ucfirst(strtolower($shift)), $jumlah, round($persen), $token];
        $awal = $akhir;
    }
@endphp

<x-portal.panel title="Shift Hari Ini" :i="13">
    <div class="sf">
        <div class="sf-donut" aria-hidden="true">
            <span class="sf-cincin" style="background: {{ $total > 0 ? 'conic-gradient(' . implode(', ', $potongan) . ')' : 'var(--wash-2)' }}"></span>
            <div>
                <strong data-count-target="{{ $total }}" data-count-decimal="0"><span class="count-num">{{ number_format($total, 0, ',', '.') }}</span></strong>
                <small>orang terjadwal</small>
            </div>
        </div>
        <ul class="sf-list">
            @foreach ($baris as [$nama, $jumlah, $persen, $token])
                <li style="--k: var(--{{ $token }})">
                    <span class="sf-nama">{{ $nama }}</span>
                    <strong>{{ number_format($jumlah, 0, ',', '.') }}</strong>
                    <small>{{ $persen }}% dari jadwal</small>
                </li>
            @endforeach
        </ul>
    </div>
</x-portal.panel>