import Chart from 'chart.js/auto';

// ── Ambil data inject dari blade ────────────────
const {
    prioritasUnit = [],
    statusLabels  = [],
    statusValues  = [],
    bezetting     = { kurang: [], cukup: [], lebih: [] },
} = window.SDM_DATA ?? {};

const sdmReduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// ════════════════════════════════════════════════════════════════
// RK CARD 
// ════════════════════════════════════════════════════════════════
function rkToggle(i) {
    const card = document.querySelector(`.rk-card[data-rk="${i}"]`);
    const btn  = card.querySelector('.rk-card-head');
    const open = card.classList.toggle('open');
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
}

// Buka/tutup semua card unit sekaligus (cuma yang lagi kefilter/kelihatan).
// Sengaja gak set class .open manual — reuse rkToggle() yg udah ada biar
// logic buka/tutup tetap 1 sumber, tinggal skip card yg state-nya udah sesuai target.
function rkToggleAll(open) {
    document.querySelectorAll('#sdm-unit-grid .rk-card:not(.rk-row-hidden)').forEach(card => {
        if (card.classList.contains('open') !== open) {
            rkToggle(card.dataset.rk);
        }
    });
}

// Dipanggil dari card "Unit & Jabatan Perlu Perhatian"
function sdmScrollToUnit(slug) {
    const card = document.getElementById(`unit-${slug}`);
    if (!card) return;

    if (!card.classList.contains('open')) {
        rkToggle(card.dataset.rk);
    }

    card.scrollIntoView({ behavior: 'smooth', block: 'center' });

    card.classList.add('rk-highlight');
    setTimeout(() => card.classList.remove('rk-highlight'), 1600);
}

function rkFilter(i, q) {
    q = q.trim().toLowerCase();
    const wrap = document.getElementById(`rk-detail-${i}`);
    const rows = wrap.querySelectorAll('.rk-row');
    let visible = 0;

    rows.forEach(row => {
        const match = !q || row.dataset.search.includes(q);
        row.classList.toggle('rk-row-hidden', !match);
        if (match) visible++;
    });

    document.getElementById(`rk-empty-${i}`).style.display = visible ? 'none' : 'block';
}

// ── cari nama unit dan filter status  ──
let rkStatusFilter = '';
const rkTabsEl      = document.querySelector('[data-role="rk-status-tabs"]');
const rkIndicatorEl = document.querySelector('[data-role="rk-status-indicator"]');

function rkSetStatusTab(status, el) {
    rkStatusFilter = status;
    rkTabsEl.querySelectorAll('.bez-tab').forEach(t => t.classList.remove('is-active'));
    el.classList.add('is-active');
    moveTabIndicator(rkIndicatorEl, el);
    rkUnitRender();
}

function rkUnitRender() {
    const q = document.getElementById('rk-unit-search').value.trim().toLowerCase();
    const cards = document.querySelectorAll('#sdm-unit-grid .rk-card');
    let visible = 0;

    cards.forEach(card => {
        const match = (!rkStatusFilter || card.dataset.status === rkStatusFilter)
                   && (!q || card.dataset.unit.includes(q));
        card.classList.toggle('rk-row-hidden', !match);
        if (match) visible++;
    });

    const emptyEl = document.getElementById('rk-unit-empty');
    if (emptyEl) emptyEl.style.display = visible ? 'none' : 'block';
}

requestAnimationFrame(() => {
    moveTabIndicator(rkIndicatorEl, rkTabsEl?.querySelector('.bez-tab.is-active'));
    rkTabsEl?.classList.add('is-ready');
});

// Track ranking "Jabatan Perlu Perhatian" dari 0% ke nilai 
document.querySelectorAll('.jprio-track-fill').forEach((el, idx) => {
    const target = el.dataset.targetWidth;
    if (sdmReduceMotion) {
        el.style.width = target;
        return;
    }
    requestAnimationFrame(() => {
        setTimeout(() => { el.style.width = target; }, 60 * idx);
    });
});

// ════════════════════════════════════════════════════════════════
// CHART "UNIT PERLU PERHATIAN" 
// ════════════════════════════════════════════════════════════════
const prioUnitCanvas = document.getElementById('prioUnitChart');
if (prioUnitCanvas) {
    const prioUnitSlugs = prioritasUnit.map(u => u.slug);

    new Chart(prioUnitCanvas, {
        type: 'bar',
        data: {
            labels: prioritasUnit.map(u => u.unit),
            datasets: [{
                data: prioritasUnit.map(u => u.kekurangan),
                backgroundColor(ctx) {
                    const { chartArea, ctx: c } = ctx.chart;
                    if (!chartArea) return 'rgba(248,113,113,0.7)';
                    const g = c.createLinearGradient(chartArea.left, 0, chartArea.right, 0);
                    g.addColorStop(0, 'rgba(248,113,113,0.55)');
                    g.addColorStop(1, 'rgba(239,68,68,0.95)');
                    return g;
                },
                borderRadius: 8,
                borderSkipped: false,
                barThickness: 16,
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 900, easing: 'easeOutQuart' },
            scales: {
                x: {
                    beginAtZero: true,
                    grid: { color: 'rgba(148,163,184,0.08)' },
                    ticks: { color: '#94a3b8', precision: 0, font: { size: 10.5, family: 'Plus Jakarta Sans' } }
                },
                y: {
                    grid: { display: false },
                    ticks: { color: '#94a3b8', font: { size: 11, family: 'Plus Jakarta Sans', weight: '600' } }
                }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0a1628',
                    titleColor: '#e2e8f0',
                    bodyColor: '#94a3b8',
                    borderColor: 'rgba(248,113,113,.3)',
                    borderWidth: 1,
                    callbacks: { label: ctx => ` ${ctx.parsed.x.toLocaleString('id-ID')} orang kurang` }
                }
            },
            onClick(evt, elements) {
                if (!elements.length) return;
                const slug = prioUnitSlugs[elements[0].index];
                if (slug) sdmScrollToUnit(slug);
            },
            onHover(evt, elements) {
                evt.native.target.style.cursor = elements.length ? 'pointer' : 'default';
            }
        }
    });
}

