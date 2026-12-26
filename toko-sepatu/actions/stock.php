<?php
require __DIR__ . '/../config/init.php';
require_admin();
require_post();

$shoeId = (int)($_POST['shoe_id'] ?? 0);
$type   = $_POST['type'] ?? '';
$qty    = (int)($_POST['quantity'] ?? 0);
$note   = mb_substr(trim((string)($_POST['note'] ?? '')), 0, 255);

if ($shoeId < 1 || !in_array($type, ['IN', 'OUT'], true) || $qty < 1) {
    flash('err', 'Pilih merk, tipe sepatu, jenis perubahan, dan jumlah minimal 1.');
    redirect('admin/dashboard.php');
}

try {
    $pdo->beginTransaction();
    $s = $pdo->prepare('SELECT stock_qty FROM shoes WHERE id = ? FOR UPDATE');
    $s->execute([$shoeId]);
    $current = $s->fetchColumn();
    if ($current === false) throw new RuntimeException('Sepatu tidak ditemukan.');
    $current = (int)$current;

    if ($type === 'OUT' && $qty > $current) {
        throw new RuntimeException("Stok tidak cukup. Stok saat ini $current pasang.");
    }
    $new = $type === 'IN' ? $current + $qty : $current - $qty;

    $pdo->prepare('UPDATE shoes SET stock_qty = ? WHERE id = ?')->execute([$new, $shoeId]);
    $pdo->prepare('INSERT INTO stock_logs (shoe_id, type, quantity, note) VALUES (?,?,?,?)')
        ->execute([$shoeId, $type, $qty, $note ?: null]);
    $pdo->commit();
    flash('ok', ($type === 'IN' ? 'Stok ditambah ' : 'Stok dikurangi ') . "$qty pasang. Stok sekarang $new.");
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('err', $ex instanceof RuntimeException ? $ex->getMessage() : 'Gagal memperbarui stok.');
}
redirect('admin/dashboard.php');
