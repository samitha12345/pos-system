<?php
require 'includes/bootstrap.php'; require 'includes/layout.php'; need('admin');
$fields = [
    'shop_name' => ['Shop name', 'text'], 'address' => ['Address (on receipt)', 'text'], 'phone' => ['Phone', 'text'], 'currency' => ['Currency symbol', 'text'],
    'tax_rate' => ['Tax / VAT rate (%)', 'number'], 'invoice_prefix' => ['Invoice prefix', 'text'], 'receipt_footer' => ['Receipt footer message', 'text'],
    'max_discount_cashier' => ['Max discount a cashier may give (%)', 'number'], 'points_per_amount' => ['Spend needed for 1 loyalty point', 'number'],
];
$flags = ['allow_negative_stock' => 'Allow selling when stock is 0 / insufficient', 'require_shift' => 'Cashiers must open a cash shift before selling'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = db()->prepare('REPLACE INTO settings(k,v) VALUES(?,?)');
    foreach ($fields as $k => [$l, $t]) $st->execute([$k, post($k)]);
    foreach ($flags as $k => $l) $st->execute([$k, empty($_POST[$k]) ? '0' : '1']);
    audit('settings_update'); flash('Settings saved.'); redirect('settings.php');
}
head('Settings'); ?>
<div class="card narrow"><form method="post" class="stack"><?= csrf_field() ?>
<?php foreach ($fields as $k => [$l, $t]): ?><label><?= $l ?><input name="<?= $k ?>" type="<?= $t ?>" <?= $t === 'number' ? 'step="0.01" min="0"' : '' ?> value="<?= e(setting($k)) ?>"></label><?php endforeach; ?>
<?php foreach ($flags as $k => $l): ?><label class="chk"><input type="checkbox" name="<?= $k ?>" value="1" <?= setting($k) === '1' ? 'checked' : '' ?>> <?= $l ?></label><?php endforeach; ?>
<button class="btn pri">Save settings</button></form></div>
<div class="card narrow"><h3>Backup</h3><p class="muted">Regularly export the <b><?= e(DB_NAME) ?></b> database from phpMyAdmin (Export → Quick → Go) and keep a copy on a USB drive or cloud storage.</p></div>
<?php foot();
