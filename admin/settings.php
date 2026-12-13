<?php require 'inc.php'; $keys = ['store_name' => 'Store name', 'tagline' => 'Tagline', 'email' => 'Email', 'phone' => 'Phone', 'address' => 'Address', 'shipping_fee' => 'Delivery fee (USD)', 'free_shipping_over' => 'Free delivery over (USD)'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check();
    if (($_POST['action'] ?? '') === 'password') {
        $a = q('SELECT * FROM admins WHERE id=?', [$_SESSION['admin_id']])->fetch(); $n = $_POST['new'] ?? '';
        if (!password_verify($_POST['current'] ?? '', $a['password'])) flash('danger', 'Current password is incorrect.');
        elseif (strlen($n) < 8 || $n !== ($_POST['new2'] ?? '')) flash('danger', 'New password must be 8+ characters and match the confirmation.');
        else { q('UPDATE admins SET password=? WHERE id=?', [password_hash($n, PASSWORD_DEFAULT), $a['id']]); flash('success', 'Password changed.'); }
    } else {
        $bad = false; foreach (['shipping_fee', 'free_shipping_over'] as $k) if (!is_numeric($_POST[$k] ?? '') || $_POST[$k] < 0) $bad = true;
        if ($bad) flash('danger', 'Delivery amounts must be numbers.');
        else { foreach ($keys as $k => $_) q('INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)', [$k, mb_substr(trim($_POST[$k] ?? ''), 0, 255)]); flash('success', 'Settings saved.'); }
    }
    redirect('settings.php'); }
admin_header('Store Settings'); ?>
<div class="row g-3"><div class="col-lg-7"><form method="post" class="card-box"><?= csrf_field() ?><h5>Store information</h5>
<?php foreach ($keys as $k => $l): ?><label class="form-label mt-2"><?= $l ?></label><input class="form-control" name="<?= $k ?>" value="<?= e(setting($k)) ?>" required><?php endforeach; ?><button class="btn btn-brand mt-3">Save settings</button></form></div>
<div class="col-lg-5"><form method="post" class="card-box"><?= csrf_field() ?><input type="hidden" name="action" value="password"><h5>Change admin password</h5>
<input class="form-control mb-2" type="password" name="current" placeholder="Current password" required><input class="form-control mb-2" type="password" name="new" placeholder="New password (8+ characters)" required><input class="form-control mb-3" type="password" name="new2" placeholder="Confirm new password" required><button class="btn btn-brand">Change password</button></form></div></div>
<?php admin_footer();
