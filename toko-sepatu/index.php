<?php
require __DIR__ . '/config/init.php';

$storeName = 'Solehaus'; // ganti nama toko di sini

/* =====================================================================
   GAMBAR KATEGORI ("Find Your Perfect Pair")
   Ganti URL di bawah dengan foto Anda sendiri (taruh file di assets/img/
   lalu tulis 'assets/img/nama.png'). Saran: foto produk tunggal, sudut
   3/4, latar polos abu terang, rasio ±5:4.
   ===================================================================== */
$categoryImages = [
    // Sneakers : sneakers low-top hitam-putih (gaya Nike Dunk/Jordan), latar abu terang
    'Sneakers'  => 'https://images.unsplash.com/photo-1549298916-b41d501d3772?auto=format&fit=crop&w=500&q=80',
    // Running  : sepatu lari hitam dengan strip putih, sol tebal
    'Running'   => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=500&q=80',
    // Formal   : sepatu kulit hitam model oxford/derby, mengilap
    'Formal'    => 'https://images.unsplash.com/photo-1614252369475-531eba835eb1?auto=format&fit=crop&w=500&q=80',
    // Boots    : boots kulit cokelat/tan dengan tali, sol tebal
    'Boots'     => 'https://images.unsplash.com/photo-1520639888713-7851133b1ed0?auto=format&fit=crop&w=500&q=80',
    // Sandals  : sandal slide hitam polos
    'Sandals'   => 'https://images.unsplash.com/photo-1603487742131-4160ec999306?auto=format&fit=crop&w=500&q=80',
    // Lifestyle: sneakers kanvas putih high-top (gaya Converse)
    'Lifestyle' => 'https://images.unsplash.com/photo-1525966222134-fcfa99b8ae77?auto=format&fit=crop&w=500&q=80',
];
/* GAMBAR BANNER PROMO ("Get 20% Off") — foto kaki memakai sneakers hitam-putih di tangga beton,
   crop dari pinggang ke bawah, sisi kiri terang & kanan gelap agar teks terbaca. Rasio ±16:9. */
$promoImage = 'https://images.unsplash.com/photo-1600185365926-3a2ce3cdb9eb?auto=format&fit=crop&w=900&q=80';

$brands = $pdo->query(
    'SELECT b.id, b.brand_name FROM brands b JOIN shoes s ON s.brand_id = b.id GROUP BY b.id, b.brand_name ORDER BY b.brand_name'
)->fetchAll();
$shoes = $pdo->query(
    'SELECT s.*, b.brand_name FROM shoes s JOIN brands b ON b.id = s.brand_id ORDER BY s.id DESC'
)->fetchAll();
// Terlaris = jumlah barang keluar (OUT) terbanyak di stock_logs
$best = $pdo->query(
    "SELECT s.*, b.brand_name, COALESCE(SUM(CASE WHEN l.type='OUT' THEN l.quantity END),0) AS sold
     FROM shoes s JOIN brands b ON b.id = s.brand_id LEFT JOIN stock_logs l ON l.shoe_id = s.id
     GROUP BY s.id, b.brand_name ORDER BY sold DESC, s.id DESC LIMIT 4"
)->fetchAll();
$catCount = $pdo->query('SELECT category, COUNT(*) n FROM shoes GROUP BY category')->fetchAll(PDO::FETCH_KEY_PAIR);
$heroShoes = array_slice(array_values(array_filter($shoes, fn($s) => (int)$s['stock_qty'] > 0)), 0, 3);

