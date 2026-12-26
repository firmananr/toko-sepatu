(() => {
  const $ = id => document.getElementById(id);
  const loginUrl = document.body.dataset.login;

  /* Akses admin tersembunyi: triple-click logo, atau Ctrl + Shift + L */
  document.querySelectorAll('[data-secret]').forEach(el => {
    let clicks = 0, timer;
    el.addEventListener('click', () => {
      clicks++; clearTimeout(timer); timer = setTimeout(() => (clicks = 0), 600);
      if (clicks >= 3) { clicks = 0; window.location.href = loginUrl; }
    });
  });
  document.addEventListener('keydown', e => {
    if (e.ctrlKey && e.shiftKey && e.key.toLowerCase() === 'l') { e.preventDefault(); window.location.href = loginUrl; }
  });

  /* Hero slider */
  const slides = [...document.querySelectorAll('.js-slide')], dots = [...document.querySelectorAll('.js-dot')];
  let cur = 0;
  const show = i => {
    if (!slides.length) return;
    cur = (i + slides.length) % slides.length;
    slides.forEach((s, k) => s.classList.toggle('on', k === cur));
    dots.forEach((d, k) => d.classList.toggle('on', k === cur));
  };
  dots.forEach((d, k) => d.addEventListener('click', () => show(k)));
  document.querySelector('.js-prev')?.addEventListener('click', () => show(cur - 1));
  document.querySelector('.js-next')?.addEventListener('click', () => show(cur + 1));

  /* Filter katalog: merk + kategori + pencarian */
  const cards = [...document.querySelectorAll('#grid .card')];
  const chips = [...document.querySelectorAll('.js-chip')];
  const cats = [...document.querySelectorAll('.js-cat')];
  const navSearch = $('navSearch'), empty = $('empty');
  let brand = 'all', cat = '';

  function apply() {
    const q = navSearch.value.trim().toLowerCase();
    let shown = 0;
    cards.forEach(c => {
      const ok = (brand === 'all' || c.dataset.brandId === brand) && (!cat || c.dataset.category === cat) && c.dataset.name.includes(q);
      c.style.display = ok ? '' : 'none';
      if (ok) shown++;
    });
    empty.style.display = shown ? 'none' : 'block';
    $('catReset').style.display = cat ? 'inline-flex' : 'none';
    $('catName').textContent = cat;
    cats.forEach(c => c.setAttribute('aria-pressed', String(c.dataset.category === cat)));
  }
  chips.forEach(ch => ch.addEventListener('click', () => {
    brand = ch.dataset.brand;
    chips.forEach(c => c.setAttribute('aria-pressed', String(c === ch)));
    apply();
  }));
  cats.forEach(c => c.addEventListener('click', () => {
    cat = cat === c.dataset.category ? '' : c.dataset.category;
    apply();
    if (cat) $('katalog').scrollIntoView({ behavior: 'smooth' });
  }));
  $('catReset').addEventListener('click', () => { cat = ''; apply(); });
  navSearch.addEventListener('input', () => { apply(); });
  navSearch.addEventListener('keydown', e => { if (e.key === 'Enter') $('katalog').scrollIntoView({ behavior: 'smooth' }); });

  /* Newsletter (contoh tampilan saja, belum menyimpan ke database) */
  $('newsForm').addEventListener('submit', e => { e.preventDefault(); e.target.style.display = 'none'; $('newsMsg').style.display = 'block'; });

  /* Modal detail (read-only) */
  const modal = $('detail');
  const close = () => modal.classList.remove('open');
  document.querySelectorAll('.js-detail').forEach(btn => btn.addEventListener('click', () => {
    const d = JSON.parse(btn.dataset.shoe);
    $('dImg').src = d.img; $('dImg').alt = d.brand + ' ' + d.model;
    $('dBrand').textContent = d.brand;
    $('dModel').textContent = d.model;
    $('dDesc').textContent = d.desc || 'Belum ada deskripsi.';
    $('dSize').textContent = d.size; $('dSku').textContent = d.sku; $('dPrice').textContent = d.price;
    $('dStatus').textContent = d.status + (d.cls === 'terbatas' ? ' (sisa ' + d.qty + ')' : '');
    $('dStatus').className = 'badge ' + d.cls;
    modal.classList.add('open');
  }));
  modal.addEventListener('click', e => { if (e.target === modal || e.target.classList.contains('js-close')) close(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
})();
