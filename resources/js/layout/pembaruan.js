// "Yang baru": buka/tutup panel, tandai dibaca ke server, dan toast sekali-lewat.
// Markup: components/pembaruan/tombol.blade.php (tombol di hero) dan components/pembaruan.blade.php (panel + toast)
(() => {
    const akar = document.getElementById('pembaruan');
    const tombol = document.getElementById('pembaruan-btn');
    if (!akar || !tombol) return;   // hanya ada di Beranda

    const panel = document.getElementById('pembaruan-panel');
    const toast = document.getElementById('pembaruan-toast');
    const KUNCI_TOAST = 'pembaruan-toast';
    const DURASI_TOAST = 9000;

    /* ── Toast: state dan fungsinya dideklarasikan lebih dulu, karena buka() memanggil sembunyikanToast()
          meskipun toast tidak ada di halaman (pengumuman sudah dibaca) ── */
    let timer = null;
    let sisa = DURASI_TOAST;
    let mulai = 0;

    function jalankanTimer() {
        mulai = Date.now();
        timer = setTimeout(sembunyikanToast, sisa);
    }
    function jedaTimer() {
        clearTimeout(timer);
        sisa -= Date.now() - mulai;
        toast.classList.add('jeda');
    }
    function lanjutTimer() {
        toast.classList.remove('jeda');
        jalankanTimer();
    }
    function sembunyikanToast() {
        clearTimeout(timer);
        toast?.classList.remove('tampil');   // toast tidak ada bila semua pengumuman sudah dibaca
    }

    /* ── Tandai dibaca: sekali per halaman, titik langsung hilang ── */
    let sudahDitandai = Number(akar.dataset.baru) === 0;
    function tandaiDibaca() {
        if (sudahDitandai) return;
        sudahDitandai = true;
        tombol.classList.remove('ada-baru');   // angka dan goyangan lonceng berhenti
        const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        fetch(akar.dataset.url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            keepalive: true,
        }).catch(() => { sudahDitandai = false; }); // gagal kirim: coba lagi di pembukaan berikutnya
    }

    /* ── Panel ── */
    const terbuka = () => akar.classList.contains('terbuka');
    const LEBAR_HP = 560;   // sama dengan breakpoint lembar-bawah di pembaruan.css

    // Panel menempel ke tombol: rata kanan dengan tombol, dijaga tetap di dalam layar. Di HP panel jadi lembar bawah (diatur CSS).
    function posisikan() {
        if (window.innerWidth <= LEBAR_HP) {
            panel.style.removeProperty('--pb-top');
            panel.style.removeProperty('--pb-right');
            return;
        }
        const r = tombol.getBoundingClientRect();
        const kananMaks = window.innerWidth - panel.offsetWidth - 8;
        const kanan = Math.min(Math.max(8, window.innerWidth - r.right), Math.max(8, kananMaks));
        panel.style.setProperty('--pb-top', `${Math.round(r.bottom + 10)}px`);
        panel.style.setProperty('--pb-right', `${Math.round(kanan)}px`);
    }

    function buka() {
        sembunyikanToast();
        posisikan();
        akar.classList.add('terbuka');
        tombol.setAttribute('aria-expanded', 'true');
        panel.focus({ preventScroll: true });
        tandaiDibaca();
    }

    function tutup(kembalikanFokus = true) {
        akar.classList.remove('terbuka');
        tombol.setAttribute('aria-expanded', 'false');
        if (kembalikanFokus) tombol.focus({ preventScroll: true });
    }

    tombol.addEventListener('click', () => (terbuka() ? tutup() : buka()));
    // Selama panel terbuka, ikuti tombol saat halaman digulir atau layar berubah ukuran
    window.addEventListener('resize', () => { if (terbuka()) posisikan(); });
    window.addEventListener('scroll', () => { if (terbuka()) posisikan(); }, { passive: true });
    panel.querySelector('.pb-tutup').addEventListener('click', () => tutup());
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && terbuka()) tutup(); });
    document.addEventListener('pointerdown', (e) => {
        if (terbuka() && !panel.contains(e.target) && !tombol.contains(e.target)) tutup(false);
    });

    /* ── Toast: tampil sekali per rilis per browser, hilang sendiri, berhenti saat disorot ── */
    if (!toast) return;

    let sudahTampil = false;
    try { sudahTampil = localStorage.getItem(KUNCI_TOAST) === akar.dataset.versi; } catch (e) { /* abaikan */ }

    if (!sudahTampil) {
        toast.style.setProperty('--pb-durasi', DURASI_TOAST + 'ms');
        setTimeout(() => {
            if (terbuka()) return; // panel sudah dibuka sendiri, toast tidak perlu
            toast.classList.add('tampil');
            jalankanTimer();
            try { localStorage.setItem(KUNCI_TOAST, akar.dataset.versi); } catch (e) { /* abaikan */ }
        }, 1200);

        toast.addEventListener('mouseenter', jedaTimer);
        toast.addEventListener('mouseleave', lanjutTimer);
        toast.addEventListener('focusin', jedaTimer);
        toast.addEventListener('focusout', lanjutTimer);
        toast.querySelector('.pb-toast-lihat').addEventListener('click', buka);
        toast.querySelector('.pb-toast-tutup').addEventListener('click', sembunyikanToast);
    }
})();