// ════════════════════════════════════════════════════════════════
// BAR CHART status kepegawaian
// ════════════════════════════════════════════════════════════════
const statusBarCanvas = document.getElementById('statusBarChart');
if (statusBarCanvas) {
    new Chart(statusBarCanvas, {
        type: 'bar',
        data: {
            labels: statusLabels,
            datasets: [{
                data: statusValues,
                backgroundColor: 'rgba(56,189,248,0.7)',
                borderColor: '#38bdf8',
                borderWidth: 1,
                borderRadius: 6,
                borderSkipped: false,
            }]
        },
        options: {
            responsive: true,
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: '#94a3b8', font: { size: 11, family: 'Plus Jakarta Sans' } }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(255,255,255,0.05)' },
                    ticks: {
                        color: '#94a3b8',
                        callback: v => v.toLocaleString('id-ID'),
                        font: { size: 11, family: 'Plus Jakarta Sans' }
                    }
                }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0a1628',
                    titleColor: '#e2e8f0',
                    bodyColor: '#94a3b8',
                    borderColor: 'rgba(56,189,248,.25)',
                    borderWidth: 1,
                    callbacks: { label: ctx => ` ${ctx.parsed.y.toLocaleString('id-ID')} orang` }
                }
            }
        },
        plugins: [{
            id: 'topLabel',
            afterDatasetsDraw(chart) {
                const { ctx } = chart;
                chart.data.datasets.forEach((ds, i) => {
                    chart.getDatasetMeta(i).data.forEach((bar, idx) => {
                        const v = ds.data[idx];
                        if (!v) return;
                        ctx.save();
                        ctx.font = 'bold 11px Plus Jakarta Sans, sans-serif';
                        ctx.fillStyle = '#94a3b8';
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'bottom';
                        ctx.fillText(v.toLocaleString('id-ID'), bar.x, bar.y - 4);
                        ctx.restore();
                    });
                });
            }
        }]
    });
}

// ════════════════════════════════════════════════════════════════
// BEZETTING TABLE
// ════════════════════════════════════════════════════════════════
const BEZ = {
    kurang: bezetting.kurang,
    cukup:  bezetting.cukup,
    lebih:  bezetting.lebih,
};

let bezTab = 'kurang';
// Geser pill indicator ke tombol tab yang aktif dan ganti warna sesuai tone 
function moveTabIndicator(indicatorEl, btn) {
    if (!indicatorEl || !btn) return;
    indicatorEl.style.left   = btn.offsetLeft + 'px';
    indicatorEl.style.width  = btn.offsetWidth + 'px';
    indicatorEl.dataset.tone = btn.dataset.tone;
}

function bezSetTab(tab, el) {
    bezTab = tab;
    document.querySelectorAll('.bz-tab').forEach(t => {
        t.classList.toggle('is-active', t === el);
        t.setAttribute('aria-pressed', t === el);
    });
    bezRender();
}

// Cegah teks dari API dibaca sebagai HTML
function escapeHtml(teks) {
    const el = document.createElement('div');
    el.textContent = teks;
    return el.innerHTML;
}

function bezRender() {
    const q    = document.getElementById('bez-search').value.toLowerCase();
    const kat  = document.getElementById('bez-kat').value;
    const rows = BEZ[bezTab].filter(r =>
        (!q   || r.jabatan.toLowerCase().includes(q)) &&
        (!kat || r.kategori === kat)
    );
    const bar = { kurang: 'pc-bar--belum', cukup: 'pc-bar--tercapai', lebih: '' }[bezTab];

    document.getElementById('bez-empty-state').hidden = rows.length > 0;
    document.getElementById('bez-tbody').innerHTML = rows.map(r => `<tr>
        <td>${escapeHtml(r.jabatan)}<span class="bz-kat">${r.kategori}</span></td>
        <td><div class="bz-isi">
            <span>${r.tersedia} / ${r.kebutuhan}</span>
            <div class="pc-bar ${bar}" style="--w:${r.pct}%"><span></span></div>
        </div></td>
        <td class="bz-num">${r.delta > 0 ? '+' : ''}${r.delta}</td>
    </tr>`).join('');
}

// Posisi indikator tab status unit ikut menyesuaikan lebar layar
window.addEventListener('resize', () => {
    moveTabIndicator(rkIndicatorEl, rkTabsEl?.querySelector('.bez-tab.is-active'));
});

bezRender();

// ── Expose ke global scope ──────────────────
window.sdmScrollToUnit = sdmScrollToUnit;
window.rkToggle        = rkToggle;
window.rkToggleAll     = rkToggleAll;
window.rkFilter        = rkFilter;
window.rkSetStatusTab  = rkSetStatusTab;
window.rkUnitRender    = rkUnitRender;
window.bezSetTab       = bezSetTab;
window.bezRender       = bezRender;