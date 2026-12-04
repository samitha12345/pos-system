<?php
require_once __DIR__ . '/config.php';
$done = is_file(INSTALLED_FLAG); $err = ''; $ok = false;
if (!$done && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pw = $_POST['password'] ?? ''; $un = trim($_POST['username'] ?? '');
        if (strlen($pw) < 6 || $un === '') throw new Exception('Username required and password must be at least 6 characters.');
        $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $pdo->exec('USE `' . DB_NAME . '`');
        foreach (array_filter(array_map('trim', explode(";\n", file_get_contents(__DIR__ . '/schema.sql')))) as $stmt) $pdo->exec($stmt);
        $set = ['shop_name' => trim($_POST['shop'] ?: 'My Super Mart'), 'address' => trim($_POST['address'] ?? ''), 'phone' => trim($_POST['phone'] ?? ''),
            'currency' => 'Rs.', 'tax_rate' => '0', 'invoice_prefix' => 'INV-', 'receipt_footer' => 'Thank you! Come again.',
            'max_discount_cashier' => '10', 'points_per_amount' => '100', 'allow_negative_stock' => '0', 'require_shift' => '0'];
        $st = $pdo->prepare('REPLACE INTO settings(k,v) VALUES(?,?)');
        foreach ($set as $k => $v) $st->execute([$k, $v]);
        $pdo->prepare('INSERT INTO users(name,username,password,role) VALUES(?,?,?,?)')->execute(['Administrator', $un, password_hash($pw, PASSWORD_DEFAULT), 'admin']);
        if (!empty($_POST['sample'])) {
            $pdo->exec("INSERT IGNORE INTO categories(name) VALUES('Grocery'),('Beverages'),('Snacks'),('Household')");
            $pdo->exec("INSERT IGNORE INTO products(barcode,name,category_id,unit,cost,price,stock) VALUES
              ('1001','Rice 1kg',(SELECT id FROM categories WHERE name='Grocery'),'pcs',180,220,100),
              ('1002','Coca Cola 1L',(SELECT id FROM categories WHERE name='Beverages'),'pcs',230,290,60),
              ('1003','Chocolate Bar',(SELECT id FROM categories WHERE name='Snacks'),'pcs',90,130,80),
              ('1004','Dish Soap',(SELECT id FROM categories WHERE name='Household'),'pcs',150,210,40),
              ('1005','Sugar (loose)',(SELECT id FROM categories WHERE name='Grocery'),'kg',210,260,50)");
        }
        file_put_contents(INSTALLED_FLAG, date('c'));
        $ok = true; $done = true;
    } catch (Throwable $x) { $err = $x->getMessage(); }
}
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Install POS</title><link rel="stylesheet" href="assets/app.css"></head>
<body class="authbody"><div class="card auth">
<h2>🏪 POS Installer</h2>
<?php if ($ok): ?>
  <div class="alert ok">Installed successfully!</div>
  <p>For safety, delete <code>install.php</code> from the folder now.</p><a class="btn pri" href="index.php">Go to Login →</a>
<?php elseif ($done): ?>
  <div class="alert warn">Already installed. Delete <code>installed.lock</code> only if you want to run the installer again (existing tables are kept).</div><a class="btn pri" href="index.php">Go to Login</a>
<?php else: ?>
  <?php if ($err): ?><div class="alert bad"><?= htmlspecialchars($err) ?></div><?php endif; ?>
  <p class="muted">Creates the database <b><?= DB_NAME ?></b> and the admin account. Make sure WAMP/MySQL is running and <code>config.php</code> is correct.</p>
  <form method="post" class="stack">
    <label>Shop name<input name="shop" value="My Super Mart"></label>
    <label>Address<input name="address"></label><label>Phone<input name="phone"></label>
    <label>Admin username<input name="username" value="admin" required></label>
    <label>Admin password (min 6)<input name="password" type="password" required></label>
    <label class="chk"><input type="checkbox" name="sample" value="1" checked> Add sample products</label>
    <button class="btn pri">Install</button>
  </form>
<?php endif; ?></div></body></html>
