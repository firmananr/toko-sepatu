<?php
require __DIR__ . '/../config/init.php';
require_admin(true);
header('Content-Type: application/json; charset=utf-8');

$stmt = $pdo->prepare('SELECT id, sku, model_type, size, stock_qty FROM shoes WHERE brand_id = ? ORDER BY model_type, size');
$stmt->execute([(int)($_GET['brand_id'] ?? 0)]);
echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);
