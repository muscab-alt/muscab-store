<?php require_once 'config/config.php'; $title = 'Login'; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $email = strtolower(trim($_POST['email'] ?? ''));
    $u = q('SELECT * FROM users WHERE email=?', [$email])->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true); $_SESSION['user_id'] = (int)$u['id']; $_SESSION['user_name'] = $u['name'];
        $next = basename($_GET['next'] ?? 'index.php'); if (!preg_match('/^[a-z_]+\.php$/', $next)) $next = 'index.php';
        flash('success', 'Welcome back, ' . $u['name'] . '!'); redirect(url($next));
    }
    $err = 'Incorrect email or password.';
}
require 'includes/header.php'; ?>
<div class="container my-5" style="max-width:460px"><div class="card-box"><h2 class="brand text-center">Login</h2>
<?php if ($err) echo '<div class="alert alert-danger">' . e($err) . '</div>'; ?>
<form method="post"><?= csrf_field() ?><label class="form-label">Email</label><input class="form-control mb-3" type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
<label class="form-label">Password</label><input class="form-control mb-3" type="password" name="password" required>
<button class="btn btn-brand w-100">Log in</button></form>
<p class="text-center mt-3 mb-0">New here? <a href="<?= url('register.php') ?>">Create an account</a></p></div></div>
<?php require 'includes/footer.php'; ?>
