<?php
require __DIR__ . '/../config/init.php';
require_admin();

$brands = $pdo->query('SELECT b.*, COUNT(s.id) AS n FROM brands b LEFT JOIN shoes s ON s.brand_id=b.id GROUP BY b.id ORDER BY b.brand_name')->fetchAll();
$shoes  = $pdo->query('SELECT s.*, b.brand_name FROM shoes s JOIN brands b ON b.id=s.brand_id ORDER BY b.brand_name, s.model_type')->fetchAll();
$logs   = $pdo->query("SELECT l.*, s.model_type, s.size, b.brand_name FROM stock_logs l JOIN shoes s ON s.id=l.shoe_id JOIN brands b ON b.id=s.brand_id ORDER BY l.id DESC LIMIT 15")->fetchAll();

$totalStock = array_sum(array_column($shoes, 'stock_qty'));
$low   = count(array_filter($shoes, fn($s) => (int)$s['stock_qty'] <= (int)$s['min_stock']));
$out   = count(array_filter($shoes, fn($s) => (int)$s['stock_qty'] <= 0));
$value = array_sum(array_map(fn($s) => $s['price'] * $s['stock_qty'], $shoes));
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$admin = $_SESSION['admin_name'] ?? 'admin';

$bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
$hari  = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$today = $hari[(int)date('w')] . ', ' . date('j') . ' ' . $bulan[(int)date('n') - 1] . ' ' . date('Y');
$fmtTime = fn(string $ts) => date('j', strtotime($ts)) . ' ' . $bulan[(int)date('n', strtotime($ts)) - 1] . ' · ' . date('H:i', strtotime($ts));

