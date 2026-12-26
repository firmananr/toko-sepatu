<?php
require __DIR__ . '/../config/init.php';
require_admin();
require_post();

$id    = (int)($_POST['id'] ?? 0);
$sku   = trim((string)($_POST['sku'] ?? ''));
$brand = (int)($_POST['brand_id'] ?? 0);
$model = trim((string)($_POST['model_type'] ?? ''));
$cat   = in_array($_POST['category'] ?? '', CATEGORIES, true) ? $_POST['category'] : 'Sneakers';
$size  = trim((string)($_POST['size'] ?? ''));
$price = (int)($_POST['price'] ?? 0);
$stock = max(0, (int)($_POST['stock_qty'] ?? 0));
$min   = max(0, (int)($_POST['min_stock'] ?? 5));
$img   = trim((string)($_POST['image_url'] ?? ''));
$desc  = trim((string)($_POST['description'] ?? ''));

if ($sku === '' || $brand < 1 || $model === '' || $size === '' || $price < 0) {
    flash('err', 'SKU, merk, model, ukuran, dan harga wajib diisi dengan benar.');
    redirect('admin/dashboard.php');
}

// Upload gambar (opsional) — menggantikan URL bila ada
$f = $_FILES['image_file'] ?? null;
if ($f && $f['error'] === UPLOAD_ERR_OK) {
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($allowed[$mime]) || $f['size'] > 2 * 1024 * 1024) {
        flash('err', 'Gambar harus JPG/PNG/WebP dan maksimal 2 MB.');
        redirect('admin/dashboard.php');
    }
    $name = bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/../assets/uploads/' . $name)) {
        flash('err', 'Gagal menyimpan gambar. Periksa izin folder assets/uploads.');
        redirect('admin/dashboard.php');
    }
    $img = BASE_URL . '/assets/uploads/' . $name;
} elseif ($img !== '' && !filter_var($img, FILTER_VALIDATE_URL) && $img[0] !== '/') {
    flash('err', 'URL gambar tidak valid.');
    redirect('admin/dashboard.php');
} elseif ($img !== '' && preg_match('#^(javascript|data):#i', $img)) {
    flash('err', 'URL gambar tidak valid.');
    redirect('admin/dashboard.php');
}

try {
    if ($id > 0) {
        // stok tidak diubah di sini — gunakan Manajemen Stok agar tercatat di log
        $pdo->prepare('UPDATE shoes SET sku=?, brand_id=?, model_type=?, category=?, size=?, price=?, min_stock=?, image_url=?, description=? WHERE id=?')
            ->execute([$sku, $brand, $model, $cat, $size, $price, $min, $img ?: null, $desc, $id]);
        flash('ok', 'Data sepatu diperbarui.');
    } else {
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO shoes (sku, brand_id, model_type, category, size, price, stock_qty, min_stock, image_url, description) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute([$sku, $brand, $model, $cat, $size, $price, $stock, $min, $img ?: null, $desc]);
        $newId = (int)$pdo->lastInsertId();
        if ($stock > 0) {
            $pdo->prepare("INSERT INTO stock_logs (shoe_id, type, quantity, note) VALUES (?, 'IN', ?, 'Stok awal')")->execute([$newId, $stock]);
        }
        $pdo->commit();
        flash('ok', 'Sepatu baru ditambahkan.');
    }
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('err', $ex->getCode() === '23000' ? 'SKU sudah dipakai sepatu lain.' : 'Gagal menyimpan data sepatu.');
}
redirect('admin/dashboard.php');
