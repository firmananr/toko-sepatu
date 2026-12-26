<?php
require __DIR__ . '/../config/init.php';
require_admin();
require_post();
try {
    $pdo->prepare('DELETE FROM brands WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
    flash('ok', 'Merk dihapus.');
} catch (PDOException $ex) {
    flash('err', 'Merk tidak bisa dihapus karena masih memiliki sepatu. Hapus atau pindahkan sepatunya dulu.');
}
redirect('admin/dashboard.php');
