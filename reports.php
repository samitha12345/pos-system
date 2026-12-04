<?php
require 'includes/bootstrap.php'; require 'includes/layout.php'; need('manager');
$a = $_GET['a'] ?? date('Y-m-01'); $b = $_GET['b'] ?? date('Y-m-d');
$w = "s.status='done' AND DATE(s.created_at) BETWEEN ? AND ?"; $p2 = [$a, $b];
$byProd = q("SELECT si.name, SUM(si.qty) qty, SUM(si.qty*si.price) rev, SUM(si.qty*(si.price-si.cost)) profit FROM sale_items si JOIN sales s ON s.id=si.sale_id WHERE $w GROUP BY si.product_id, si.name ORDER BY rev DESC", $p2)->fetchAll();
if (($_GET['export'] ?? '') === 'products') csv_out("products_$a-$b.csv", ['Product', 'Qty', 'Revenue', 'Profit (before discounts)'], $byProd);
if (($_GET['export'] ?? '') === 'sales') csv_out("sales_$a-$b.csv", ['Invoice', 'Date', 'Cashier', 'Subtotal', 'Discount', 'Tax', 'Total'],
    q("SELECT s.invoice,s.created_at,u.name,s.subtotal,s.discount,s.tax,s.total FROM sales s JOIN users u ON u.id=s.user_id WHERE $w ORDER BY s.id", $p2)->fetchAll());
$S = summary($a, $b);
$byDay = q("SELECT DATE(s.created_at) d, COUNT(*) n, SUM(s.total) t FROM sales s WHERE $w GROUP BY DATE(s.created_at) ORDER BY d DESC", $p2)->fetchAll();
$byCat = q("SELECT COALESCE(c.name,'Uncategorised') n, SUM(si.qty*si.price) rev FROM sale_items si JOIN sales s ON s.id=si.sale_id LEFT JOIN products p ON p.id=si.product_id LEFT JOIN categories c ON c.id=p.category_id WHERE $w GROUP BY c.name ORDER BY rev DESC", $p2)->fetchAll();
$byUser = q("SELECT u.name, COUNT(*) n, SUM(s.total) t FROM sales s JOIN users u ON u.id=s.user_id WHERE $w GROUP BY u.id, u.name ORDER BY t DESC", $p2)->fetchAll();
$byPay = q("SELECT p.method, SUM(p.amount) t FROM sale_payments p JOIN sales s ON s.id=p.sale_id WHERE $w GROUP BY p.method", $p2)->fetchAll();
$net = $S['profit'] - $S['exp'];
head('Reports'); ?>
<div class="card"><form class="row wrap"><label class="inl">From <input type="date" name="a" value="<?= e($a) ?>"></label><label class="inl">To <input type="date" name="b" value="<?= e($b) ?>"></label><button class="btn pri">Apply</button>
<a class="btn" href="?a=<?= date('Y-m-d') ?>&b=<?= date('Y-m-d') ?>">Today</a><a class="btn" href="?a=<?= date('Y-m-01') ?>&b=<?= date('Y-m-d') ?>">This month</a>
<div class="grow"></div><a class="btn" href="?a=<?= e($a) ?>&b=<?= e($b) ?>&export=sales">⬇ Sales CSV</a><a class="btn" href="?a=<?= e($a) ?>&b=<?= e($b) ?>&export=products">⬇ Products CSV</a></form></div>
<div class="stats">
<div class="card stat"><small>Invoices</small><b><?= (int)$S['n'] ?></b></div>
<div class="card stat"><small>Gross sales</small><b><?= money($S['sub']) ?></b></div>
<div class="card stat"><small>Discounts</small><b><?= money($S['dc']) ?></b></div>
<div class="card stat"><small>Tax collected</small><b><?= money($S['tax']) ?></b></div>
<div class="card stat"><small>Total received</small><b><?= money($S['total']) ?></b></div>
<div class="card stat"><small>Cost of goods</small><b><?= money($S['cogs']) ?></b></div>
<div class="card stat"><small>Gross profit</small><b><?= money($S['profit']) ?></b></div>
<div class="card stat"><small>Expenses</small><b><?= money($S['exp']) ?></b></div>
<div class="card stat <?= $net < 0 ? 'warnbg' : 'okbg' ?>"><small>Net profit</small><b><?= money($net) ?></b></div></div>
<div class="cols">
<div class="card scroll"><h3>Sales by day</h3><table class="tbl"><tr><th>Date</th><th class="r">Invoices</th><th class="r">Total</th></tr><?php foreach ($byDay as $r): ?><tr><td><?= e($r['d']) ?></td><td class="r"><?= $r['n'] ?></td><td class="r"><?= money($r['t']) ?></td></tr><?php endforeach; if (!$byDay) echo '<tr><td colspan="3" class="muted">No data</td></tr>'; ?></table></div>
<div><div class="card"><h3>By payment method</h3><table class="tbl"><?php foreach ($byPay as $r): ?><tr><td><?= strtoupper(e($r['method'])) ?></td><td class="r"><?= money($r['t']) ?></td></tr><?php endforeach; ?></table></div>
<div class="card"><h3>By cashier</h3><table class="tbl"><?php foreach ($byUser as $r): ?><tr><td><?= e($r['name']) ?></td><td class="r"><?= $r['n'] ?> sales</td><td class="r"><?= money($r['t']) ?></td></tr><?php endforeach; ?></table></div>
<div class="card"><h3>By category</h3><table class="tbl"><?php foreach ($byCat as $r): ?><tr><td><?= e($r['n']) ?></td><td class="r"><?= money($r['rev']) ?></td></tr><?php endforeach; ?></table></div></div></div>
<div class="card scroll"><h3>By product</h3><p class="muted small">Product profit is before bill-level discounts.</p><table class="tbl"><tr><th>Product</th><th class="r">Qty</th><th class="r">Revenue</th><th class="r">Profit</th></tr>
<?php foreach ($byProd as $r): ?><tr><td><?= e($r['name']) ?></td><td class="r"><?= qty($r['qty']) ?></td><td class="r"><?= money($r['rev']) ?></td><td class="r"><?= money($r['profit']) ?></td></tr><?php endforeach; if (!$byProd) echo '<tr><td colspan="4" class="muted">No data</td></tr>'; ?></table></div>
<?php foot();
