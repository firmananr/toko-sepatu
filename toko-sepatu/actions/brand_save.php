<?php
require __DIR__ . '/../config/init.php';
require_admin();
require_post();

$id = (int)($_POST['id'] ?? 0);
$name = trim((string)($_POST['brand_name'] ?? ''));
$country = trim((string)($_POST['country'] ?? ''));
if ($name === '') { flash('err', 'Nama merk wajib diisi.'); redirect('admin/dashboard.php'); }

try {
    if ($id > 0) {
        $pdo->prepare('UPDATE brands SET brand_name=?, country=? WHERE id=?')->execute([$name, $country ?: null, $id]);
        flash('ok', 'Merk diperbarui.');
    } else {
        $pdo->prepare('INSERT INTO brands (brand_name, country) VALUES (?,?)')->execute([$name, $country ?: null]);
        flash('ok', 'Merk ditambahkan.');
    }
} catch (PDOException $ex) {
    flash('err', $ex->getCode() === '23000' ? 'Nama merk sudah ada.' : 'Gagal menyimpan merk.');
}
redirect('admin/dashboard.php');