function svg_icon(string $name): string {
    $p = [
        'truck'  => '<path d="M3 6h11v10H3zM14 9h4l3 3v4h-7z"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
        'help'   => '<path d="M4 14v-2a8 8 0 0116 0v2"/><rect x="3" y="14" width="4" height="6" rx="1.5"/><rect x="17" y="14" width="4" height="6" rx="1.5"/>',
        'return' => '<path d="M20 12a8 8 0 10-3 6.2"/><path d="M20 5v5h-5"/>',
        'search' => '<circle cx="11" cy="11" r="6"/><path d="M20 20l-4-4"/>',
    ][$name];
    return '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/** Kartu produk (putih). $sold = tampilkan "Terjual N" bila diisi. */
function shoe_card(array $s, bool $showSold = false): void {
    [$label, $cls] = stock_status((int)$s['stock_qty'], (int)$s['min_stock']);
    $img = $s['image_url'] ?: PLACEHOLDER_IMG;
    $data = ['brand' => $s['brand_name'], 'model' => $s['model_type'], 'sku' => $s['sku'], 'size' => $s['size'],
        'price' => rupiah($s['price']), 'img' => $img, 'desc' => $s['description'],
        'status' => $label, 'cls' => $cls, 'qty' => (int)$s['stock_qty']];
    ?>
    <button type="button" class="card js-detail" data-brand-id="<?= (int)$s['brand_id'] ?>" data-category="<?= e($s['category']) ?>"
            data-name="<?= e(mb_strtolower($s['brand_name'] . ' ' . $s['model_type'] . ' ' . $s['category'])) ?>"
            data-shoe="<?= e(json_encode($data, JSON_UNESCAPED_UNICODE)) ?>">
        <span class="im">
            <!-- GAMBAR PRODUK: diambil dari kolom shoes.image_url (diatur di Dashboard Admin).
                 Saran: foto 1 sepatu, sudut samping/3-4, latar putih atau abu terang, rasio 4:3. -->
            <img src="<?= e($img) ?>" alt="<?= e($s['brand_name'] . ' ' . $s['model_type']) ?>" loading="lazy"
                 onerror="this.onerror=null;this.src='<?= e(PLACEHOLDER_IMG) ?>'">
        </span>
        <span class="bd">
            <span class="meta"><?= e($s['brand_name']) ?> · Ukuran <?= e($s['size']) ?></span>
            <span class="nm" style="display:block"><?= e($s['model_type']) ?></span>
            <span class="row">
                <span class="pr"><?= e(rupiah($s['price'])) ?></span>
                <?php if ($showSold): ?><span class="meta">Terjual <?= (int)$s['sold'] ?></span><?php endif; ?>
                <span class="badge <?= e($cls) ?>"><?= e($label) ?></span>
            </span>
        </span>
    </button>
    <?php
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($storeName) ?> — Sepatu Premium</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/landing.css">
</head>
<body class="lp" id="top" data-login="<?= e(BASE_URL) ?>/login.php">

<!-- ================= NAVBAR ================= -->
<header class="nav">
  <div class="wrap">
    <!-- LOGO: ikon "S" bergaya kuas + nama toko. Triple-click di sini = akses admin tersembunyi.
         Ganti SVG ini dengan <img src="assets/img/logo.png"> bila punya logo sendiri (tinggi ±36px, transparan). -->
    <div class="logo serif" data-secret title="<?= e($storeName) ?>">
      <svg width="34" height="34" viewBox="0 0 32 32" fill="none" stroke="#EBCBA9" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M24 8c-2-3-9-3-11 1-2 5 4 6 7 8s2 7-3 7c-3 0-6-1-7-3"/></svg>
      <?= e($storeName) ?>
    </div>
    <ul>
      <li><a href="#top" class="on">Beranda</a></li>
      <li><a href="#kategori">Kategori</a></li>
      <li><a href="#unggulan">Terlaris</a></li>
      <li><a href="#katalog">Katalog</a></li>
      <li><a href="#kontak">Kontak</a></li>
    </ul>
    <label class="search">
      <input id="navSearch" type="search" placeholder="Cari sepatu…" aria-label="Cari sepatu">
      <span style="color:var(--muted)"><?= svg_icon('search') ?></span>
    </label>
  </div>
</header>

<main>
<!-- ================= HERO SLIDER ================= -->
<section class="hero" aria-label="Sorotan koleksi">
  <div class="wrap">
    <div>
      <div class="eyebrow">Tampil beda setiap langkah</div>
      <h1 class="serif">Sepatu Premium untuk Versi Terbaik Anda</h1>
      <p class="sub">Temukan perpaduan nyaman, gaya, dan kualitas di setiap langkah. Stok selalu diperbarui langsung.</p>
      <a href="#katalog" class="btn-accent">Lihat Koleksi <span aria-hidden="true">→</span></a>
      <div class="ctrl">
        <?php foreach ($heroShoes as $i => $_): ?>
          <button class="dot js-dot <?= $i === 0 ? 'on' : '' ?>" aria-label="Slide <?= $i + 1 ?>"></button>
        <?php endforeach; ?>
        <button class="arrow js-prev" aria-label="Sebelumnya">←</button>
        <button class="arrow js-next" aria-label="Berikutnya">→</button>
      </div>
    </div>

    <div class="slides">
      <?php foreach ($heroShoes as $i => $h): ?>
      <div class="slide js-slide <?= $i === 0 ? 'on' : '' ?>">
        <!-- GAMBAR HERO (slide <?= $i + 1 ?>): 3 sepatu terbaru yang stoknya ada, dari shoes.image_url.
             Gambar ideal: sneakers low-top hitam-putih close-up, miring ke kanan, di atas blok beton,
             latar gelap bertekstur, ukuran ±1200×800. -->
        <img src="<?= e($h['image_url'] ?: PLACEHOLDER_IMG) ?>" alt="<?= e($h['brand_name'] . ' ' . $h['model_type']) ?>"
             onerror="this.onerror=null;this.src='<?= e(PLACEHOLDER_IMG) ?>'">
        <div class="tag"><?= e($h['brand_name'] . ' ' . $h['model_type']) ?> · <?= e(rupiah($h['price'])) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================= STRIP KEUNGGULAN ================= -->
<section class="features" aria-label="Keunggulan toko">
  <div class="wrap">
    <!-- IKON: SVG inline (truk, perisai, headset, panah putar) — tidak perlu file gambar -->
    <div class="feat"><?= svg_icon('truck') ?><div><b>Gratis Ongkir</b><span>Pembelian di atas Rp1.000.000</span></div></div>
    <div class="feat"><?= svg_icon('shield') ?><div><b>Pembayaran Aman</b><span>Data Anda terlindungi</span></div></div>
    <div class="feat"><?= svg_icon('help') ?><div><b>Bantuan 24/7</b><span>Kami siap membantu</span></div></div>
    <div class="feat"><?= svg_icon('return') ?><div><b>Retur Mudah</b><span>Dalam 14 hari</span></div></div>
  </div>
</section>

<!-- ================= KATEGORI (area terang) ================= -->
<section class="cats" id="kategori" style="scroll-margin-top:72px">
  <div class="wrap">
    <div class="eyebrow center">Belanja per kategori</div>
    <h2 class="serif">Temukan Pasangan Sempurna</h2>
    <div class="cat-grid">
      <?php foreach (CATEGORIES as $c): $n = (int)($catCount[$c] ?? 0); ?>
      <button type="button" class="cat js-cat" data-category="<?= e($c) ?>" aria-pressed="false">
        <!-- GAMBAR KATEGORI "<?= e($c) ?>": URL diatur di array $categoryImages bagian atas file ini -->
        <img src="<?= e($categoryImages[$c]) ?>" alt="Kategori <?= e($c) ?>" loading="lazy"
             onerror="this.onerror=null;this.src='<?= e(PLACEHOLDER_IMG) ?>'">
        <span><?= e($c) ?> <small><?= $n ?></small></span>
      </button>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================= TERLARIS (area gelap) ================= -->
<section class="sec" id="unggulan" style="scroll-margin-top:72px">
  <div class="wrap">
    <div class="sec-head">
      <div><div class="eyebrow">Paling banyak terjual</div><h2 class="serif">Pilihan Terlaris Kami</h2></div>
      <a href="#katalog" class="btn-line">Semua Produk →</a>
    </div>
    <div class="grid4">
      <?php foreach ($best as $s) shoe_card($s, true); ?>
    </div>
  </div>
</section>

<!-- ================= BANNER PROMO ================= -->
<section class="wrap" aria-label="Penawaran khusus">
  <div class="promo">
    <!-- GAMBAR PROMO: URL di variabel $promoImage (atas file). Foto kaki memakai sneakers di tangga beton. -->
    <img src="<?= e($promoImage) ?>" alt="Model memakai sneakers" loading="lazy" onerror="this.onerror=null;this.src='<?= e(PLACEHOLDER_IMG) ?>'">
    <div class="tx">
      <div class="eyebrow">Penawaran khusus</div>
      <h2 class="serif">Diskon 20%</h2>
      <p style="margin:0;color:#d6cfc7">Hanya bulan ini. Jangan sampai terlewat!</p>
    </div>
    <a href="#katalog" class="btn-accent cta">Belanja Sekarang →</a>
  </div>
</section>

<!-- ================= KATALOG LENGKAP + FILTER ================= -->
<section class="sec" id="katalog" style="scroll-margin-top:72px">
  <div class="wrap">
    <div class="sec-head"><div><div class="eyebrow">Katalog</div><h2 class="serif">Semua Sepatu</h2></div></div>
    <div class="filters" role="group" aria-label="Filter merk">
      <button class="chip js-chip" data-brand="all" aria-pressed="true">Semua merk</button>
      <?php foreach ($brands as $b): ?>
        <button class="chip js-chip" data-brand="<?= (int)$b['id'] ?>" aria-pressed="false"><?= e($b['brand_name']) ?></button>
      <?php endforeach; ?>
      <button id="catReset" class="btn-line" type="button">Kategori: <span id="catName"></span> ✕</button>
    </div>
    <div id="grid" class="grid4">
      <?php foreach ($shoes as $s) shoe_card($s); ?>
    </div>
    <p id="empty" class="empty">Belum ada sepatu yang cocok. Coba merk atau kategori lain, atau hapus kata pencarian.</p>
  </div>
</section>
</main>

<!-- ================= FOOTER ================= -->
<footer class="foot" id="kontak">
  <div class="wrap">
    <div class="top">
      <div>
        <div class="logo serif" data-secret><?= e($storeName) ?></div>
        <p>Berjalan nyaman, hidup berani.</p>
      </div>
      <div>
        <h4>Berlangganan Newsletter</h4>
        <p>Dapatkan kabar terbaru dan penawaran eksklusif.</p>
        <form class="news" id="newsForm">
          <input type="email" placeholder="Masukkan email Anda" aria-label="Email" required>
          <button class="btn-accent">Berlangganan</button>
        </form>
        <p id="newsMsg" style="display:none;color:var(--accent)">Terima kasih, email Anda sudah tercatat.</p>
      </div>
      <div><h4>Tautan</h4><ul><li><a href="#top">Beranda</a></li><li><a href="#katalog">Katalog</a></li><li><a href="#kategori">Kategori</a></li><li><a href="#kontak">Kontak</a></li></ul></div>
      <div><h4>Layanan Pelanggan</h4><ul><li>FAQ</li><li>Info pengiriman</li><li>Retur</li><li>Syarat &amp; ketentuan</li></ul></div>
    </div>
    <div class="bot">
      <span>© <?= date('Y') ?> <?= e($storeName) ?>. Hak cipta dilindungi.</span>
      <!-- IKON PEMBAYARAN: teks sederhana; ganti dengan logo resmi (PNG/SVG) bila diperlukan -->
      <span>VISA · Mastercard · Transfer Bank · QRIS</span>
    </div>
  </div>
</footer>

<!-- ================= MODAL DETAIL (read-only) ================= -->
<div id="detail" class="modal" role="dialog" aria-modal="true" aria-labelledby="dModel">
  <div class="modal-box">
    <!-- GAMBAR DETAIL: diisi JavaScript dari data sepatu yang diklik -->
    <img id="dImg" alt="">
    <div style="display:flex;justify-content:space-between;gap:12px;align-items:start">
      <div><p id="dBrand" style="margin:0;color:var(--muted);font-size:.85rem"></p><h3 id="dModel" class="serif" style="margin:2px 0 0;font-size:1.8rem"></h3></div>
      <span id="dStatus" class="badge"></span>
    </div>
    <p id="dDesc" style="color:#d6cfc7;line-height:1.6"></p>
    <dl><div><dt>Ukuran</dt><dd id="dSize"></dd></div><div><dt>SKU</dt><dd id="dSku"></dd></div><div><dt>Harga</dt><dd id="dPrice"></dd></div></dl>
    <button type="button" class="btn-line js-close">Tutup</button>
  </div>
</div>

<script src="<?= e(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
