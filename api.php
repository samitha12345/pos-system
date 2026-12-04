<?php
define('API_MODE', 1);
require 'includes/bootstrap.php';
need('cashier');
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$act = $_GET['a'] ?? '';

function create_sale(array $in): int {
    $u = user(); $db = db();
    $items = [];
    foreach (($in['items'] ?? []) as $i) {
        $id = (int)($i['id'] ?? 0); $n = round((float)($i['qty'] ?? 0), 3);
        if ($id && $n > 0) $items[$id] = ($items[$id] ?? 0) + $n;
    }
    if (!$items) throw new Exception('Cart is empty');
    $shift = q("SELECT id FROM shifts WHERE user_id=? AND status='open' LIMIT 1", [$u['id']])->fetchColumn();
    if (!$shift && setting('require_shift', '0') === '1') throw new Exception('Open a cash shift first (Cash Shifts page).');
    $db->beginTransaction();
    try {
        ksort($items); $sub = 0; $rows = [];
        foreach ($items as $id => $n) {
            $p = q('SELECT * FROM products WHERE id=? AND active=1 FOR UPDATE', [$id])->fetch();
            if (!$p) throw new Exception('A product in the cart no longer exists');
            if ((float)$p['stock'] < $n && setting('allow_negative_stock', '0') !== '1') throw new Exception('Not enough stock: ' . $p['name'] . ' (available ' . qty($p['stock']) . ')');
            $sub += round((float)$p['price'] * $n, 2); $rows[] = [$p, $n];
        }
        $sub = round($sub, 2);
        $dv = max(0, (float)($in['discount'] ?? 0));
        $dc = (($in['dtype'] ?? 'a') === 'p') ? $sub * min($dv, 100) / 100 : $dv;
        $dc = round(min($dc, $sub), 2);
        if (rank() < 2) {
            $lim = (float)setting('max_discount_cashier', '10');
            if ($dc > $sub * $lim / 100 + 0.005) throw new Exception('Cashiers can give at most ' . $lim . '% discount');
        }
        $tax = round(($sub - $dc) * (float)setting('tax_rate', '0') / 100, 2);
        $total = round($sub - $dc + $tax, 2);
        $pay = []; $paid = 0;
        foreach (['cash', 'card', 'qr'] as $m) {
            $a = round(max(0, (float)($in['pay'][$m] ?? 0)), 2);
            if ($a > 0) { $pay[$m] = $a; $paid += $a; }
        }
        $paid = round($paid, 2);
        if ($paid < $total - 0.005) throw new Exception('Payment is less than the total');
        $change = round($paid - $total, 2);
        if ($change > ($pay['cash'] ?? 0) + 0.005) throw new Exception('Change can only be returned from the cash amount');
        if ($change > 0) $pay['cash'] = round($pay['cash'] - $change, 2);
        $cu = ((int)($in['customer'] ?? 0)) ?: null;
        q('INSERT INTO sales(invoice,user_id,shift_id,customer_id,subtotal,discount,tax,total,paid,change_amt) VALUES(?,?,?,?,?,?,?,?,?,?)',
            ['TMP', $u['id'], $shift ?: null, $cu, $sub, $dc, $tax, $total, $paid, $change]);
        $sid = (int)$db->lastInsertId();
        q('UPDATE sales SET invoice=? WHERE id=?', [setting('invoice_prefix', 'INV-') . str_pad((string)$sid, 6, '0', STR_PAD_LEFT), $sid]);
        foreach ($rows as [$p, $n]) {
            q('INSERT INTO sale_items(sale_id,product_id,name,qty,price,cost) VALUES(?,?,?,?,?,?)', [$sid, $p['id'], $p['name'], $n, $p['price'], $p['cost']]);
            move_stock((int)$p['id'], -$n, 'sale', $sid);
        }
        foreach ($pay as $m => $a) if ($a > 0) q('INSERT INTO sale_payments(sale_id,method,amount) VALUES(?,?,?)', [$sid, $m, $a]);
        if ($cu) q('UPDATE customers SET points=points+? WHERE id=?', [(int)floor($total / max(1, (float)setting('points_per_amount', '100'))), $cu]);
        $db->commit();
        return $sid;
    } catch (Throwable $x) { if ($db->inTransaction()) $db->rollBack(); throw $x; }
}

try {
    switch ($act) {
        case 'sale':
            json_out(['ok' => true, 'id' => create_sale($in)]);
        case 'hold':
            if (empty($in['cart'])) throw new Exception('Cart is empty');
            q('INSERT INTO held_sales(user_id,label,data) VALUES(?,?,?)', [user()['id'], mb_substr(trim((string)($in['label'] ?? '')) ?: 'Bill', 0, 80), json_encode($in['cart'])]);
            json_out(['ok' => true]);
        case 'held':
            json_out(['ok' => true, 'rows' => q('SELECT h.id,h.label,h.created_at,u.name FROM held_sales h JOIN users u ON u.id=h.user_id ORDER BY h.id DESC LIMIT 30')->fetchAll()]);
        case 'recall':
            $r = q('SELECT * FROM held_sales WHERE id=?', [(int)($in['id'] ?? 0)])->fetch();
            if (!$r) throw new Exception('Held bill not found');
            if (!empty($in['delete'])) q('DELETE FROM held_sales WHERE id=?', [$r['id']]);
            json_out(['ok' => true, 'cart' => json_decode($r['data'], true)]);
        case 'customer_add':
            $n = trim((string)($in['name'] ?? '')); if ($n === '') throw new Exception('Name is required');
            q('INSERT INTO customers(name,phone) VALUES(?,?)', [$n, trim((string)($in['phone'] ?? ''))]);
            json_out(['ok' => true, 'id' => (int)db()->lastInsertId(), 'name' => $n, 'phone' => trim((string)($in['phone'] ?? ''))]);
        default:
            throw new Exception('Unknown action');
    }
} catch (Throwable $x) {
    json_out(['ok' => false, 'err' => $x->getMessage()]);
}
