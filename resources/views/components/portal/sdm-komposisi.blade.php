{{-- Komposisi pegawai: total, status kepegawaian (1 bar bertumpuk), medis vs non medis --}}
@props(['total', 'aktif', 'status', 'jenis'])

@php
    // $status dan $jenis: [label => [jumlah, token warna]]
    $totalJenis = array_sum(array_column($jenis, 0));
    $persen = fn($n, $dari) => $dari > 0 ? number_format($n / $dari * 100, 1, ',', '.') : '0';
    $grup = [
        ['Status kepegawaian', $status, $aktif],
        ['Jenis tenaga', $jenis, $totalJenis],
    ];
@endphp

<x-portal.panel class="kp" :i="0">
    <div class="kp-grid">
        <div class="kp-total">
            <span class="kp-caption">Total pegawai</span>
            <strong data-count-target="{{ $total }}" data-count-decimal="0"><span class="count-num">{{ number_format($total, 0, ',', '.') }}</span></strong>
            @if ($total !== $aktif)
                <span class="kp-caption">{{ number_format($aktif, 0, ',', '.') }} tercatat menurut status</span>
            @endif
        </div>

        <div class="kp-detail">
            @foreach ($grup as [$judul, $item, $dari])
                <div>
                    <h3 class="kp-judul">{{ $judul }}</h3>
                    <div class="kp-bar" aria-hidden="true">
                        @foreach ($item as [$n, $warna])
                            @if ($n > 0)<span style="flex-grow: {{ $n }}; background: var(--{{ $warna }})"></span>@endif
                        @endforeach
                    </div>
                    <dl class="kp-legend">
                        @foreach ($item as $label => [$n, $warna])
                            <div style="--k: var(--{{ $warna }})">
                                <dt>{{ $label }}</dt>
                                <dd>{{ number_format($n, 0, ',', '.') }} <small>{{ $persen($n, $dari) }}%</small></dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endforeach
        </div>
    </div>
</x-portal.panel>