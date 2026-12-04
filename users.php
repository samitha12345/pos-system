<?php
require 'includes/bootstrap.php'; require 'includes/layout.php'; need('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $id = (int)post('id'); $role = in_array(post('role'), ['admin', 'manager', 'cashier']) ? post('role') : 'cashier'; $pw = $_POST['password'] ?? '';
        if (post('name') === '' || post('username') === '') throw new Exception('Name and username are required');
        if ($id) {
            if ($id === (int)user()['id'] && ($role !== 'admin' || empty($_POST['active']))) throw new Exception('You cannot demote or disable your own account');
            q('UPDATE users SET name=?,username=?,role=?,active=? WHERE id=?', [post('name'), post('username'), $role, empty($_POST['active']) ? 0 : 1, $id]);
            if ($pw !== '') { if (strlen($pw) < 6) throw new Exception('Password must be at least 6 characters'); q('UPDATE users SET password=? WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $id]); }
            audit('user_edit', '#' . $id . ' ' . post('username'));
        } else {
            if (strlen($pw) < 6) throw new Exception('Password must be at least 6 characters');
            q('INSERT INTO users(name,username,password,role) VALUES(?,?,?,?)', [post('name'), post('username'), password_hash($pw, PASSWORD_DEFAULT), $role]); audit('user_add', post('username'));
        }
        flash('User saved.');
    } catch (Throwable $x) { flash(($x instanceof PDOException && $x->getCode() == 23000) ? 'That username is already taken.' : $x->getMessage(), 'bad'); }
    redirect('users.php');
}
$E = isset($_GET['edit']) ? (q('SELECT * FROM users WHERE id=?', [(int)$_GET['edit']])->fetch() ?: []) : [];
$L = q('SELECT * FROM users ORDER BY active DESC, name')->fetchAll();
head('Users'); ?>
<div class="card"><h3><?= $E ? 'Edit user' : 'Add user' ?></h3><form method="post" class="formgrid"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $E['id'] ?? '' ?>">
<label>Full name *<input name="name" required value="<?= e($E['name'] ?? '') ?>"></label><label>Username *<input name="username" required value="<?= e($E['username'] ?? '') ?>" autocomplete="off"></label>
<label>Role<select name="role"><?php foreach (['cashier' => 'Cashier (POS only)', 'manager' => 'Manager (stock, reports)', 'admin' => 'Admin (everything)'] as $k => $v): ?><option value="<?= $k ?>" <?= ($E['role'] ?? 'cashier') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
<label><?= $E ? 'New password (leave blank to keep)' : 'Password * (min 6)' ?><input name="password" type="password" autocomplete="new-password" <?= $E ? '' : 'required' ?>></label>
<?php if ($E): ?><label class="chk"><input type="checkbox" name="active" value="1" <?= $E['active'] ? 'checked' : '' ?>> Active</label><?php endif; ?>
<div class="actions"><button class="btn pri">Save</button><?php if ($E): ?><a class="btn" href="users.php">Cancel</a><?php endif; ?></div></form></div>
<div class="card scroll"><table class="tbl"><tr><th>Name</th><th>Username</th><th>Role</th><th>Last login</th><th>Status</th><th></th></tr>
<?php foreach ($L as $u): ?><tr><td><?= e($u['name']) ?></td><td><?= e($u['username']) ?></td><td><span class="tag"><?= e($u['role']) ?></span></td><td><?= e($u['last_login'] ?: '—') ?></td><td><?= $u['active'] ? '<span class="tag ok">Active</span>' : '<span class="tag bad">Disabled</span>' ?></td><td class="r"><a class="btn sm" href="?edit=<?= $u['id'] ?>">Edit</a></td></tr><?php endforeach; ?></table></div>
<?php foot();
