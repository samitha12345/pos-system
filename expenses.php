<?php
require 'includes/bootstrap.php'; require 'includes/layout.php'; need('manager');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (post('act') === 'delete') { q('DELETE FROM expenses WHERE id=?', [(int)post('id')]); audit('expense_delete', '#' . post('id')); flash('Expense deleted.'); }
        else {
            if (post('category') === '' || (float)post('amount') <= 0) throw new Exception('Category and a positive amount are required');
            q('INSERT INTO expenses(category,amount,note,user_id,spent_on) VALUES(?,?,?,?,?)', [post('category'), (float)post('amount'), post('note'), user()['id'], post('spent_on') ?: date('Y-m-d')]);
            audit('expense_add', post('category') . ' ' . post('amount')); flash('Expense recorded.');
        }
    } catch (Throwable $x) { flash($x->getMessage(), 'bad'); }
    redirect('expenses.php');
}
$a = $_GET['a'] ?? date('Y-m-01'); $b = $_GET['b'] ?? date('Y-m-d');
$L = q('SELECT x.*,u.name uname FROM expenses x JOIN users u ON u.id=x.user_id WHERE x.spent_on BETWEEN ? AND ? ORDER BY x.spent_on DESC, x.id DESC', [$a, $b])->fetchAll();
$tot = array_sum(array_column($L, 'amount'));
head('Expenses'); ?>
<div class="card"><h3>Record expense</h3><form method="post" class="formgrid"><?= csrf_field() ?>
<label>Category *<input name="category" list="ecat" required><datalist id="ecat"><option>Rent</option><option>Salaries</option><option>Electricity</option><option>Water</option><option>Transport</option><option>Maintenance</option><option>Other</option></datalist></label>
<label>Amount *<input name="amount" type="number" step="0.01" min="0.01" required></label><label>Date<input name="spent_on" type="date" value="<?= date('Y-m-d') ?>"></label>
<label class="w2">Note<input name="note"></label><div class="actions"><button class="btn pri">Add</button></div></form></div>
<div class="card"><form class="row wrap"><input type="date" name="a" value="<?= e($a) ?>"><input type="date" name="b" value="<?= e($b) ?>"><button class="btn">Filter</button><div class="grow"></div><b>Total: <?= money($tot) ?></b></form></div>
<div class="card scroll"><table class="tbl"><tr><th>Date</th><th>Category</th><th>Note</th><th>By</th><th class="r">Amount</th><th></th></tr>
<?php foreach ($L as $x): ?><tr><td><?= e($x['spent_on']) ?></td><td><?= e($x['category']) ?></td><td><?= e($x['note']) ?></td><td><?= e($x['uname']) ?></td><td class="r"><?= money($x['amount']) ?></td>
<td class="r"><form method="post" class="inl"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= $x['id'] ?>"><button class="btn bad sm" data-confirm="Delete this expense?">✕</button></form></td></tr>
<?php endforeach; if (!$L) echo '<tr><td colspan="6" class="muted center">No expenses in this range</td></tr>'; ?></table></div>
<?php foot();
