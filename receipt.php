<?php
require 'includes/bootstrap.php'; need('cashier');
$s = q('SELECT s.*,u.name cashier,c.name cust,c.points FROM sales s JOIN users u ON u.id=s.user_id LEFT JOIN customers c ON c.id=s.customer_id WHERE s.id=?', [(int)($_GET['id'] ?? 0)])->fetch();
if (!$s) exit('Sale not found');
if (rank() < 2 && (int)$s['user_id'] !== (int)user()['id']) { http_response_code(403); exit('Access denied'); }
$it = q('SELECT * FROM sale_items WHERE sale_id=?', [$s['id']])->fetchAll();
$pays = q('SELECT method,amount FROM sale_payments WHERE sale_id=?', [$s['id']])->fetchAll();
?><!DOCTYPE html><html><head><meta charset="utf-8"><title><?= e($s['invoice']) ?></title>
<style>
body{font:12.5px/1.45 "Courier New",monospace;width:300px;margin:8px auto;color:#000}
h2,h3{margin:0;text-align:center}.c{text-align:center}.r{text-align:right}hr{border:0;border-top:1px dashed #000;margin:7px 0}
table{width:100%;border-collapse:collapse}td{vertical-align:top;padding:1px 0}.big{font-size:15px;font-weight:bold}
.void{border:2px solid #000;text-align:center;font-weight:bold;font-size:16px;margin:6px 0;padding:2px}
.noprint{text-align:center;margin-bottom:10px}.noprint button{padding:6px 14px;font-size:13px;cursor:pointer}
@media print{.noprint{display:none}body{margin:0}}
</style></head><body <?= !empty($_GET['print']) ? 'onload="window.print()"' : '' ?>>
<div class="noprint"><button onclick="window.print()">🖨 Print</button></div>
<h2><?= e(setting('shop_name')) ?></h2>
<div class="c"><?= e(setting('address')) ?><?= setting('phone') ? '<br>Tel: ' . e(setting('phone')) : '' ?></div><hr>
<table><tr><td>Invoice</td><td class="r"><?= e($s['invoice']) ?></td></tr><tr><td>Date</td><td class="r"><?= e($s['created_at']) ?></td></tr>
<tr><td>Cashier</td><td class="r"><?= e($s['cashier']) ?></td></tr><?php if ($s['cust']): ?><tr><td>Customer</td><td class="r"><?= e($s['cust']) ?></td></tr><?php endif; ?></table>
<?php if ($s['status'] === 'void'): ?><div class="void">*** VOID ***</div><?php endif; ?><hr>
<table><?php foreach ($it as $i): ?><tr><td colspan="2"><?= e($i['name']) ?></td></tr><tr><td>&nbsp;&nbsp;<?= qty($i['qty']) ?> x <?= number_format($i['price'], 2) ?></td><td class="r"><?= number_format($i['qty'] * $i['price'], 2) ?></td></tr><?php endforeach; ?></table><hr>
<table><tr><td>Subtotal</td><td class="r"><?= number_format($s['subtotal'], 2) ?></td></tr>
<?php if ($s['discount'] > 0): ?><tr><td>Discount</td><td class="r">-<?= number_format($s['discount'], 2) ?></td></tr><?php endif; ?>
<?php if ($s['tax'] > 0): ?><tr><td>Tax (<?= e(setting('tax_rate')) ?>%)</td><td class="r"><?= number_format($s['tax'], 2) ?></td></tr><?php endif; ?>
<tr class="big"><td>TOTAL</td><td class="r"><?= money($s['total']) ?></td></tr></table><hr>
<table><?php foreach ($pays as $p): ?><tr><td><?= ucfirst($p['method']) ?></td><td class="r"><?= number_format($p['amount'], 2) ?></td></tr><?php endforeach; ?>
<?php if ($s['change_amt'] > 0): ?><tr><td>Cash tendered</td><td class="r"><?= number_format($s['paid'], 2) ?></td></tr><tr><td>Change</td><td class="r"><?= number_format($s['change_amt'], 2) ?></td></tr><?php endif; ?></table>
<?php if ($s['cust']): ?><hr><div class="c">Loyalty points: <?= (int)$s['points'] ?></div><?php endif; ?>
<hr><div class="c"><?= nl2br(e(setting('receipt_footer'))) ?></div>
</body></html>
