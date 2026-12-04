<?php
require 'includes/bootstrap.php'; require 'includes/layout.php'; need('manager');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pid = $_POST['pid'] ?? []; $qt = $_POST['qty'] ?? []; $cs = $_POST['cost'] ?? []; $lines = [];
        foreach ($pid as $k => $id) { $n = (float)($qt[$k] ?? 0); if ((int)$id && $n > 0) $lines[] = [(int)$id, $n, max(0, (float)($cs[$k] ?? 0))]; }
        if (!$lines) throw new Exception('Add at least one product line with a quantity');
        $db = db(); $db->beginTransaction();
        $tot = 0; foreach ($lines as $l) $tot += round($l[1] * $l[2], 2);
        q('INSERT INTO purchases(supplier_id,ref,total,note,user_id) VALUES(?,?,?,?,?)', [((int)post('supplier_id')) ?: null, post('ref'), $tot, post('note'), user()['id']]);
        $purId = (int)$db->lastInsertId();
        foreach ($lines as [$id, $n, $c]) {
            q('INSERT INTO purchase_items(purchase_id,product_id,qty,cost) VALUES(?,?,?,?)', [$purId, $id, $n, $c]);
            move_stock($id, $n, 'purchase', $purId, 'Purchase #' . $purId);
            if ($c > 0) q('UPDATE products SET cost=? WHERE id=?', [$c, $id]);
        }
        $db->commit(); audit('purchase', "#$purId total $tot"); flash('Purchase saved and stock updated.');
    } catch (Throwable $x) { if (db()->inTransaction()) db()->rollBack(); flash($x->getMessage(), 'bad'); }
    redirect('purchases.php');
}
$sup = q('SELECT id,name FROM suppliers WHERE active=1 ORDER BY name')->fetchAll();
$prods = q('SELECT id,name,cost,unit FROM products WHERE active=1 ORDER BY name')->fetchAll();
$L = q('SELECT p.*,s.name sname,u.name uname FROM purchases p LEFT JOIN suppliers s ON s.id=p.supplier_id JOIN users u ON u.id=p.user_id ORDER BY p.id DESC LIMIT 50')->fetchAll();
$items = [];
if ($L) { $ids = implode(',', array_map('intval', array_column($L, 'id')));
  foreach (q("SELECT pi.*,pr.name FROM purchase_items pi JOIN products pr ON pr.id=pi.product_id WHERE pi.purchase_id IN ($ids)")->fetchAll() as $r) $items[$r['purchase_id']][] = $r; }
head('Purchases (Stock In)'); ?>
<div class="card"><h3>New purchase / goods received</h3>
<form method="post" id="pf"><?= csrf_field() ?>
<div class="formgrid"><label>Supplier<select name="supplier_id"><option value="">—</option><?php foreach ($sup as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></label>
<label>Invoice / reference<input name="ref"></label><label class="w2">Note<input name="note"></label></div>
<table class="tbl" id="lines"><tr><th>Product</th><th style="width:120px">Qty</th><th style="width:140px">Unit cost</th><th class="r" style="width:120px">Line total</th><th></th></tr></table>
<div class="row" style="margin-top:10px"><button class="btn" type="button" id="addLine">＋ Add line</button><div class="grow"></div><b>Total: <span id="ptot">0.00</span></b><button class="btn pri">Save purchase</button></div></form></div>
<div class="card scroll"><h3>Recent purchases</h3><table class="tbl"><tr><th>#</th><th>Date</th><th>Supplier</th><th>Ref</th><th>By</th><th class="r">Total</th></tr>
<?php foreach ($L as $p): ?><tr><td><details><summary><?= $p['id'] ?></summary><ul class="small"><?php foreach ($items[$p['id']] ?? [] as $i): ?><li><?= e($i['name']) ?> — <?= qty($i['qty']) ?> × <?= number_format($i['cost'], 2) ?></li><?php endforeach; ?></ul></details></td>
<td><?= e($p['created_at']) ?></td><td><?= e($p['sname']) ?></td><td><?= e($p['ref']) ?></td><td><?= e($p['uname']) ?></td><td class="r"><?= money($p['total']) ?></td></tr>
<?php endforeach; if (!$L) echo '<tr><td colspan="6" class="muted center">No purchases yet</td></tr>'; ?></table></div>
<script>
const PR = <?= json_encode($prods) ?>;
const opts = '<option value="">— choose product —</option>' + PR.map(p => '<option value="' + p.id + '" data-c="' + p.cost + '">' + p.name.replace(/</g, '&lt;') + ' (' + p.unit + ')</option>').join('');
function addLine() {
  const tr = document.createElement('tr');
  tr.innerHTML = '<td><select name="pid[]">' + opts + '</select></td><td><input name="qty[]" type="number" step="0.001" min="0"></td><td><input name="cost[]" type="number" step="0.01" min="0"></td><td class="r lt">0.00</td><td><button type="button" class="btn ghost sm rm">✕</button></td>';
  document.getElementById('lines').appendChild(tr);
}
function recalc() {
  let t = 0;
  document.querySelectorAll('#lines tr').forEach((tr, i) => { if (!i) return; const q = +tr.querySelector('[name="qty[]"]').value || 0, c = +tr.querySelector('[name="cost[]"]').value || 0; tr.querySelector('.lt').textContent = (q * c).toFixed(2); t += q * c; });
  document.getElementById('ptot').textContent = t.toFixed(2);
}
document.getElementById('addLine').onclick = addLine;
document.getElementById('pf').addEventListener('input', e => {
  if (e.target.name === 'pid[]') { const o = e.target.selectedOptions[0]; e.target.closest('tr').querySelector('[name="cost[]"]').value = o && o.dataset.c ? o.dataset.c : ''; }
  recalc();
});
document.getElementById('pf').addEventListener('click', e => { if (e.target.classList.contains('rm')) { e.target.closest('tr').remove(); recalc(); } });
addLine();
</script>
<?php foot();
