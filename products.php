<?php
require 'includes/bootstrap.php'; require 'includes/layout.php'; need('manager');

if (isset($_GET['export'])) {
    $rows = q("SELECT p.barcode,p.name,c.name category,p.unit,p.cost,p.price,p.stock,p.min_stock FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.active=1 ORDER BY p.name")->fetchAll();
    csv_out('products.csv', ['barcode', 'name', 'category', 'unit', 'cost', 'price', 'stock', 'min_stock'], $rows);
}
function cat_id(string $name): ?int {
    $name = trim($name); if ($name === '') return null;
    q('INSERT IGNORE INTO categories(name) VALUES(?)', [$name]);
    return (int)q('SELECT id FROM categories WHERE name=?', [$name])->fetchColumn();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = post('act');
    try {
        if ($a === 'save') {
            $id = (int)post('id'); $name = post('name');
            if ($name === '') throw new Exception('Product name is required');
            $price = (float)post('price'); $cost = (float)post('cost');
            if ($price < 0 || $cost < 0) throw new Exception('Price and cost cannot be negative');
            $d = [post('barcode') ?: null, $name, ((int)post('category_id')) ?: null, post('unit') ?: 'pcs', $cost, $price, (float)post('min_stock', '5')];
            if ($id) { q('UPDATE products SET barcode=?,name=?,category_id=?,unit=?,cost=?,price=?,min_stock=? WHERE id=?', [...$d, $id]); audit('product_edit', "#$id $name"); }
            else {
                q('INSERT INTO products(barcode,name,category_id,unit,cost,price,min_stock) VALUES(?,?,?,?,?,?,?)', $d);
                $nid = (int)db()->lastInsertId(); $open = (float)post('stock', '0');
                if ($open != 0) move_stock($nid, $open, 'opening', null, 'Opening stock');
                audit('product_add', "#$nid $name");
            }
            flash('Product saved.');
        } elseif ($a === 'delete') {
            q('UPDATE products SET active=0, barcode=NULL WHERE id=?', [(int)post('id')]); audit('product_delete', '#' . post('id')); flash('Product removed.');
        } elseif ($a === 'adjust') {
            $pid = (int)post('id'); $delta = (float)post('delta');
            if ($delta == 0) throw new Exception('Enter a quantity (use a minus sign to reduce)');
            db()->beginTransaction(); move_stock($pid, $delta, 'adjust', null, post('note') ?: 'Manual adjustment'); db()->commit();
            audit('stock_adjust', "#$pid $delta " . post('note')); flash('Stock adjusted.');
        } elseif ($a === 'cat_add') { cat_id(post('cname')); flash('Category added.'); }
        elseif ($a === 'cat_del') {
            q('UPDATE products SET category_id=NULL WHERE category_id=?', [(int)post('id')]); q('DELETE FROM categories WHERE id=?', [(int)post('id')]); flash('Category deleted.');
        } elseif ($a === 'import') {
            if (empty($_FILES['csv']['tmp_name'])) throw new Exception('Choose a CSV file');
            $h = fopen($_FILES['csv']['tmp_name'], 'r'); $hdr = array_map(fn($x) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', $x))), fgetcsv($h) ?: []);
            if (!in_array('name', $hdr)) throw new Exception('CSV needs a header row with at least: name, price');
            $new = $upd = 0; db()->beginTransaction();
            while (($r = fgetcsv($h)) !== false) {
                if (count($r) < 2) continue; $row = array_combine($hdr, array_pad(array_slice($r, 0, count($hdr)), count($hdr), ''));
                $name = trim($row['name'] ?? ''); if ($name === '') continue;
                $bc = trim($row['barcode'] ?? '') ?: null;
                $ex = $bc ? q('SELECT id FROM products WHERE barcode=?', [$bc])->fetch() : q('SELECT id FROM products WHERE name=? AND active=1', [$name])->fetch();
                $vals = [$name, cat_id($row['category'] ?? ''), trim($row['unit'] ?? '') ?: 'pcs', (float)($row['cost'] ?? 0), (float)($row['price'] ?? 0), (float)(($row['min_stock'] ?? '') !== '' ? $row['min_stock'] : 5)];
                if ($ex) { q('UPDATE products SET name=?,category_id=?,unit=?,cost=?,price=?,min_stock=?,active=1 WHERE id=?', [...$vals, $ex['id']]); $upd++; }
                else {
                    q('INSERT INTO products(name,category_id,unit,cost,price,min_stock,barcode) VALUES(?,?,?,?,?,?,?)', [...$vals, $bc]);
                    $nid = (int)db()->lastInsertId(); $st = (float)($row['stock'] ?? 0); if ($st != 0) move_stock($nid, $st, 'opening', null, 'CSV import'); $new++;
                }
            }
            db()->commit(); audit('product_import', "$new new, $upd updated"); flash("Import finished: $new new, $upd updated.");
        }
    } catch (Throwable $x) {
        if (db()->inTransaction()) db()->rollBack();
        flash(($x instanceof PDOException && $x->getCode() == 23000) ? 'That barcode is already used by another product.' : $x->getMessage(), 'bad');
    }
    redirect('products.php' . (isset($_GET['edit']) ? '' : ''));
}
$cats = q('SELECT * FROM categories ORDER BY name')->fetchAll();
$E = isset($_GET['edit']) ? (q('SELECT * FROM products WHERE id=?', [(int)$_GET['edit']])->fetch() ?: []) : [];
$f = trim($_GET['q'] ?? ''); $fc = (int)($_GET['cat'] ?? 0); $low = !empty($_GET['low']);
$sql = 'SELECT p.*,c.name cn FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.active=1'; $par = [];
if ($f !== '') { $sql .= ' AND (p.name LIKE ? OR p.barcode LIKE ?)'; $par[] = "%$f%"; $par[] = "%$f%"; }
if ($fc) { $sql .= ' AND p.category_id=?'; $par[] = $fc; }
if ($low) $sql .= ' AND p.stock<=p.min_stock';
$L = q($sql . ' ORDER BY p.name LIMIT 500', $par)->fetchAll();
head('Products'); ?>
<div class="card"><h3><?= $E ? 'Edit product' : 'Add product' ?></h3>
<form method="post" class="formgrid"><?= csrf_field() ?><input type="hidden" name="act" value="save"><input type="hidden" name="id" value="<?= $E['id'] ?? '' ?>">
  <label>Barcode<input name="barcode" value="<?= e($E['barcode'] ?? '') ?>"></label>
  <label class="w2">Name *<input name="name" required value="<?= e($E['name'] ?? '') ?>"></label>
  <label>Category<select name="category_id"><option value="">—</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= ($E['category_id'] ?? 0) == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
  <label>Unit<select name="unit"><?php foreach (['pcs', 'kg', 'g', 'l', 'ml', 'pack', 'box'] as $u): ?><option <?= ($E['unit'] ?? 'pcs') === $u ? 'selected' : '' ?>><?= $u ?></option><?php endforeach; ?></select></label>
  <label>Cost<input name="cost" type="number" step="0.01" min="0" value="<?= e($E['cost'] ?? '0') ?>"></label>
  <label>Selling price *<input name="price" type="number" step="0.01" min="0" required value="<?= e($E['price'] ?? '') ?>"></label>
  <?php if (!$E): ?><label>Opening stock<input name="stock" type="number" step="0.001" value="0"></label><?php endif; ?>
  <label>Low-stock alert at<input name="min_stock" type="number" step="0.001" value="<?= e($E['min_stock'] ?? '5') ?>"></label>
  <div class="actions"><button class="btn pri">Save</button><?php if ($E): ?><a class="btn" href="products.php">Cancel</a><?php endif; ?></div>
</form><?php if ($E): ?><p class="muted small">Stock quantity is changed with “Adjust” in the list (so every change is logged), or by a Purchase.</p><?php endif; ?></div>

<div class="card"><form class="row wrap" method="get"><input name="q" placeholder="Search name / barcode" value="<?= e($f) ?>">
  <select name="cat"><option value="0">All categories</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $fc == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
  <label class="chk"><input type="checkbox" name="low" value="1" <?= $low ? 'checked' : '' ?>> Low stock only</label>
  <button class="btn">Filter</button><div class="grow"></div><a class="btn" href="?export=1">⬇ Export CSV</a></form></div>

<div class="card scroll"><table class="tbl"><tr><th>Barcode</th><th>Name</th><th>Category</th><th class="r">Cost</th><th class="r">Price</th><th class="r">Margin</th><th class="r">Stock</th><th></th></tr>
<?php foreach ($L as $p): $mg = $p['price'] > 0 ? ($p['price'] - $p['cost']) / $p['price'] * 100 : 0; ?>
<tr><td><?= e($p['barcode']) ?></td><td><?= e($p['name']) ?></td><td><?= e($p['cn']) ?></td><td class="r"><?= number_format($p['cost'], 2) ?></td><td class="r"><?= number_format($p['price'], 2) ?></td><td class="r"><?= number_format($mg, 1) ?>%</td>
<td class="r <?= $p['stock'] <= $p['min_stock'] ? 'bad-t' : '' ?>"><b><?= qty($p['stock']) ?></b> <?= e($p['unit']) ?></td>
<td class="r nowrap"><details class="dd"><summary class="btn sm">Adjust</summary><form method="post" class="pop"><?= csrf_field() ?><input type="hidden" name="act" value="adjust"><input type="hidden" name="id" value="<?= $p['id'] ?>">
<input name="delta" type="number" step="0.001" placeholder="± qty" required><input name="note" placeholder="Reason"><button class="btn pri sm">Apply</button></form></details>
<a class="btn sm" href="?edit=<?= $p['id'] ?>">Edit</a>
<form method="post" class="inl"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn bad sm" data-confirm="Remove this product? Sales history is kept.">✕</button></form></td></tr>
<?php endforeach; if (!$L) echo '<tr><td colspan="8" class="muted center">No products found</td></tr>'; ?></table></div>

<div class="cols">
<div class="card"><h3>Categories</h3><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="act" value="cat_add"><input name="cname" class="grow" placeholder="New category" required><button class="btn pri">Add</button></form>
<table class="tbl"><?php foreach ($cats as $c): ?><tr><td><?= e($c['name']) ?></td><td class="r"><form method="post" class="inl"><?= csrf_field() ?><input type="hidden" name="act" value="cat_del"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn bad sm" data-confirm="Delete category? Products stay but become uncategorised.">✕</button></form></td></tr><?php endforeach; ?></table></div>
<div class="card"><h3>Import from CSV</h3><p class="muted small">Columns: <code>barcode,name,category,unit,cost,price,stock,min_stock</code> (only name is required). Existing items are matched by barcode (or name) and updated; stock is only set for new items. Tip: use “Export CSV” as a template.</p>
<form method="post" enctype="multipart/form-data" class="row"><?= csrf_field() ?><input type="hidden" name="act" value="import"><input type="file" name="csv" accept=".csv" required><button class="btn pri">Import</button></form></div>
</div>
<?php foot();
