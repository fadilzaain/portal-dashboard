import Chart from 'chart.js/auto';

const ROUTES = window.IM_CONFIG.routes;
const $      = id => document.getElementById(id);

const grafik = {};      // instance Chart per jenis (gdr, ndr)
let dataGrafik = null;  // disimpan buat gambar ulang saat tema diganti
let dataTabel  = [];
let urutan     = 0;     // biar respons lama gak menimpa pilihan filter terbaru

async function ambil(url, params) {
    const res  = await fetch(`${url}?${new URLSearchParams(params)}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    const json = await res.json();
    if (!json.success) throw new Error(json.message || 'Gagal');
    return json;
}

const periode = () => ({ triwulan: $('filter-triwulan').value, tahun: $('filter-tahun').value });

function pesanTabel(teks) {
    $('thead-row').innerHTML = '';
    const td = Object.assign(document.createElement('td'), { className: 'im-pesan', textContent: teks });
    $('tbody-indikator').replaceChildren(document.createElement('tr'));
    $('tbody-indikator').firstChild.append(td);
}

async function muatTabel() {
    const no = ++urutan;
    const wadah = document.querySelector('.im-scroll');
    wadah.classList.add('is-loading');
    try {
        const json = await ambil(ROUTES.data, { ...periode(), jenis_mutu: $('filter-jenis').value });
        if (no !== urutan) return;
        dataTabel = json.tabel;
        isiRingkasan(json.meta);
        gambarTabel();
    } catch (e) {
        if (no === urutan) pesanTabel('Gagal memuat data: ' + e.message);
    } finally {
        if (no === urutan) wadah.classList.remove('is-loading');
    }
}

function isiRingkasan(meta) {
    const total = meta.total_indikator ?? 0;
    const capai = meta.tercapai ?? 0;
    const isi = {
        'meta-total':    total,
        'meta-tercapai': capai,
        'meta-belum':    meta.belum_tercapai ?? 0,
        'meta-persen':   total ? Math.round(capai / total * 100) + '%' : '–',
    };
    Object.entries(isi).forEach(([id, nilai]) => $(id).querySelector('.count-num').textContent = nilai);
}

// Satu sel angka: nilai + bar, warna mengikuti tercapai atau belum
function sel(nilai, ind) {
    if (nilai === null) return '<td>–</td>';
    if (ind.target_num === null) return `<td>${nilai}%</td>`;
    const ok    = ind.is_lower ? nilai <= ind.target_num : nilai >= ind.target_num;
    const lebar = Math.min(nilai / (ind.target_num > 0 ? ind.target_num : 100) * 100, 100);
    return `<td>${nilai}%<div class="pc-bar ${ok ? 'pc-bar--tercapai' : 'pc-bar--belum'}" style="--w:${lebar}%"><span></span></div></td>`;
}

function gambarTabel() {
    const cari  = $('filter-cari').value.toLowerCase();
    const baris = dataTabel.filter(i => (i.nama ?? '').toLowerCase().includes(cari));
    if (!baris.length) return pesanTabel('Tidak ada indikator untuk filter ini.');

    const bulan = (baris[0].bulan_data ?? []).map(b => `<th>${b.nama_bulan}</th>`).join('');
    $('thead-row').innerHTML = `<th>Indikator</th><th>Target</th>${bulan}<th>Triwulan</th><th>Status</th>`;

    $('tbody-indikator').innerHTML = baris.map(ind => `<tr>
        <td>${ind.nama_html || ind.nama}<span class="im-jenis">${ind.label_jenis}</span></td>
        <td>${ind.target_raw}</td>
        ${(ind.bulan_data ?? []).map(b => sel(b.capaian, ind)).join('')}
        ${sel(ind.triwulan, ind)}
        <td>${ind.status
            ? `<span class="pc-badge pc-badge--${ind.status === 'tercapai' ? 'tercapai' : 'belum'}">${ind.status === 'tercapai' ? 'Tercapai' : 'Belum'}</span>`
            : '–'}</td>
    </tr>`).join('');
}

async function muatGrafik() {
    try {
        dataGrafik = (await ambil(ROUTES.gdrndr, periode())).grafik;
        gambarGrafik();
    } catch (e) {
        ['gdr', 'ndr'].forEach(k => $(`insight-${k}`).textContent = 'Gagal memuat grafik: ' + e.message);
    }
}

function gambarGrafik() {
    if (!dataGrafik) return;
    const css    = getComputedStyle(document.documentElement);
    const teks   = css.getPropertyValue('--text-mid').trim();
    const garis  = css.getPropertyValue('--border').trim();
    const sumbu  = { grid: { color: garis }, ticks: { color: teks, font: { size: 11 } } };

    ['gdr', 'ndr'].forEach(k => {
        const g = dataGrafik[k];
        grafik[k]?.destroy();
        grafik[k] = new Chart($(`grafik-${k}`), {
            type: 'line',
            data: { labels: g.labels, datasets: g.datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom', labels: { color: teks, boxWidth: 18, font: { size: 11 } } },
                    tooltip: { callbacks: { label: c => `${c.dataset.label}: ${c.raw ?? '–'}‰` } },
                },
                scales: { x: sumbu, y: { ...sumbu, min: 0, ticks: { ...sumbu.ticks, callback: v => v.toFixed(1) + '‰' } } },
            },
        });

        const nilai = (g.datasets[0]?.data ?? []).filter(v => v !== null);
        const selisih = nilai.length >= 2 ? nilai.at(-1) - nilai[0] : null;
        $(`insight-${k}`).textContent = selisih === null
            ? 'Belum cukup data untuk membaca tren.'
            : selisih === 0
                ? `${k.toUpperCase()} tetap dari ${g.labels[0]} ke ${g.labels.at(-1)}.`
                : `${k.toUpperCase()} ${selisih > 0 ? 'naik' : 'turun'} ${Math.abs(selisih).toFixed(2)}‰ dari ${g.labels[0]} ke ${g.labels.at(-1)}.`;
    });
}

const muatSemua = () => Promise.all([muatTabel(), muatGrafik()]);

['filter-triwulan', 'filter-tahun'].forEach(id => $(id).addEventListener('change', muatSemua));
$('filter-jenis').addEventListener('change', muatTabel);
$('filter-cari').addEventListener('input', gambarTabel);

// Warna grafik ikut mode terang/gelap
new MutationObserver(gambarGrafik).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });

muatSemua();