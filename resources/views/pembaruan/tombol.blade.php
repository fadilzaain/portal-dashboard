{{--
    Tombol lonceng "Yang baru", dipasang di hero halaman Beranda (greeting-card).
    Tidak dirender bila belum ada pengumuman (kecuali untuk admin).
    Panel dan toast-nya ada di <x-pembaruan />, diletakkan di level halaman supaya tidak terpotong hero.
    Perilaku: resources/js/layout/pembaruan.js
--}}
@php $p = \App\Models\Pembaruan::ringkasan(auth()->user()); @endphp

@if ($p['tampil'])
    <button type="button" id="pembaruan-btn" @class(['pb-bel', 'ada-baru' => $p['jumlah'] > 0])
            aria-haspopup="dialog" aria-expanded="false" aria-controls="pembaruan-panel"
            aria-label="Yang baru di DASH-i{{ $p['jumlah'] ? ', ' . $p['jumlah'] . ' belum dibaca' : '' }}">
        <x-icon name="bell" width="16" height="16" />
        <span class="pb-bel-teks">Yang baru</span>
        <span class="pb-angka" aria-hidden="true">{{ $p['jumlah'] }}</span>
    </button>
@endif