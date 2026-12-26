(() => {
  const $ = id => document.getElementById(id);
  const apiChart = document.body.dataset.apiChart;
  const apiShoes = document.body.dataset.apiShoes;

  /* ---------- Sidebar (mobile) + menu aktif ---------- */
  const side = $('side');
  const toggleSide = open => side.classList.toggle('open', open);
  document.querySelector('.js-menu')?.addEventListener('click', () => toggleSide(true));
  document.querySelector('.js-scrim')?.addEventListener('click', () => toggleSide(false));
  const navLinks = [...side.querySelectorAll('nav a')];
  navLinks.forEach(a => a.addEventListener('click', () => toggleSide(false)));
  const setActive = id => navLinks.forEach(a => a.classList.toggle('on', a.getAttribute('href') === '#' + id));
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver(entries => {
      entries.forEach(en => { if (en.isIntersecting) setActive(en.target.id); });
    }, { rootMargin: '-35% 0px -60% 0px' });
    navLinks.forEach(a => { const t = document.querySelector(a.getAttribute('href')); if (t) io.observe(t); });
  }

  /* ---------- Flash ---------- */
  document.querySelector('.js-flash-close')?.addEventListener('click', e => e.currentTarget.parentElement.remove());

  /* ---------- Dependent dropdown: Merk -> Tipe ---------- */
  const sBrand = $('sBrand'), sShoe = $('sShoe'), sInfo = $('sInfo');
  sBrand.addEventListener('change', async () => {
    sShoe.innerHTML = '';
    sInfo.textContent = '';
    if (!sBrand.value) {
      sShoe.add(new Option('Pilih merk dulu', '')); sShoe.disabled = true; return;
    }
    try {
      const res = await fetch(`${apiShoes}?brand_id=${encodeURIComponent(sBrand.value)}`);
      const list = await res.json();
      sShoe.add(new Option('Pilih tipe sepatu…', ''));
      list.forEach(s => {
        const o = new Option(`${s.model_type} — ukuran ${s.size}`, s.id);
        o.dataset.stock = s.stock_qty;
        sShoe.add(o);
      });
      sShoe.disabled = false;
    } catch { sInfo.textContent = 'Gagal memuat daftar tipe. Muat ulang halaman.'; }
  });
  sShoe.addEventListener('change', () => {
    const o = sShoe.selectedOptions[0];
    sInfo.textContent = o && o.dataset.stock !== undefined ? `Stok saat ini: ${o.dataset.stock} pasang` : '';
  });

  /* ---------- Filter tabel sepatu: pencarian + status ---------- */
  const rows = [...document.querySelectorAll('#shoeTable tbody tr[data-q]')];
  const chips = [...document.querySelectorAll('.js-status')];
  const search = $('tblSearch');
  let status = 'all';
  function filterTable() {
    const q = search.value.trim().toLowerCase();
    let shown = 0;
    rows.forEach(r => {
      const ok = (status === 'all' || r.dataset.status === status) && (!q || r.dataset.q.includes(q));
      r.classList.toggle('hidden', !ok);
      if (ok) shown++;
    });
    $('tblCount').textContent = shown;
    $('tblEmpty').classList.toggle('hidden', shown > 0);
  }
  chips.forEach(c => c.addEventListener('click', () => {
    status = c.dataset.status;
    chips.forEach(x => x.setAttribute('aria-pressed', String(x === c)));
    filterTable();
  }));
  search.addEventListener('input', () => {
    filterTable();
    if (search.value && window.scrollY < $('sepatu').offsetTop - 200) $('sepatu').scrollIntoView({ behavior: 'smooth' });
  });

  /* ---------- Chart.js (tema gelap, senada landing) ----------
     Dibungkus agar tombol & modal tetap jalan walau CDN Chart.js gagal dimuat. */
  if (window.Chart) initCharts();
  else document.querySelectorAll('.chart-box').forEach(b => { b.innerHTML = '<p class="muted" style="margin:0;padding-top:90px;text-align:center;font-size:.85rem">Grafik tidak dapat dimuat. Periksa koneksi internet.</p>'; });

  function initCharts() {
  const C ={ text: '#d6cfc7', muted: '#a8a29b', grid: 'rgba(255,255,255,.07)', accent: '#EBCBA9', card: '#24201d',
              green: '#7FD1A0', red: '#F08A76' };
  const palette = ['#EBCBA9', '#C9A27E', '#F4EFE9', '#8C7B6B', '#D98C6A', '#7FD1A0', '#5E544B', '#B8B0A6'];
  Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
  Chart.defaults.font.size = 12;
  Chart.defaults.color = C.muted;
  Chart.defaults.borderColor = C.grid;
  Chart.defaults.plugins.legend.labels.usePointStyle = true;
  Chart.defaults.plugins.legend.labels.boxWidth = 8;
  Chart.defaults.plugins.legend.labels.color = C.text;
  Object.assign(Chart.defaults.plugins.tooltip, {
    backgroundColor: '#100e0d', borderColor: 'rgba(255,255,255,.16)', borderWidth: 1,
    titleColor: '#F4EFE9', bodyColor: C.text, padding: 10, cornerRadius: 8
  });
  let chBrand, chModel, chTrend;
  const base = { responsive: true, maintainAspectRatio: false };
  const axis = { grid: { color: C.grid }, border: { display: false } };

  function upsert(chart, ctx, config) {
    if (chart) { chart.data = config.data; chart.update(); return chart; }
    return new Chart(ctx, config);
  }

  async function loadCharts() {
    const brandId = $('chartBrand').value;
    let d;
    try { d = await (await fetch(`${apiChart}?brand_id=${encodeURIComponent(brandId)}`)).json(); }
    catch { return; }

    chBrand = upsert(chBrand, $('chBrand'), {
      type: 'doughnut',
      data: { labels: d.brands.map(b => b.label),
              datasets: [{ data: d.brands.map(b => b.stock), backgroundColor: palette, borderColor: C.card, borderWidth: 3, hoverOffset: 6 }] },
      options: { ...base, cutout: '68%', plugins: { legend: { position: 'bottom' } } }
    });

    const trendCtx = $('chTrend').getContext('2d');
    const fade = (hex) => { const g = trendCtx.createLinearGradient(0, 0, 0, 230); g.addColorStop(0, hex + '40'); g.addColorStop(1, hex + '00'); return g; };
    chTrend = upsert(chTrend, $('chTrend'), {
      type: 'line',
      data: { labels: d.trend.labels, datasets: [
        { label: 'Masuk', data: d.trend.in, borderColor: C.green, backgroundColor: fade(C.green), fill: true, tension: .35, pointRadius: 0, pointHoverRadius: 4, borderWidth: 2 },
        { label: 'Keluar', data: d.trend.out, borderColor: C.red, backgroundColor: fade(C.red), fill: true, tension: .35, pointRadius: 0, pointHoverRadius: 4, borderWidth: 2 } ] },
      options: { ...base, interaction: { mode: 'index', intersect: false },
                 scales: { y: { ...axis, beginAtZero: true, ticks: { precision: 0 } }, x: { ...axis, grid: { display: false } } },
                 plugins: { legend: { position: 'bottom' } } }
    });

    chModel = upsert(chModel, $('chModel'), {
      type: 'bar',
      data: { labels: d.models.map(m => m.label), datasets: [
        { label: 'Stok', data: d.models.map(m => m.stock), backgroundColor: C.accent, borderRadius: 6, maxBarThickness: 28 },
        { label: 'Batas minimum', data: d.models.map(m => m.min), backgroundColor: 'rgba(255,255,255,.16)', borderRadius: 6, maxBarThickness: 28 } ] },
      options: { ...base, interaction: { mode: 'index', intersect: false },
                 scales: { y: { ...axis, beginAtZero: true, ticks: { precision: 0 } },
                           x: { ...axis, grid: { display: false }, ticks: { maxRotation: 60, minRotation: 30 } } },
                 plugins: { legend: { position: 'bottom' } } }
    });
  }
  $('chartBrand').addEventListener('change', loadCharts);
  loadCharts();
  }

  /* ---------- Modal ---------- */
  const shoeModal = $('shoeModal'), brandModal = $('brandModal');
  const open = m => { m.classList.add('open'); setTimeout(() => m.querySelector('input:not([type=hidden]),select')?.focus(), 50); };
  const closeAll = () => document.querySelectorAll('.modal').forEach(m => m.classList.remove('open'));
  document.querySelectorAll('.modal').forEach(m => m.addEventListener('click', e => {
    if (e.target === m || e.target.closest('.js-close')) closeAll();
  }));
  document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeAll(); toggleSide(false); } });

  function fillShoe(s) {
    const isNew = !s;
    $('shoeTitle').textContent = isNew ? 'Tambah sepatu' : 'Edit sepatu';
    $('fId').value = isNew ? 0 : s.id;
    $('fBrand').selectedIndex = 0;
    if (!isNew) $('fBrand').value = s.brand_id;
    $('fModel').value = isNew ? '' : s.model_type;
    $('fCat').value = isNew ? 'Sneakers' : (s.category || 'Sneakers');
    $('fSku').value = isNew ? '' : s.sku;
    $('fSize').value = isNew ? '' : s.size;
    $('fPrice').value = isNew ? '' : s.price;
    $('fMin').value = isNew ? 5 : s.min_stock;
    $('fStock').value = 0;
    $('fImg').value = isNew ? '' : (s.image_url || '');
    $('fFile').value = '';
    $('fDesc').value = isNew ? '' : (s.description || '');
    $('fStockWrap').classList.toggle('hidden', !isNew);
    $('fStockNote').classList.toggle('hidden', isNew);
    open(shoeModal);
  }
  document.querySelectorAll('.js-shoe-new').forEach(b => b.addEventListener('click', () => fillShoe(null)));
  document.querySelectorAll('.js-shoe-edit').forEach(b => b.addEventListener('click', () => fillShoe(JSON.parse(b.dataset.shoe))));

  function fillBrand(b) {
    $('brandTitle').textContent = b ? 'Edit merk' : 'Tambah merk';
    $('bId').value = b ? b.id : 0;
    $('bName').value = b ? b.brand_name : '';
    $('bCountry').value = b ? (b.country || '') : '';
    open(brandModal);
  }
  document.querySelectorAll('.js-brand-new').forEach(b => b.addEventListener('click', () => fillBrand(null)));
  document.querySelectorAll('.js-brand-edit').forEach(b => b.addEventListener('click', () => fillBrand(JSON.parse(b.dataset.brand))));
})();
