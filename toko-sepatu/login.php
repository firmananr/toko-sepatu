<?php
require __DIR__ . '/config/init.php';
if (is_admin()) redirect('admin/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $locked = ($_SESSION['lock_until'] ?? 0) > time();
    if ($locked) {
        $error = 'Terlalu banyak percobaan. Coba lagi dalam beberapa saat.';
    } else {
        $stmt = $pdo->prepare('SELECT id, username, password_hash FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([trim((string)($_POST['username'] ?? ''))]);
        $u = $stmt->fetch();
        if ($u && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$u['id'];
            $_SESSION['admin_name'] = $u['username'];
            unset($_SESSION['fails'], $_SESSION['lock_until']);
            redirect('admin/dashboard.php');
        }
        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        if ($_SESSION['fails'] >= 5) { $_SESSION['lock_until'] = time() + 60; $_SESSION['fails'] = 0; }
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk Admin — Solehaus</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/admin.css">
</head>
<body class="adm auth">
  <aside class="auth-art" aria-hidden="true">
    <div class="logo serif">
      <svg width="34" height="34" viewBox="0 0 32 32" fill="none" stroke="#EBCBA9" stroke-width="2.6" stroke-linecap="round"><path d="M24 8c-2-3-9-3-11 1-2 5 4 6 7 8s2 7-3 7c-3 0-6-1-7-3"/></svg>
      Solehaus
    </div>
    <div>
      <div class="eyebrow">Panel inventori</div>
      <h2 class="serif">Kelola setiap pasang dengan rapi.</h2>
      <p>Pantau stok, catat barang masuk dan keluar, dan perbarui katalog toko dari satu tempat.</p>
    </div>
    <small>© <?= date('Y') ?> Solehaus</small>
    <span class="ring"></span><span class="ring b"></span>
  </aside>

  <main class="auth-form">
    <form method="post" class="auth-card" autocomplete="off">
      <?= csrf_field() ?>
      <div class="eyebrow">Area admin</div>
      <h1 class="serif">Masuk</h1>
      <p>Gunakan akun admin untuk membuka dashboard.</p>
      <?php if ($error): ?><div class="flash err" role="alert"><?= e($error) ?></div><?php endif; ?>
      <div class="fgroup">
        <label class="lbl" for="username">Username</label>
        <input class="field" id="username" name="username" required autofocus>
      </div>
      <div class="fgroup">
        <label class="lbl" for="password">Password</label>
        <div class="pw">
          <input class="field" id="password" name="password" type="password" required>
          <button type="button" id="pwToggle" aria-label="Tampilkan password">Lihat</button>
        </div>
      </div>
      <button class="btn btn-block" style="margin-top:24px">Masuk ke dashboard →</button>
      <a class="back" href="<?= e(BASE_URL) ?>/index.php">← Kembali ke toko</a>
    </form>
  </main>
  <script>
    document.getElementById('pwToggle').addEventListener('click', function () {
      const f = document.getElementById('password'), show = f.type === 'password';
      f.type = show ? 'text' : 'password';
      this.textContent = show ? 'Sembunyikan' : 'Lihat';
      this.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    });
  </script>
</body>
</html>
