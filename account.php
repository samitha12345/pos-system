<?php
require 'includes/bootstrap.php'; require 'includes/layout.php'; need();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $row = q('SELECT password FROM users WHERE id=?', [user()['id']])->fetch();
    $new = $_POST['new'] ?? '';
    if (!password_verify($_POST['old'] ?? '', $row['password'])) flash('Current password is wrong.', 'bad');
    elseif (strlen($new) < 6) flash('New password must be at least 6 characters.', 'bad');
    elseif ($new !== ($_POST['new2'] ?? '')) flash('New passwords do not match.', 'bad');
    else { q('UPDATE users SET password=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), user()['id']]); audit('password_change'); flash('Password changed.'); }
    redirect('account.php');
}
head('My Account'); ?>
<div class="card narrow"><h3>Change password</h3><form method="post" class="stack"><?= csrf_field() ?>
<label>Current password<input type="password" name="old" required></label>
<label>New password<input type="password" name="new" required minlength="6"></label>
<label>Repeat new password<input type="password" name="new2" required></label>
<button class="btn pri">Update password</button></form></div>
<?php foot();