/** Ikon garis sederhana (SVG inline), gaya sama dengan ikon di landing page. */
function ic(string $name, int $size = 18): string {
    $p = [
        'grid'   => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'swap'   => '<path d="M7 4v16M7 4L3 8M7 4l4 4M17 20V4M17 20l-4-4M17 20l4-4"/>',
        'chart'  => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'shoe'   => '<path d="M2 16v-5l4-1 2 2c2 1 4 0 5-2l1-2 4 3c2 1 4 2 4 4v1H2z"/><path d="M2 19h20"/>',
        'tag'    => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.5"/>',
        'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'store'  => '<path d="M4 10v10h16V10"/><path d="M3 10l2-6h14l2 6c0 1.7-1.3 3-3 3s-3-1.3-3-3c0 1.7-1.3 3-3 3s-3-1.3-3-3c0 1.7-1.3 3-3 3s-3-1.3-3-3z"/>',
        'logout' => '<path d="M15 4h4v16h-4"/><path d="M10 8l-4 4 4 4M6 12h10"/>',
        'box'    => '<path d="M3 7l9-4 9 4v10l-9 4-9-4z"/><path d="M3 7l9 4 9-4M12 11v10"/>',
        'layers' => '<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/>',
        'alert'  => '<path d="M12 3l10 18H2z"/><path d="M12 10v4M12 17.5v.5"/>',
        'wallet' => '<rect x="3" y="6" width="18" height="14" rx="2"/><path d="M3 10h18M16 15h2"/>',
        'plus'   => '<path d="M12 5v14M5 12h14"/>',
        'search' => '<circle cx="11" cy="11" r="6"/><path d="M20 20l-4-4"/>',
        'edit'   => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13 7l4 4"/>',
        'trash'  => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'menu'   => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'x'      => '<path d="M6 6l12 12M18 6L6 18"/>',
    ][$name];
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard Inventori — Solehaus</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/admin.css">
</head>
<body class="adm" data-api-chart="<?= e(BASE_URL) ?>/api/chart_data.php" data-api-shoes="<?= e(BASE_URL) ?>/api/shoes_by_brand.php">

<div class="shell">
  <!-- ================= SIDEBAR ================= -->
  <aside class="side" id="side" aria-label="Navigasi admin">
    <div class="logo serif">
      <svg width="32" height="32" viewBox="0 0 32 32" fill="none" stroke="#EBCBA9" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M24 8c-2-3-9-3-11 1-2 5 4 6 7 8s2 7-3 7c-3 0-6-1-7-3"/></svg>
      <div>Solehaus<small>Inventori</small></div>
    </div>

    <nav>
      <div class="nav-lbl">Menu</div>
      <a href="#ringkasan" class="on"><?= ic('grid') ?> Ringkasan</a>
      <a href="#stok"><?= ic('swap') ?> Ubah stok</a>
      <a href="#grafik"><?= ic('chart') ?> Grafik</a>
      <a href="#sepatu"><?= ic('shoe') ?> Data sepatu <?php if ($low): ?><span class="count" title="Perlu restock"><?= $low ?></span><?php endif; ?></a>
      <a href="#merk"><?= ic('tag') ?> Merk</a>
      <a href="#riwayat"><?= ic('clock') ?> Riwayat stok</a>
    </nav>

    <div class="side-foot">
      <a class="store-link" href="<?= e(BASE_URL) ?>/index.php" target="_blank" rel="noopener"><?= ic('store') ?> Lihat toko <span style="margin-left:auto">↗</span></a>
      <div class="user">
        <div class="avatar"><?= e(mb_substr($admin, 0, 1)) ?></div>
        <div><b><?= e($admin) ?></b><span>Administrator</span></div>
        <form method="post" action="<?= e(BASE_URL) ?>/logout.php"><?= csrf_field() ?>
          <button class="icon-btn" title="Keluar" aria-label="Keluar"><?= ic('logout', 16) ?></button>
        </form>
      </div>
    </div>
  </aside>
  <div class="scrim js-scrim"></div>

  <div class="main">
    <!-- ================= TOPBAR ================= -->
    <header class="topbar">
      <button class="icon-btn menu-btn js-menu" type="button" aria-label="Buka menu" aria-controls="side"><?= ic('menu') ?></button>
      <div class="crumb">Admin / <b>Dashboard</b></div>
      <div class="grow"></div>
      <label class="search">
        <?= ic('search', 16) ?>
        <input id="tblSearch" type="search" placeholder="Cari sepatu, SKU…" aria-label="Cari di data sepatu">
      </label>
      <span class="clock"><?= e($today) ?></span>
    </header>

    <main class="content">
      <!-- Judul halaman -->
      <section class="page-head" id="ringkasan">
        <div>
          <div class="eyebrow">Dashboard inventori</div>
          <h1 class="serif">Selamat datang, <?= e($admin) ?></h1>
          <p><?= $low ? e("$low model perlu restock" . ($out ? ", $out di antaranya habis." : '.')) : 'Semua stok di atas batas minimum.' ?></p>
        </div>
        <div class="acts">
          <button class="btn btn-line js-brand-new" type="button"><?= ic('plus', 16) ?> Merk</button>
          <button class="btn js-shoe-new" type="button"><?= ic('plus', 16) ?> Tambah sepatu</button>
        </div>
      </section>

      <?php if ($flash): ?>
        <div class="flash <?= $flash['type'] === 'ok' ? 'ok' : 'err' ?>" role="status">
          <?= e($flash['msg']) ?>
          <button type="button" class="js-flash-close" aria-label="Tutup">×</button>
        </div>
      <?php endif; ?>

      <!-- KPI -->
      <section class="kpis" aria-label="Ringkasan angka">
        <div class="kpi"><div class="ic"><?= ic('box', 20) ?></div><p>Model sepatu</p><div class="val"><?= count($shoes) ?></div><div class="hint"><?= count($brands) ?> merk terdaftar</div></div>
        <div class="kpi"><div class="ic"><?= ic('layers', 20) ?></div><p>Total stok</p><div class="val"><?= number_format($totalStock, 0, ',', '.') ?></div><div class="hint">pasang di gudang</div></div>
        <div class="kpi <?= $low ? 'warn' : '' ?>"><div class="ic"><?= ic('alert', 20) ?></div><p>Perlu restock</p><div class="val"><?= $low ?></div><div class="hint"><?= $out ?> model habis</div></div>
        <div class="kpi"><div class="ic"><?= ic('wallet', 20) ?></div><p>Nilai inventori</p><div class="val" title="<?= e(rupiah($value)) ?>"><?= e(rupiah($value)) ?></div><div class="hint">harga jual × stok</div></div>
      </section>

      <!-- Ubah stok + grafik -->
      <section class="grid-3">
        <form class="panel" id="stok" method="post" action="<?= e(BASE_URL) ?>/actions/stock.php">
          <?= csrf_field() ?>
          <div class="panel-head"><div><h2 class="serif">Ubah stok</h2><p>Setiap perubahan tercatat di riwayat.</p></div></div>

          <div class="fgroup">
            <label class="lbl" for="sBrand">Merk</label>
            <select id="sBrand" class="field" required>
              <option value="">Pilih merk…</option>
              <?php foreach ($brands as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['brand_name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="fgroup">
            <label class="lbl" for="sShoe">Tipe / model</label>
            <select id="sShoe" name="shoe_id" class="field" required disabled><option value="">Pilih merk dulu</option></select>
            <p id="sInfo" class="info"></p>
          </div>
          <div class="fgroup">
            <span class="lbl" id="sTypeLbl">Jenis perubahan</span>
            <div class="seg" role="radiogroup" aria-labelledby="sTypeLbl">
              <input type="radio" name="type" id="tIn" value="IN" checked><label for="tIn" class="in">＋ Barang masuk</label>
              <input type="radio" name="type" id="tOut" value="OUT"><label for="tOut" class="out">− Barang keluar</label>
            </div>
          </div>
          <div class="frow">
            <div class="fgroup"><label class="lbl" for="sQty">Jumlah (pasang)</label><input id="sQty" name="quantity" type="number" min="1" value="1" class="field" required></div>
            <div class="fgroup"><label class="lbl" for="sNote">Catatan</label><input id="sNote" name="note" maxlength="255" class="field" placeholder="mis. Restock supplier"></div>
          </div>
          <button class="btn btn-block" style="margin-top:20px">Simpan perubahan stok</button>
        </form>

        <div class="panel" id="grafik">
          <div class="panel-head">
            <div><h2 class="serif">Grafik stok</h2><p>Diperbarui langsung dari database.</p></div>
            <div style="display:flex;align-items:center;gap:8px">
              <label class="lbl" for="chartBrand" style="margin:0">Merk</label>
              <select id="chartBrand" class="field auto">
                <option value="0">Semua merk</option>
                <?php foreach ($brands as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['brand_name']) ?></option><?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="charts">
            <div class="chart-card"><h3>Total stok per merk</h3><div class="chart-box"><canvas id="chBrand"></canvas></div></div>
            <div class="chart-card"><h3>Barang masuk vs keluar · 14 hari</h3><div class="chart-box"><canvas id="chTrend"></canvas></div></div>
            <div class="chart-card wide"><h3>Stok per tipe sepatu vs batas minimum</h3><div class="chart-box"><canvas id="chModel"></canvas></div></div>
          </div>
        </div>
      </section>

      <!-- Data sepatu -->
      <section class="panel" id="sepatu">
        <div class="panel-head">
          <div><h2 class="serif">Data sepatu</h2><p><span id="tblCount"><?= count($shoes) ?></span> dari <?= count($shoes) ?> model ditampilkan</p></div>
          <div class="toolbar" role="group" aria-label="Filter status stok">
            <button class="chip js-status" data-status="all" aria-pressed="true">Semua</button>
            <button class="chip js-status" data-status="tersedia" aria-pressed="false">Tersedia</button>
            <button class="chip js-status" data-status="terbatas" aria-pressed="false">Stok terbatas</button>
            <button class="chip js-status" data-status="habis" aria-pressed="false">Habis</button>
          </div>
        </div>
        <div class="table-wrap">
          <table class="tbl" id="shoeTable">
            <thead><tr><th>Sepatu</th><th>SKU</th><th>Ukuran</th><th class="num">Harga</th><th>Stok</th><th>Status</th><th class="acts"><span class="hidden">Aksi</span></th></tr></thead>
            <tbody>
            <?php foreach ($shoes as $s):
                [$lb, $cl] = stock_status((int)$s['stock_qty'], (int)$s['min_stock']);
                $pct = min(100, (int)round((int)$s['stock_qty'] / max(1, (int)$s['min_stock'] * 3) * 100)); ?>
              <tr data-status="<?= e($cl) ?>" data-q="<?= e(mb_strtolower($s['brand_name'] . ' ' . $s['model_type'] . ' ' . $s['sku'] . ' ' . $s['category'])) ?>">
                <td>
                  <div class="prod">
                    <img src="<?= e($s['image_url'] ?: PLACEHOLDER_IMG) ?>" alt="" width="48" height="48" loading="lazy"
                         onerror="this.onerror=null;this.src='<?= e(PLACEHOLDER_IMG) ?>'">
                    <div><b><?= e($s['model_type']) ?></b><span><?= e($s['brand_name']) ?> · <?= e($s['category']) ?></span></div>
                  </div>
                </td>
                <td class="mono"><?= e($s['sku']) ?></td>
                <td><?= e($s['size']) ?></td>
                <td class="num"><?= e(rupiah($s['price'])) ?></td>
                <td>
                  <div class="stockbar">
                    <b><?= (int)$s['stock_qty'] ?></b>
                    <span class="bar"><i class="<?= e($cl) ?>" style="width:<?= $pct ?>%"></i></span>
                    <small>min <?= (int)$s['min_stock'] ?></small>
                  </div>
                </td>
                <td><span class="badge <?= e($cl) ?>"><?= e($lb) ?></span></td>
                <td class="acts">
                  <button type="button" class="icon-btn js-shoe-edit" title="Edit" aria-label="Edit <?= e($s['model_type']) ?>"
                          data-shoe="<?= e(json_encode($s, JSON_UNESCAPED_UNICODE)) ?>"><?= ic('edit', 16) ?></button>
                  <form method="post" action="<?= e(BASE_URL) ?>/actions/shoe_delete.php" onsubmit="return confirm('Hapus sepatu ini beserta riwayat stoknya?')">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                    <button class="icon-btn danger" title="Hapus" aria-label="Hapus <?= e($s['model_type']) ?>"><?= ic('trash', 16) ?></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
              <tr class="empty-row <?= $shoes ? 'hidden' : '' ?>" id="tblEmpty"><td colspan="7">Tidak ada sepatu yang cocok dengan pencarian atau filter.</td></tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Merk + riwayat -->
      <section class="grid-2">
        <div class="panel" id="merk">
          <div class="panel-head">
            <div><h2 class="serif">Merk</h2><p><?= count($brands) ?> merk terdaftar</p></div>
            <button class="btn btn-sm btn-line js-brand-new" type="button"><?= ic('plus', 14) ?> Tambah merk</button>
          </div>
          <div class="table-wrap">
            <table class="tbl">
              <thead><tr><th>Merk</th><th>Negara</th><th class="num">Model</th><th class="acts"><span class="hidden">Aksi</span></th></tr></thead>
              <tbody>
              <?php foreach ($brands as $b): ?>
                <tr>
                  <td><b><?= e($b['brand_name']) ?></b></td>
                  <td class="muted"><?= e($b['country'] ?: '—') ?></td>
                  <td class="num"><?= (int)$b['n'] ?></td>
                  <td class="acts">
                    <button type="button" class="icon-btn js-brand-edit" title="Edit" aria-label="Edit <?= e($b['brand_name']) ?>"
                            data-brand="<?= e(json_encode($b, JSON_UNESCAPED_UNICODE)) ?>"><?= ic('edit', 16) ?></button>
                    <form method="post" action="<?= e(BASE_URL) ?>/actions/brand_delete.php" onsubmit="return confirm('Hapus merk ini?')">
                      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                      <button class="icon-btn danger" title="Hapus" aria-label="Hapus <?= e($b['brand_name']) ?>"><?= ic('trash', 16) ?></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$brands): ?><tr class="empty-row"><td colspan="4">Belum ada merk.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="panel" id="riwayat">
          <div class="panel-head"><div><h2 class="serif">Riwayat stok terbaru</h2><p>15 perubahan terakhir</p></div></div>
          <?php if ($logs): ?>
          <ul class="feed scroll">
            <?php foreach ($logs as $l): $in = $l['type'] === 'IN'; ?>
              <li>
                <span class="dir <?= $in ? 'in' : 'out' ?>" aria-hidden="true"><?= $in ? '↓' : '↑' ?></span>
                <div>
                  <b><?= e($l['brand_name'] . ' ' . $l['model_type']) ?> <span>· uk. <?= e($l['size']) ?></span></b>
                  <span><?= e($fmtTime($l['created_at'])) ?><?= $l['note'] ? ' · ' . e($l['note']) : '' ?></span>
                </div>
                <div class="q <?= $in ? 'in' : 'out' ?>"><?= $in ? '+' : '−' ?><?= (int)$l['quantity'] ?><small><?= $in ? 'Masuk' : 'Keluar' ?></small></div>
              </li>
            <?php endforeach; ?>
          </ul>
          <?php else: ?>
            <p class="muted" style="text-align:center;padding:32px 0;margin:0">Belum ada perubahan stok.</p>
          <?php endif; ?>
        </div>
      </section>
    </main>
  </div>
</div>

<!-- ================= MODAL SEPATU ================= -->
<div id="shoeModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="shoeTitle">
  <form class="modal-box" method="post" enctype="multipart/form-data" action="<?= e(BASE_URL) ?>/actions/shoe_save.php">
    <?= csrf_field() ?><input type="hidden" name="id" id="fId" value="0">
    <div class="modal-head">
      <div><div class="eyebrow">Katalog</div><h3 id="shoeTitle" class="serif">Tambah sepatu</h3></div>
      <button type="button" class="icon-btn js-close" aria-label="Tutup"><?= ic('x', 16) ?></button>
    </div>
    <div class="fgrid">
      <div><label class="lbl" for="fBrand">Merk</label>
        <select id="fBrand" name="brand_id" class="field" required>
          <?php foreach ($brands as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['brand_name']) ?></option><?php endforeach; ?>
        </select></div>
      <div><label class="lbl" for="fModel">Tipe / model</label><input id="fModel" name="model_type" class="field" required maxlength="120"></div>
      <div><label class="lbl" for="fCat">Kategori</label>
        <select id="fCat" name="category" class="field"><?php foreach (CATEGORIES as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></div>
      <div><label class="lbl" for="fSku">SKU</label><input id="fSku" name="sku" class="field" required maxlength="40"></div>
      <div><label class="lbl" for="fSize">Ukuran</label><input id="fSize" name="size" class="field" required maxlength="20"></div>
      <div><label class="lbl" for="fPrice">Harga (Rp)</label><input id="fPrice" name="price" type="number" min="0" class="field" required></div>
      <div><label class="lbl" for="fMin">Batas stok minimum</label><input id="fMin" name="min_stock" type="number" min="0" value="5" class="field"></div>
      <div id="fStockWrap"><label class="lbl" for="fStock">Stok awal</label><input id="fStock" name="stock_qty" type="number" min="0" value="0" class="field"></div>
      <p id="fStockNote" class="note hidden">Stok diubah lewat panel “Ubah stok” agar tercatat di riwayat.</p>
      <div class="full"><label class="lbl" for="fImg">URL gambar</label><input id="fImg" name="image_url" class="field" placeholder="https://images.unsplash.com/…"></div>
      <div class="full"><label class="lbl" for="fFile">…atau unggah gambar (JPG/PNG/WebP, maks 2 MB)</label><input id="fFile" name="image_file" type="file" accept="image/jpeg,image/png,image/webp" class="field"></div>
      <div class="full"><label class="lbl" for="fDesc">Deskripsi</label><textarea id="fDesc" name="description" rows="3" class="field"></textarea></div>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-line js-close">Batal</button><button class="btn">Simpan</button></div>
  </form>
</div>

<!-- ================= MODAL MERK ================= -->
<div id="brandModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="brandTitle">
  <form class="modal-box sm" method="post" action="<?= e(BASE_URL) ?>/actions/brand_save.php">
    <?= csrf_field() ?><input type="hidden" name="id" id="bId" value="0">
    <div class="modal-head">
      <div><div class="eyebrow">Merk</div><h3 id="brandTitle" class="serif">Tambah merk</h3></div>
      <button type="button" class="icon-btn js-close" aria-label="Tutup"><?= ic('x', 16) ?></button>
    </div>
    <div class="fgroup"><label class="lbl" for="bName">Nama merk</label><input id="bName" name="brand_name" class="field" required maxlength="80"></div>
    <div class="fgroup"><label class="lbl" for="bCountry">Negara asal</label><input id="bCountry" name="country" class="field" maxlength="60"></div>
    <div class="modal-foot"><button type="button" class="btn btn-line js-close">Batal</button><button class="btn">Simpan</button></div>
  </form>
</div>

<script src="<?= e(BASE_URL) ?>/assets/js/admin.js"></script>
</body>
</html>
