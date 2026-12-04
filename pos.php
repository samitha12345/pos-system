<?php
require 'includes/bootstrap.php'; require 'includes/layout.php'; need('cashier');
$prods = q('SELECT id,barcode,name,price,stock,unit,category_id c FROM products WHERE active=1 ORDER BY name')->fetchAll();
$cats = q('SELECT id,name FROM categories ORDER BY name')->fetchAll();
$custs = q('SELECT id,name,phone,points FROM customers WHERE active=1 ORDER BY name')->fetchAll();
$shift = q("SELECT id FROM shifts WHERE user_id=? AND status='open' LIMIT 1", [user()['id']])->fetch();
head('Point of Sale', true);
if (!$shift): ?>
<div class="alert warn">No cash shift is open. <?= setting('require_shift', '0') === '1' ? 'You must open one before selling.' : '' ?> <a href="shifts.php"><b>Open shift →</b></a></div>
<?php endif; ?>
<div class="posgrid">
  <section class="card posleft">
    <div class="row"><input id="s" class="grow" placeholder="🔍 Search name or scan barcode (F2)" autocomplete="off">
      <span class="muted small">Enter = add by barcode</span></div>
    <div class="chips" id="cats"></div>
    <div class="pgrid" id="pg"></div>
  </section>
  <section class="card cart">
    <div class="row"><input id="cu" class="grow" list="culist" placeholder="Customer (walk-in)"><button class="btn" id="cuAdd" type="button" title="New customer">＋</button><button class="btn ghost" id="cuClr" type="button">✕</button></div>
    <datalist id="culist"><?php foreach ($custs as $c): ?><option value="<?= e($c['name'] . ($c['phone'] ? ' · ' . $c['phone'] : '')) ?>" data-id="<?= $c['id'] ?>"></option><?php endforeach; ?></datalist>
    <div class="cartlist"><table id="cl"></table><div id="empty" class="muted center">Cart is empty</div></div>
    <div class="sum"><div><span>Subtotal</span><b id="sub">0.00</b></div>
      <div class="row"><span class="grow">Discount</span><input id="dc" type="number" min="0" step="0.01" class="w90" placeholder="0"><select id="dt" class="w60"><option value="a"><?= e(setting('currency', 'Rs.')) ?></option><option value="p">%</option></select></div>
      <div><span>Tax (<?= e(setting('tax_rate', '0')) ?>%)</span><b id="tx">0.00</b></div>
      <div class="total"><span>TOTAL</span><b id="tt">0.00</b></div></div>
    <div class="pay">
      <label>Cash<input id="pc" type="number" min="0" step="0.01"></label>
      <label>Card<input id="pk" type="number" min="0" step="0.01"></label>
      <label>QR<input id="pq" type="number" min="0" step="0.01"></label>
    </div>
    <div class="quick"><button type="button" class="btn sm" data-q="exact">Exact</button><button type="button" class="btn sm" data-q="100">+100</button><button type="button" class="btn sm" data-q="500">+500</button><button type="button" class="btn sm" data-q="1000">+1000</button><button type="button" class="btn sm" data-q="5000">+5000</button></div>
    <div class="sum"><div><span>Paid</span><b id="pdt">0.00</b></div><div class="chg"><span>Change</span><b id="ch">0.00</b></div></div>
    <button class="btn ok big" id="payBtn" type="button">✔ Complete Sale (F9)</button>
    <div class="row"><button class="btn grow" id="holdBtn" type="button">⏸ Hold (F4)</button><button class="btn grow" id="recallBtn" type="button">📂 Recall (F6)</button><button class="btn bad grow" id="clrBtn" type="button">🗑 Clear (F8)</button></div>
  </section>
</div>
<script>
const D = {
  products: <?= json_encode($prods) ?>, cats: <?= json_encode($cats) ?>, custs: <?= json_encode($custs) ?>,
  tax: <?= (float)setting('tax_rate', '0') ?>, csrf: "<?= csrf() ?>"
};
</script>
<?php foot('<script src="assets/pos.js"></script>');
