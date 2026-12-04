<?php
require 'includes/bootstrap.php'; require 'includes/layout.php'; need('admin');
$L = q('SELECT a.*,u.username FROM audit_log a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 300')->fetchAll();
head('Activity Log'); ?>
<div class="card scroll"><table class="tbl"><tr><th>Time</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr>
<?php foreach ($L as $r): ?><tr><td><?= e($r['created_at']) ?></td><td><?= e($r['username'] ?: '—') ?></td><td><span class="tag"><?= e($r['action']) ?></span></td><td><?= e($r['detail']) ?></td><td class="muted"><?= e($r['ip']) ?></td></tr><?php endforeach; ?></table></div>
<?php foot();
