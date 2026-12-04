<?php
require 'includes/bootstrap.php'; require 'includes/layout.php'; need('cashier');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('act') === 'void') {
    need('manager'); $id = (int)post('id'); $db = db();
    try {
        if (post('reason') === '') throw new Exception('Please give a reason for voiding');
        $db->beginTransaction();
        $s = q("SELECT * FROM sales WHERE id=? AND status='done' FOR UPDATE", [$id])->fetch();
        if (!$s) throw new Exception('Sale not found or already void');
        q("UPDATE sales SET status='void', void_reason=?, voided_by=?, voided_at=NOW() WHERE id=?", [post('reason'), user()['id'], $id]);
        foreach (q('SELECT product_id,qty FROM sale_items WHERE sale_id=?', [$id])->fetchAll() as $i) move_stock((int)$i['product_id'], (float)$i['qty'], 'void', $id, 'Void ' . $s['invoice']);
        if ($s['customer_id']) q('UPDATE customers SET points=GREATEST(0,points-?) WHERE id=?', [(int)floor($s['total'] / max(1, (float)setting('points_per_amount', '100'))), $s['customer_id']]);
        $db->commit(); audit('sale_void', $s['invoice'] . ' — ' . post('reason')); flash('Sale voided and stock restored.');
    } catch (Throwable $x) { if ($db->inTransaction()) $db->rollBack(); flash($x->getMessage(), 'bad'); }
    redirect('sales.php');
}
$a = $_GET['a'] ?? date('Y-m-d'); $b = $_GET['b'] ?? date('Y-m-d'); $inv = trim($_GET['inv'] ?? ''); $cust = (int)($_GET['customer'] ?? 0); $stt = $_GET['st'] ?? '';
$w = 'DATE(s.created_at) BETWEEN ? AND ?'; $par = [$a, $b];
if ($cust) { $w = 's.customer_id=?'; $par = [$cust]; }
if ($inv !== '') { $w = 's.invoice LIKE ?'; $par = ["%$inv%"]; }
if (rank() < 2) { $w .= ' AND s.user_id=?'; $par[] = user()['id']; }
if (in_array($stt, ['done', 'void'])) { $w .= ' AND s.status=?'; $par[] = $stt; }
$L = q("SELECT s.*,u.name cashier,c.name cust,(SELECT GROUP_CONCAT(CONCAT(method,':',amount) SEPARATOR ' ') FROM sale_payments p WHERE p.sale_id=s.id) pays
        FROM sales s JOIN users u ON u.id=s.user_id LEFT JOIN customers c ON c.id=s.customer_id WHERE $w ORDER BY s.id DESC LIMIT 300", $par)->fetchAll();
$sum = 0; foreach ($L as $s) if ($s['status'] === 'done') $sum += $s['total'];
head('Sales History'); ?>
<div class="card"><form class="row wrap"><label class="inl">From <input type="date" name="a" value="<?= e($a) ?>"></label><label class="inl">To <input type="date" name="b" value="<?= e($b) ?>"></label>
<input name="inv" placeholder="Invoice no." value="<?= e($inv) ?>"><select name="st"><option value="">All</option><option value="done" <?= $stt === 'done' ? 'selected' : '' ?>>Completed</option><option value="void" <?= $stt === 'void' ? 'selected' : '' ?>>Void</option></select>
<button class="btn">Filter</button><div class="grow"></div><b>Total shown: <?= money($sum) ?></b></form>
<?php if (rank() < 2): ?><p class="muted small">You can see your own sales only.</p><?php endif; ?></div>
<div class="card scroll"><table class="tbl"><tr><th>Invoice</th><th>Date</th><th>Cashier</th><th>Customer</th><th>Payment</th><th class="r">Total</th><th>Status</th><th></th></tr>
<?php foreach ($L as $s): ?><tr class="<?= $s['status'] === 'void' ? 'voidrow' : '' ?>"><td><b><?= e($s['invoice']) ?></b></td><td><?= e($s['created_at']) ?></td><td><?= e($s['cashier']) ?></td><td><?= e($s['cust']) ?></td>
<td class="small"><?= e(str_replace([':'], ' ', (string)$s['pays'])) ?></td><td class="r"><?= money($s['total']) ?></td>
<td><?= $s['status'] === 'void' ? '<span class="tag bad" title="' . e($s['void_reason']) . '">VOID</span>' : '<span class="tag ok">Done</span>' ?></td>
<td class="r nowrap"><a class="btn sm" target="_blank" href="receipt.php?id=<?= $s['id'] ?>">View</a> <a class="btn sm" target="_blank" href="receipt.php?id=<?= $s['id'] ?>&print=1">🖨</a>
<?php if ($s['status'] === 'done' && rank() >= 2): ?><details class="dd"><summary class="btn bad sm">Void</summary><form method="post" class="pop"><?= csrf_field() ?><input type="hidden" name="act" value="void"><input type="hidden" name="id" value="<?= $s['id'] ?>"><input name="reason" placeholder="Reason (required)" required><button class="btn bad sm" data-confirm="Void this sale and return items to stock?">Confirm void</button></form></details><?php endif; ?></td></tr>
<?php endforeach; if (!$L) echo '<tr><td colspan="8" class="muted center">No sales found</td></tr>'; ?></table></div>
<?php foot();
