<?php
require 'includes/bootstrap.php'; require 'includes/layout.php'; need('cashier');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (post('act') === 'delete') { need('manager'); q('UPDATE customers SET active=0 WHERE id=?', [(int)post('id')]); audit('customer_delete', '#' . post('id')); flash('Customer removed.'); }
        else {
            if (post('name') === '') throw new Exception('Name is required');
            $d = [post('name'), post('phone'), post('email'), post('address')];
            if ((int)post('id')) q('UPDATE customers SET name=?,phone=?,email=?,address=? WHERE id=?', [...$d, (int)post('id')]);
            else q('INSERT INTO customers(name,phone,email,address) VALUES(?,?,?,?)', $d);
            flash('Customer saved.');
        }
    } catch (Throwable $x) { flash($x->getMessage(), 'bad'); }
    redirect('customers.php');
}
$E = isset($_GET['edit']) ? (q('SELECT * FROM customers WHERE id=?', [(int)$_GET['edit']])->fetch() ?: []) : [];
$f = trim($_GET['q'] ?? ''); $par = []; $sql = "SELECT c.*, (SELECT COALESCE(SUM(total),0) FROM sales s WHERE s.customer_id=c.id AND s.status='done') spent,
 (SELECT COUNT(*) FROM sales s WHERE s.customer_id=c.id AND s.status='done') visits FROM customers c WHERE c.active=1";
if ($f !== '') { $sql .= ' AND (c.name LIKE ? OR c.phone LIKE ?)'; $par = ["%$f%", "%$f%"]; }
$L = q($sql . ' ORDER BY c.name LIMIT 500', $par)->fetchAll();
head('Customers'); ?>
<div class="card"><h3><?= $E ? 'Edit customer' : 'Add customer' ?></h3><form method="post" class="formgrid"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $E['id'] ?? '' ?>">
<label>Name *<input name="name" required value="<?= e($E['name'] ?? '') ?>"></label><label>Phone<input name="phone" value="<?= e($E['phone'] ?? '') ?>"></label>
<label>Email<input name="email" type="email" value="<?= e($E['email'] ?? '') ?>"></label><label class="w2">Address<input name="address" value="<?= e($E['address'] ?? '') ?>"></label>
<div class="actions"><button class="btn pri">Save</button><?php if ($E): ?><a class="btn" href="customers.php">Cancel</a><?php endif; ?></div></form></div>
<div class="card"><form class="row"><input name="q" class="grow" placeholder="Search name / phone" value="<?= e($f) ?>"><button class="btn">Search</button></form></div>
<div class="card scroll"><table class="tbl"><tr><th>Name</th><th>Phone</th><th>Email</th><th class="r">Visits</th><th class="r">Total spent</th><th class="r">Points</th><th></th></tr>
<?php foreach ($L as $c): ?><tr><td><?= e($c['name']) ?></td><td><?= e($c['phone']) ?></td><td><?= e($c['email']) ?></td><td class="r"><?= (int)$c['visits'] ?></td><td class="r"><?= money($c['spent']) ?></td><td class="r"><?= (int)$c['points'] ?></td>
<td class="r nowrap"><a class="btn sm" href="sales.php?customer=<?= $c['id'] ?>">History</a> <a class="btn sm" href="?edit=<?= $c['id'] ?>">Edit</a>
<?php if (rank() >= 2): ?><form method="post" class="inl"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn bad sm" data-confirm="Remove this customer?">✕</button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$L) echo '<tr><td colspan="7" class="muted center">No customers</td></tr>'; ?></table></div>
<?php foot();
