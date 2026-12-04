<?php
require 'includes/bootstrap.php';
if (!is_file(INSTALLED_FLAG)) redirect('install.php');
if (user()) redirect(rank() >= 2 ? 'dashboard.php' : 'pos.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    q('DELETE FROM login_attempts WHERE created_at < (NOW() - INTERVAL 1 DAY)');
    $tries = (int)q('SELECT COUNT(*) FROM login_attempts WHERE ip=? AND created_at > (NOW() - INTERVAL 10 MINUTE)', [$ip])->fetchColumn();
    if ($tries >= 5) { $err = 'Too many failed attempts. Try again in 10 minutes.'; }
    else {
        $u = q('SELECT * FROM users WHERE username=? AND active=1', [post('u')])->fetch();
        if ($u && password_verify($_POST['p'] ?? '', $u['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => $u['id'], 'name' => $u['name'], 'username' => $u['username'], 'role' => $u['role'], 'active' => 1];
            q('UPDATE users SET last_login=NOW() WHERE id=?', [$u['id']]);
            q('DELETE FROM login_attempts WHERE ip=?', [$ip]);
            audit('login', $u['username']);
            redirect($u['role'] === 'cashier' ? 'pos.php' : 'dashboard.php');
        }
        q('INSERT INTO login_attempts(ip) VALUES(?)', [$ip]);
        $err = 'Invalid username or password.';
    }
}
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login · <?= e(setting('shop_name', 'POS')) ?></title><link rel="stylesheet" href="assets/app.css"></head>
<body class="authbody"><form method="post" class="card auth stack">
<h2>🏪 <?= e(setting('shop_name', 'POS')) ?></h2><p class="muted">Sign in to continue</p>
<?= csrf_field() ?>
<?php if ($err): ?><div class="alert bad"><?= e($err) ?></div><?php endif; ?>
<label>Username<input name="u" required autofocus autocomplete="username"></label>
<label>Password<input name="p" type="password" required autocomplete="current-password"></label>
<button class="btn pri">Login</button></form></body></html>
