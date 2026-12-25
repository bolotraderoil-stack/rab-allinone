<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        try {
            $stmt = db()->prepare('SELECT id, username, name, role, password_hash FROM users WHERE username = ? AND is_active = 1 LIMIT 1');
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['rab_user_id']  = (int) $user['id'];
                $_SESSION['rab_username'] = $user['username'];
                $_SESSION['rab_name']     = $user['name'];
                $_SESSION['rab_role']     = $user['role'];
                header('Location: index.php');
                exit;
            }
            $error = 'Username atau password salah.';
        } catch (Throwable $e) {
            $error = 'Gagal memeriksa akun. Pastikan tabel users (migrate_v3_auth.sql) sudah dibuat.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login — RAB Teknik All-in-One</title>
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 16px;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background: #12202c;
      color: #18212b;
    }
    .box {
      width: 100%;
      max-width: 380px;
      background: #ffffff;
      border-radius: 12px;
      padding: 26px 24px;
      box-shadow: 0 18px 40px rgba(0, 0, 0, 0.28);
    }
    h1 { margin: 0 0 4px; font-size: 20px; color: #12202c; }
    p.sub { margin: 0 0 18px; font-size: 13px; color: #5c6b7a; }
    label { display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 5px; }
    input {
      width: 100%;
      padding: 10px 12px;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      font-size: 14px;
      margin-bottom: 14px;
    }
    input:focus { outline: none; border-color: #0f766e; box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.15); }
    button {
      width: 100%;
      padding: 11px;
      border: 0;
      border-radius: 8px;
      background: #0f766e;
      color: #fff;
      font-size: 14px;
      font-weight: 700;
      cursor: pointer;
    }
    button:hover { background: #0b5a54; }
    .err {
      background: #fee2e2;
      color: #991b1b;
      border: 1px solid #fecaca;
      border-radius: 8px;
      padding: 9px 11px;
      font-size: 13px;
      margin-bottom: 14px;
    }
  </style>
  <script src="https://telegram.org/js/telegram-web-app.js"></script>
</head>
<body>
  <div class="box">
    <h1>RAB Teknik All-in-One</h1>
    <p class="sub">Masuk untuk mengakses estimator AI &amp; master harga</p>

    <?php if ($error !== ''): ?>
      <div class="err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div id="tgMsg" style="display:none;background:#e0f2fe;color:#075985;border:1px solid #bae6fd;border-radius:8px;padding:9px 11px;font-size:12.5px;margin-bottom:14px;"></div>
    <form method="post" autocomplete="on">
      <label for="username">Username</label>
      <input type="text" id="username" name="username" required autofocus placeholder="admin">

      <label for="password">Password</label>
      <input type="password" id="password" name="password" required placeholder="••••••••">

      <button type="submit">Masuk</button>
    </form>
  </div>
<script>
(async function() {
  const tg = window.Telegram && window.Telegram.WebApp;
  if (!tg || !tg.initData) return;
  try {
    tg.ready();
    tg.expand();
    const box = document.getElementById('tgMsg');
    box.style.display = 'block';
    box.textContent = 'Memverifikasi akun Telegram...';
    const res = await fetch('api_tg_auth.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({ initData: tg.initData })
    });
    const data = await res.json();
    if (res.ok && data.ok) {
      window.location.replace('index.php');
    } else {
      box.style.background = '#fff8e6';
      box.style.color = '#855a07';
      box.style.borderColor = '#f0c36d';
      box.textContent = data.error || 'Auto-login Telegram gagal. Silakan login manual.';
    }
  } catch (e) {
    // Biarkan form login manual tetap bisa dipakai
  }
})();
</script>
</body>
</html>
