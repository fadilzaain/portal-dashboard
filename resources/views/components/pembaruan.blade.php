{{--
    Lonceng "Yang baru" + panel catatan pembaruan + toast sekali-lewat.
    Isi pengumuman ditulis admin di halaman Kelola Pembaruan (tabel `pembaruan`).
    Perilaku: resources/js/layout/pembaruan.js
--}}
@php
    $saya = auth()->user();
    $admin = (bool) $saya?->isAdmin();
    $rilis = \App\Models\Pembaruan::terbaru();
    $baru = $rilis->filter(fn ($r) => $r->baruUntuk($saya))->values();
    $jumlah = $baru->count();
    $label = \App\Models\Pembaruan::JENIS;

    // Pengingat untuk admin: belum pernah ada pengumuman, atau yang terakhir sudah lebih dari 14 hari
    $sudahLama = $admin && (! $rilis->first() || $rilis->first()->diterbitkan_pada->lt(now()->subDays(14)));
@endphp

{{-- Pengguna biasa hanya melihat lonceng kalau sudah ada pengumuman; admin selalu melihatnya (untuk menulis) --}}
@if ($rilis->isNotEmpty() || $admin)
<div id="pembaruan" data-url="{{ route('pembaruan.dilihat') }}" data-baru="{{ $jumlah }}" data-versi="{{ $baru->first()?->id }}">

    <button type="button" id="pembaruan-btn" aria-haspopup="dialog" aria-expanded="false" aria-controls="pembaruan-panel"
            aria-label="Yang baru di Dash-i{{ $jumlah ? ', ' . $jumlah . ' belum dibaca' : '' }}">
        <x-icon name="bell" width="18" height="18" />
        @if ($jumlah)
            <span class="pb-titik" aria-hidden="true"></span>
        @endif
    </button>

    <section id="pembaruan-panel" role="dialog" aria-label="Yang baru di Dash-i" tabindex="-1">
        <header class="pb-kepala">
            <h2>Yang baru di DASH-i</h2>
            <button type="button" class="pb-tutup" aria-label="Tutup"><x-icon name="x-mark" width="16" height="16" /></button>
        </header>

        <div class="pb-isi">
            @if ($sudahLama)
                <a href="{{ route('pembaruan') }}" class="pb-ingat">
                    <strong>{{ $rilis->isEmpty() ? 'Belum ada pengumuman.' : 'Sudah 14 hari tanpa pengumuman.' }}</strong>
                    <span>Ada yang mau diumumkan ke pengguna?</span>
                </a>
            @endif

            @foreach ($rilis as $r)
                @php $adalahBaru = $r->baruUntuk($saya); @endphp
                <article class="pb-rilis {{ $adalahBaru ? 'pb-rilis--baru' : '' }}">
                    <div class="pb-meta">
                        <span class="pb-versi">v{{ $r->versi }}</span>
                        <time datetime="{{ $r->diterbitkan_pada->toDateString() }}">{{ $r->diterbitkan_pada->locale('id')->translatedFormat('j F Y') }}</time>
                        @if ($adalahBaru)<span class="pb-tag">Baru</span>@endif
                    </div>
                    <h3>{{ $r->judul }}</h3>
                    <ul>
                        @foreach ($r->butir as $b)
                            <li>
                                <span class="pb-jenis pb-jenis--{{ $b['jenis'] }}">{{ $label[$b['jenis']] ?? 'Info' }}</span>
                                <span>{{ $b['teks'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </div>

        @if ($admin)
            <footer class="pb-kaki">
                <a href="{{ route('pembaruan') }}">Tulis atau kelola pengumuman <span aria-hidden="true">→</span></a>
            </footer>
        @endif
    </section>

    @if ($jumlah)
        <div id="pembaruan-toast" role="status" aria-live="polite">
            <div class="pb-toast-teks">
                <strong>Ada pembaruan v{{ $baru->first()->versi }}</strong>
                <span>{{ $baru->first()->judul }}</span>
            </div>
            <button type="button" class="pb-toast-lihat">Lihat</button>
            <button type="button" class="pb-toast-tutup" aria-label="Tutup"><x-icon name="x-mark" width="14" height="14" /></button>
            <i class="pb-toast-waktu" aria-hidden="true"></i>
        </div>
    @endif
</div>
@endif