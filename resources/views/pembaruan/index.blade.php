@extends('layouts.app')

@section('title', 'Kelola Pembaruan')

@push('styles')
@vite('resources/css/portal/pengguna.css')
@endpush

@section('content')
    @use('App\Models\Pembaruan')

    @php
        // Setelah gagal validasi, baris yang sudah diketik dikembalikan; kalau baru dibuka, mulai dari satu baris kosong
        $butirAwal = old('butir', [['jenis' => 'baru', 'teks' => '']]);
    @endphp

    <div class="pgn-wrap fade-up">

        <div class="pgn-kepala">
            <div>
                <h1>Kelola Pembaruan</h1>
                <p class="pgn-redup">Tulis pengumuman singkat tiap ada perubahan. Begitu diterbitkan, semua pengguna melihat titik di lonceng pojok kanan atas.</p>
            </div>
        </div>

        @if (session('status'))
            <div class="pgn-pesan pgn-pesan--ok">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="pgn-pesan pgn-pesan--bad">{{ $errors->first() }}</div>
        @endif

        {{-- ===== Form tulis pengumuman ===== --}}
        <form method="POST" action="{{ route('pembaruan.terbitkan') }}" class="pgn-panel">
            @csrf

            <div class="pgn-field">
                <label for="judul">Judul pengumuman</label>
                <input id="judul" name="judul" class="pgn-input @error('judul') pgn-input--salah @enderror"
                       value="{{ old('judul') }}" maxlength="120" required
                       placeholder="Contoh: Tampilan Portal SDM diperbarui">
                <p class="pgn-petunjuk">Satu kalimat pendek yang menjelaskan inti perubahannya.</p>
            </div>

            <div class="pgn-field">
                <label>Apa saja yang berubah</label>

                <div class="pbf-daftar" id="pbf-daftar">
                    @foreach ($butirAwal as $b)
                        <div class="pbf-baris">
                            <select name="butir[{{ $loop->index }}][jenis]" class="pgn-input pbf-jenis" aria-label="Jenis butir">
                                @foreach (Pembaruan::JENIS as $kode => $nama)
                                    <option value="{{ $kode }}" @selected(($b['jenis'] ?? 'baru') === $kode)>{{ $nama }}</option>
                                @endforeach
                            </select>
                            <input name="butir[{{ $loop->index }}][teks]" class="pgn-input pbf-teks" value="{{ $b['teks'] ?? '' }}"
                                   maxlength="200" required aria-label="Isi butir" placeholder="Contoh: Grafik BOR kini bisa difilter per ruangan">
                            <button type="button" class="pbf-hapus" aria-label="Hapus butir"><x-icon name="x-mark" width="14" height="14" /></button>
                        </div>
                    @endforeach
                </div>

                <button type="button" class="pgn-btn pgn-btn--garis" id="pbf-tambah">+ Tambah butir</button>
            </div>

            <button type="submit" class="pgn-btn pgn-btn--utama">Terbitkan</button>
        </form>

        {{-- Cetakan baris baru untuk tombol "Tambah butir" --}}
        <template id="pbf-templat">
            <div class="pbf-baris">
                <select class="pgn-input pbf-jenis" aria-label="Jenis butir">
                    @foreach (Pembaruan::JENIS as $kode => $nama)
                        <option value="{{ $kode }}">{{ $nama }}</option>
                    @endforeach
                </select>
                <input class="pgn-input pbf-teks" maxlength="200" required aria-label="Isi butir" placeholder="Tulis perubahannya">
                <button type="button" class="pbf-hapus" aria-label="Hapus butir"><x-icon name="x-mark" width="14" height="14" /></button>
            </div>
        </template>

        {{-- ===== Riwayat ===== --}}
        <div class="pgn-panel pbf-riwayat">
            <h2 class="pbf-judul-seksi">Sudah diterbitkan</h2>

            @forelse ($daftar as $r)
                <div class="pbf-item">
                    <div class="pbf-item-teks">
                        <div class="pbf-item-meta">
                            <span class="pb-versi">v{{ $r->versi }}</span>
                            <span>{{ $r->diterbitkan_pada->locale('id')->translatedFormat('j F Y, H:i') }}</span>
                            <span>{{ count($r->butir) }} butir</span>
                        </div>
                        <div class="pbf-item-judul">{{ $r->judul }}</div>
                    </div>

                    <form method="POST" action="{{ route('pembaruan.hapus', $r) }}" onsubmit="return confirm('Hapus pengumuman ini? Pengguna tidak akan melihatnya lagi.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="pgn-btn pgn-btn--garis pgn-btn--bahaya">Hapus</button>
                    </form>
                </div>
            @empty
                <p class="pgn-redup">Belum ada pengumuman.</p>
            @endforelse
        </div>
    </div>
@endsection

@push('scripts')
<script>
    /* Tambah/hapus baris butir. Nama field diberi nomor ulang tiap berubah supaya urutannya selalu rapat (butir[0], butir[1], ...) */
    (() => {
        const daftar = document.getElementById('pbf-daftar');
        const templat = document.getElementById('pbf-templat');
        const tambah = document.getElementById('pbf-tambah');
        const MAKS = 10;

        function rapikan() {
            [...daftar.children].forEach((baris, i) => {
                baris.querySelector('select').name = `butir[${i}][jenis]`;
                baris.querySelector('input').name = `butir[${i}][teks]`;
                baris.querySelector('.pbf-hapus').hidden = daftar.children.length === 1;
            });
            tambah.hidden = daftar.children.length >= MAKS;
        }

        function tambahBaris() {
            if (daftar.children.length >= MAKS) return;
            const baris = templat.content.firstElementChild.cloneNode(true);
            daftar.append(baris);
            rapikan();
            baris.querySelector('input').focus();
        }

        tambah.addEventListener('click', tambahBaris);

        daftar.addEventListener('click', (e) => {
            const hapus = e.target.closest('.pbf-hapus');
            if (!hapus) return;
            hapus.closest('.pbf-baris').remove();
            rapikan();
        });

        // Enter di kolom butir = baris baru (bukan kirim form), supaya menulis beberapa butir cepat
        daftar.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && e.target.matches('.pbf-teks')) {
                e.preventDefault();
                tambahBaris();
            }
        });

        rapikan();
    })();
</script>
@endpush