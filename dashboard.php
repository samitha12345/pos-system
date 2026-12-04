<?php
require 'includes/bootstrap.php'; require 'includes/layout.php'; need('manager');
$today = date('Y-m-d'); $mStart = date('Y-m-01');
$t = summary($today, $today); $m = summary($mStart, $today);
$stockVal = q('SELECT COALESCE(SUM(stock*cost),0) c, COALESCE(SUM(stock*price),0) r FROM products WHERE active=1 AND stock>0')->fetch();
$low = q('SELECT name,stock,min_stock,unit FROM products WHERE active=1 AND stock<=min_stock ORDER BY stock ASC LIMIT 8')->fetchAll();
$lowCount = (int)q('SELECT COUNT(*) FROM products WHERE active=1 AND stock<=min_stock')->fetchColumn();
$days = []; for ($i = 6; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = 0.0;
foreach (q("SELECT DATE(created_at) d, SUM(total) t FROM sales WHERE status='done' AND created_at >= ? GROUP BY DATE(created_at)", [array_key_first($days) . ' 00:00:00'])->fetchAll() as $r) $days[$r['d']] = (float)$r['t'];
$max = max(1, max($days));
$top = q("SELECT si.name, SUM(si.qty) q, SUM(si.qty*si.price) rev FROM sale_items si JOIN sales s ON s.id=si.sale_id WHERE s.status='done' AND DATE(s.created_at)>=? GROUP BY si.product_id, si.name ORDER BY rev DESC LIMIT 6", [date('Y-m-d', strtotime('-29 day'))])->fetchAll();
$recent = q("SELECT s.id,s.invoice,s.total,s.status,s.created_at,u.name cashier FROM sales s JOIN users u ON u.id=s.user_id ORDER BY s.id DESC LIMIT 8")->fetchAll();
head('Dashboard'); ?>
<div class="stats">
  <div class="card stat"><small>Today's sales</small><b><?= money($t['total']) ?></b><span><?= (int)$t['n'] ?> invoices</span></div>
  <div class="card stat"><small>Today's profit</small><b><?= money($t['profit']) ?></b><span>before expenses</span></div>
  <div class="card stat"><small>This month</small><b><?= money($m['total']) ?></b><span>Profit <?= money($m['profit']) ?> · Exp <?= money($m['exp']) ?></span></div>
  <div class="card stat"><small>Stock value (cost)</small><b><?= money($stockVal['c']) ?></b><span>Retail <?= money($stockVal['r']) ?></span></div>
  <div class="card stat <?= $lowCount ? 'warnbg' : '' ?>"><small>Low stock items</small><b><?= $lowCount ?></b><span><a href="products.php?low=1">View list</a></span></div>
</div>
<div class="cols">
  <div class="card"><h3>Last 7 days</h3><div class="bars">
    <?php foreach ($days as $d => $v): ?><div class="bar"><i style="height:<?= round($v / $max * 100) ?>%" title="<?= money($v) ?>"></i><small><?= date('D', strtotime($d)) ?></small><em><?= $v > 0 ? number_format($v, 0) : '' ?></em></div><?php endforeach; ?>
  </div></div>
  <div class="card"><h3>Top products (30 days)</h3><table class="tbl"><?php foreach ($top as $r): ?><tr><td><?= e($r['name']) ?></td><td class="r"><?= qty($r['q']) ?></td><td class="r"><?= money($r['rev']) ?></td></tr><?php endforeach; if (!$top) echo '<tr><td class="muted">No sales yet</td></tr>'; ?></table></div>
</div>
<div class="cols">
  <div class="card"><h3>Low stock</h3><table class="tbl"><?php foreach ($low as $r): ?><tr><td><?= e($r['name']) ?></td><td class="r bad-t"><?= qty($r['stock']) ?> <?= e($r['unit']) ?></td><td class="r muted">min <?= qty($r['min_stock']) ?></td></tr><?php endforeach; if (!$low) echo '<tr><td class="muted">All good 👍</td></tr>'; ?></table></div>
  <div class="card"><h3>Recent sales</h3><table class="tbl"><?php foreach ($recent as $r): ?><tr><td><a href="receipt.php?id=<?= $r['id'] ?>" target="_blank"><?= e($r['invoice']) ?></a><br><small class="muted"><?= e($r['created_at']) ?> · <?= e($r['cashier']) ?></small></td><td class="r"><?= money($r['total']) ?><?= $r['status'] === 'void' ? ' <span class="tag bad">VOID</span>' : '' ?></td></tr><?php endforeach; if (!$recent) echo '<tr><td class="muted">No sales yet</td></tr>'; ?></table></div>
</div>
<?php foot();
