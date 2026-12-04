<?php
require 'includes/bootstrap.php'; require 'includes/layout.php'; need('cashier');
function shift_cash(int $id): float {
    return (float)q("SELECT COALESCE(SUM(p.amount),0) FROM sale_payments p JOIN sales s ON s.id=p.sale_id WHERE s.shift_id=? AND s.status='done' AND p.method='cash'", [$id])->fetchColumn();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (post('act') === 'open') {
            if (q("SELECT COUNT(*) FROM shifts WHERE user_id=? AND status='open'", [user()['id']])->fetchColumn()) throw new Exception('You already have an open shift');
            q('INSERT INTO shifts(user_id,opening_cash) VALUES(?,?)', [user()['id'], max(0, (float)post('opening'))]); audit('shift_open', post('opening')); flash('Shift opened. Happy selling!');
        } else {
            $s = q("SELECT * FROM shifts WHERE id=? AND status='open'", [(int)post('id')])->fetch();
            if (!$s || ((int)$s['user_id'] !== (int)user()['id'] && rank() < 2)) throw new Exception('Cannot close this shift');
            $exp = (float)$s['opening_cash'] + shift_cash((int)$s['id']);
            q("UPDATE shifts SET status='closed', closed_at=NOW(), closing_cash=?, expected_cash=?, note=? WHERE id=?", [(float)post('closing'), $exp, post('note'), $s['id']]);
            audit('shift_close', '#' . $s['id'] . ' diff ' . ((float)post('closing') - $exp)); flash('Shift closed.');
        }
    } catch (Throwable $x) { flash($x->getMessage(), 'bad'); }
    redirect('shifts.php');
}
$mine = q("SELECT * FROM shifts WHERE user_id=? AND status='open' LIMIT 1", [user()['id']])->fetch();
$L = q('SELECT s.*,u.name uname FROM shifts s JOIN users u ON u.id=s.user_id' . (rank() < 2 ? ' WHERE s.user_id=' . (int)user()['id'] : '') . ' ORDER BY s.id DESC LIMIT 40')->fetchAll();
head('Cash Shifts'); ?>
<div class="card narrow"><?php if (!$mine): ?><h3>Open a shift</h3><form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="act" value="open">
<label>Opening cash in drawer<input name="opening" type="number" step="0.01" min="0" value="0" required></label><button class="btn pri">Open shift</button></form>
<?php else: $exp = (float)$mine['opening_cash'] + shift_cash((int)$mine['id']); ?><h3>Your shift is open</h3><p class="muted">Since <?= e($mine['opened_at']) ?> · Opening cash <?= money($mine['opening_cash']) ?><br>Expected cash in drawer now: <b><?= money($exp) ?></b></p>
<form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="act" value="close"><input type="hidden" name="id" value="<?= $mine['id'] ?>">
<label>Counted cash<input name="closing" type="number" step="0.01" min="0" required></label><label>Note<input name="note"></label><button class="btn bad" data-confirm="Close your shift?">Close shift</button></form><?php endif; ?></div>
<div class="card scroll"><h3>Shift history</h3><table class="tbl"><tr><th>#</th><th>Cashier</th><th>Opened</th><th>Closed</th><th class="r">Opening</th><th class="r">Expected</th><th class="r">Counted</th><th class="r">Difference</th><th></th></tr>
<?php foreach ($L as $s): $open = $s['status'] === 'open'; $ex = $open ? (float)$s['opening_cash'] + shift_cash((int)$s['id']) : (float)$s['expected_cash']; $df = $open ? null : (float)$s['closing_cash'] - $ex; ?>
<tr><td><?= $s['id'] ?></td><td><?= e($s['uname']) ?></td><td><?= e($s['opened_at']) ?></td><td><?= $open ? '<span class="tag ok">OPEN</span>' : e($s['closed_at']) ?></td><td class="r"><?= money($s['opening_cash']) ?></td><td class="r"><?= money($ex) ?></td>
<td class="r"><?= $open ? '—' : money($s['closing_cash']) ?></td><td class="r <?= $df !== null && abs($df) > 0.005 ? 'bad-t' : '' ?>"><?= $df === null ? '—' : money($df) ?></td>
<td class="r"><?php if ($open && $s['user_id'] != user()['id'] && rank() >= 2): ?><form method="post" class="pop2"><?= csrf_field() ?><input type="hidden" name="act" value="close"><input type="hidden" name="id" value="<?= $s['id'] ?>"><input name="closing" type="number" step="0.01" placeholder="Counted" required class="w90"><button class="btn bad sm" data-confirm="Force-close this shift?">Close</button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$L) echo '<tr><td colspan="9" class="muted center">No shifts yet</td></tr>'; ?></table></div>
<?php foot();
