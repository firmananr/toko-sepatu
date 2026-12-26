<?php
require __DIR__ . '/../config/init.php';
require_admin();
require_post();
$pdo->prepare('DELETE FROM shoes WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
flash('ok', 'Sepatu dihapus beserta riwayat stoknya.');
redirect('admin/dashboard.php');
