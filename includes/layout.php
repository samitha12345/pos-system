<?php
function head(string $title, bool $pos = false): void {
    $cur = basename($_SERVER['PHP_SELF']); $u = user();
    $nav = [
        ['pos.php', '🛒', 'POS', 'cashier'], ['dashboard.php', '📊', 'Dashboard', 'manager'], ['sales.php', '🧾', 'Sales', 'cashier'],
        ['products.php', '📦', 'Products', 'manager'], ['customers.php', '👥', 'Customers', 'cashier'], ['suppliers.php', '🚚', 'Suppliers', 'manager'],
        ['purchases.php', '📥', 'Purchases', 'manager'], ['expenses.php', '💸', 'Expenses', 'manager'], ['shifts.php', '🕘', 'Cash Shifts', 'cashier'],
        ['reports.php', '📈', 'Reports', 'manager'], ['users.php', '🔐', 'Users', 'admin'], ['settings.php', '⚙️', 'Settings', 'admin'], ['logs.php', '📜', 'Activity Log', 'admin'],
    ];
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'
        . e($title) . ' · ' . e(setting('shop_name', 'POS')) . '</title><link rel="stylesheet" href="assets/app.css"></head><body class="' . ($pos ? 'posmode' : '') . '"><div class="shell">';
    if (!$pos) {
        echo '<aside class="side"><div class="brand">🏪 ' . e(setting('shop_name', 'POS')) . '</div><nav>';
        foreach ($nav as [$f, $i, $l, $r]) if (rank() >= RANK[$r]) echo '<a href="' . $f . '" class="' . ($cur === $f ? 'on' : '') . '"><span>' . $i . '</span>' . $l . '</a>';
        echo '</nav></aside>';
    }
    echo '<main class="main"><header class="top">';
    if (!$pos) echo '<button class="menu" id="menuBtn" type="button">☰</button>';
    echo '<h1>' . e($title) . '</h1><div class="grow"></div>';
    if ($pos) {
        echo '<a class="btn ghost" href="' . (rank() >= 2 ? 'dashboard.php' : 'sales.php') . '">← Back office</a>';
    }
    echo '<div class="who"><b>' . e($u['name'] ?? '') . '</b><small>' . e($u['role'] ?? '') . '</small></div>'
        . '<a class="btn ghost" href="account.php">🔑</a><a class="btn ghost" href="logout.php">Logout</a></header><div class="content">';
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) echo '<div class="alert ' . e($t) . '">' . e($m) . '</div>';
    unset($_SESSION['flash']);
}
function foot(string $script = ''): void {
    echo '</div></main></div><script src="assets/app.js"></script>' . $script . '</body></html>';
}
