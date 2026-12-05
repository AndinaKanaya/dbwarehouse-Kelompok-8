// app.js  |  Fungsi bersama untuk laman Dashboard dan Analysis.
const APP = window.APP;
const $ = id => document.getElementById(id);

// ---------- format angka ----------
const fmt = {
  usd:  v => v == null ? '–' : (v < 0 ? '-$' : '$') + Math.abs(Math.round(v)).toLocaleString('id-ID'),
  bil:  v => v == null ? '–' : Math.round(v).toLocaleString('id-ID'),
  dec:  v => v == null ? '–' : Number(v).toLocaleString('id-ID', { maximumFractionDigits: 2 }),
  pct:  v => v == null ? '–' : (v * 100).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + '%',   // v = pecahan (0,0123)
  hari: v => v == null ? '–' : Number(v).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' hari',
  teks: v => v == null ? '–' : String(v)
};
const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const WARNA = ['#7C8CF8', '#F77FA0', '#A67FD0', '#4FC3E0', '#E0527A', '#4CC38A', '#A9A6BC'];
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

// ---------- memanggil API (api.php membungkus hasil dalam {success, data}) ----------
async function api(q, param = {}) {
  const p = new URLSearchParams({ q });
  Object.entries(param).forEach(([k, v]) => { if (v !== '' && v != null) p.set(k, v); });
  const r = await fetch(APP.api + '?' + p);
  const j = await r.json().catch(() => ({}));
  if (!r.ok || j.success === false) throw new Error(j.message || 'API ' + q + ' gagal (' + r.status + ')');
  return 'data' in j ? j.data : j;
}

// Tautan ke satu query di OLAP view
const olapLink = id => APP.olap + 'view.jsp?query=' + encodeURIComponent(id);

// ---------- navigasi tiga laman ----------
function renderNav(aktif) {
  const L = [['dashboard', 'Dashboard', 'index.html'], ['analysis', 'Analysis', 'analysis.html'], ['olap', 'OLAP view', APP.olap]];
  $('appnav').innerHTML =
    `<div class="navin"><a class="brand" href="index.html">${esc(APP.judul)}<small>${esc(APP.kelompok)}</small></a>
     <nav aria-label="Laman">${L.map(([k, t, h]) =>
       `<a href="${esc(h)}" ${k === aktif ? 'aria-current="page"' : ''}>${t}</a>`).join('')}</nav></div>`;
}

// ---------- chart: buat baru atau perbarui ----------
const charts = {};
if (typeof Chart !== 'undefined') {
  Chart.defaults.locale = 'id-ID';
  Chart.defaults.color = '#706B88';                       // teks sumbu dan legenda
  Chart.defaults.borderColor = 'rgba(38,34,64,.08)';      // garis kisi
}
// Isian gradasi di bawah garis 
function gradasi(hex) {
  return ctx => {
    const ch = ctx.chart, a = ch.chartArea;
    if (!a) return hex + '55';
    const g = ch.ctx.createLinearGradient(0, a.top, 0, a.bottom);
    g.addColorStop(0, hex + '66'); g.addColorStop(1, hex + '05');
    return g;
  };
}
function gambar(id, type, data, options) {
  if (typeof Chart === 'undefined') return;
  if (charts[id]) { charts[id].data = data; charts[id].update(); return; }   // update, jangan buat chart baru di canvas yang sama
  charts[id] = new Chart($(id), { type, data,
    options: Object.assign({ responsive: true, maintainAspectRatio: false }, options) });
}

function tampilkanError(el, e) {
  el.textContent = 'Data gagal dimuat: ' + e.message + '. Cek api/config.php dan koneksi database.';
  el.hidden = false;
}