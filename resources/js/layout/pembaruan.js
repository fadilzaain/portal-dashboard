// "Yang baru": buka/tutup panel, tandai dibaca ke server, dan toast sekali-lewat.
// Markup: resources/views/components/pembaruan.blade.php
(() => {
    const akar = document.getElementById('pembaruan');
    if (!akar) return;

    const tombol = document.getElementById('pembaruan-btn');
    const panel = document.getElementById('pembaruan-panel');
    const toast = document.getElementById('pembaruan-toast');
    const KUNCI_TOAST = 'pembaruan-toast';
    const DURASI_TOAST = 9000;

    /* ── Tandai dibaca: sekali per halaman, titik langsung hilang ── */
    let sudahDitandai = Number(akar.dataset.baru) === 0;
    function tandaiDibaca() {
        if (sudahDitandai) return;
        sudahDitandai = true;
        akar.classList.add('dibaca');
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

    function buka() {
        sembunyikanToast();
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
    panel.querySelector('.pb-tutup').addEventListener('click', () => tutup());
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && terbuka()) tutup(); });
    document.addEventListener('pointerdown', (e) => {
        if (terbuka() && !panel.contains(e.target) && !tombol.contains(e.target)) tutup(false);
    });

    /* ── Toast: tampil sekali per rilis per browser, hilang sendiri, berhenti saat disorot ── */
    if (!toast) return;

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
        toast.classList.remove('tampil');
    }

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