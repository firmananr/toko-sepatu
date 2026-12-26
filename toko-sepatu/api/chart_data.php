<?php
require __DIR__ . '/../config/init.php';
require_admin(true);
header('Content-Type: application/json; charset=utf-8');

$brandId = (int)($_GET['brand_id'] ?? 0);   // 0 = semua merk
$days = 14;

// 1) Total stok per merk (selalu semua merk untuk perbandingan)
$brands = $pdo->query(
    'SELECT b.brand_name AS label, COALESCE(SUM(s.stock_qty),0) AS stock
     FROM brands b LEFT JOIN shoes s ON s.brand_id = b.id
     GROUP BY b.id, b.brand_name ORDER BY b.brand_name'
)->fetchAll();

// 2) Stok per tipe/model (bisa difilter merk)
$sql = "SELECT CONCAT(b.brand_name, ' ', s.model_type, ' (', s.size, ')') AS label, s.stock_qty AS stock, s.min_stock
        FROM shoes s JOIN brands b ON b.id = s.brand_id" . ($brandId ? ' WHERE s.brand_id = ?' : '') . ' ORDER BY label';
$st = $pdo->prepare($sql);
$st->execute($brandId ? [$brandId] : []);
$models = $st->fetchAll();

// 3) Tren barang masuk vs keluar (14 hari)
$today = $pdo->query('SELECT CURDATE()')->fetchColumn();
$labels = $in = $out = [];
for ($i = $days - 1; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("$today -$i day"));
    $labels[] = $d; $in[$d] = 0; $out[$d] = 0;
}
$sql = 'SELECT DATE(l.created_at) AS d, l.type, SUM(l.quantity) AS q
        FROM stock_logs l JOIN shoes s ON s.id = l.shoe_id
        WHERE l.created_at >= DATE_SUB(CURDATE(), INTERVAL ' . ($days - 1) . ' DAY)'
     . ($brandId ? ' AND s.brand_id = ?' : '') . ' GROUP BY DATE(l.created_at), l.type';
$st = $pdo->prepare($sql);
$st->execute($brandId ? [$brandId] : []);
foreach ($st->fetchAll() as $r) {
    if ($r['type'] === 'IN' && isset($in[$r['d']]))   $in[$r['d']]  = (int)$r['q'];
    if ($r['type'] === 'OUT' && isset($out[$r['d']])) $out[$r['d']] = (int)$r['q'];
}

echo json_encode([
    'brands' => array_map(fn($r) => ['label' => $r['label'], 'stock' => (int)$r['stock']], $brands),
    'models' => array_map(fn($r) => ['label' => $r['label'], 'stock' => (int)$r['stock'], 'min' => (int)$r['min_stock']], $models),
    'trend'  => [
        'labels' => array_map(fn($d) => date('d M', strtotime($d)), $labels),
        'in' => array_values($in), 'out' => array_values($out),
    ],
], JSON_UNESCAPED_UNICODE);
