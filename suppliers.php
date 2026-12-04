<?php
require 'includes/bootstrap.php'; require 'includes/layout.php'; need('manager');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (post('act') === 'delete') { q('UPDATE suppliers SET active=0 WHERE id=?', [(int)post('id')]); flash('Supplier removed.'); }
        else {
            if (post('name') === '') throw new Exception('Name is required');
            $d = [post('name'), post('phone'), post('email'), post('address')];
            if ((int)post('id')) q('UPDATE suppliers SET name=?,phone=?,email=?,address=? WHERE id=?', [...$d, (int)post('id')]); else q('INSERT INTO suppliers(name,phone,email,address) VALUES(?,?,?,?)', $d);
            flash('Supplier saved.');
        }
    } catch (Throwable $x) { flash($x->getMessage(), 'bad'); }
    redirect('suppliers.php');
}
$E = isset($_GET['edit']) ? (q('SELECT * FROM suppliers WHERE id=?', [(int)$_GET['edit']])->fetch() ?: []) : [];
$L = q('SELECT s.*, (SELECT COALESCE(SUM(total),0) FROM purchases p WHERE p.supplier_id=s.id) bought FROM suppliers s WHERE s.active=1 ORDER BY s.name')->fetchAll();
head('Suppliers'); ?>
<div class="card"><h3><?= $E ? 'Edit supplier' : 'Add supplier' ?></h3><form method="post" class="formgrid"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $E['id'] ?? '' ?>">
<label>Name *<input name="name" required value="<?= e($E['name'] ?? '') ?>"></label><label>Phone<input name="phone" value="<?= e($E['phone'] ?? '') ?>"></label>
<label>Email<input name="email" value="<?= e($E['email'] ?? '') ?>"></label><label class="w2">Address<input name="address" value="<?= e($E['address'] ?? '') ?>"></label>
<div class="actions"><button class="btn pri">Save</button><?php if ($E): ?><a class="btn" href="suppliers.php">Cancel</a><?php endif; ?></div></form></div>
<div class="card scroll"><table class="tbl"><tr><th>Name</th><th>Phone</th><th>Email</th><th class="r">Total purchased</th><th></th></tr>
<?php foreach ($L as $s): ?><tr><td><?= e($s['name']) ?></td><td><?= e($s['phone']) ?></td><td><?= e($s['email']) ?></td><td class="r"><?= money($s['bought']) ?></td>
<td class="r nowrap"><a class="btn sm" href="?edit=<?= $s['id'] ?>">Edit</a> <form method="post" class="inl"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="btn bad sm" data-confirm="Remove supplier?">✕</button></form></td></tr>
<?php endforeach; if (!$L) echo '<tr><td colspan="5" class="muted center">No suppliers yet</td></tr>'; ?></table></div>
<?php foot();
