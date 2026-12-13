<?php require_once 'config/config.php'; $title = 'Register'; $errors = []; $f = ['name' => '', 'email' => '', 'phone' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); foreach ($f as $k => $_) $f[$k] = trim($_POST[$k] ?? ''); $f['email'] = strtolower($f['email']); $pw = $_POST['password'] ?? '';
    if (mb_strlen($f['name']) < 2) $errors[] = 'Enter your name.';
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
    if (!preg_match('/^[0-9+\s\-]{7,20}$/', $f['phone'])) $errors[] = 'Enter a valid phone number.';
    if (strlen($pw) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($pw !== ($_POST['password2'] ?? '')) $errors[] = 'Passwords do not match.';
    if (!$errors && q('SELECT id FROM users WHERE email=?', [$f['email']])->fetch()) $errors[] = 'That email is already registered. Try logging in.';
    if (!$errors) {
        q('INSERT INTO users (name,email,phone,password) VALUES (?,?,?,?)', [$f['name'], $f['email'], $f['phone'], password_hash($pw, PASSWORD_DEFAULT)]);
        session_regenerate_id(true); $_SESSION['user_id'] = (int)$pdo->lastInsertId(); $_SESSION['user_name'] = $f['name'];
        flash('success', 'Account created. Welcome!'); redirect(url());
    }
}
require 'includes/header.php'; ?>
<div class="container my-5" style="max-width:520px"><div class="card-box"><h2 class="brand text-center">Create account</h2>
<?php foreach ($errors as $er) echo '<div class="alert alert-danger py-2">' . e($er) . '</div>'; ?>
<form method="post"><?= csrf_field() ?>
<label class="form-label">Full name</label><input class="form-control mb-3" name="name" required value="<?= e($f['name']) ?>">
<label class="form-label">Email</label><input class="form-control mb-3" type="email" name="email" required value="<?= e($f['email']) ?>">
<label class="form-label">Phone</label><input class="form-control mb-3" name="phone" required value="<?= e($f['phone']) ?>">
<div class="row"><div class="col"><label class="form-label">Password</label><input class="form-control mb-3" type="password" name="password" required minlength="6"></div>
<div class="col"><label class="form-label">Confirm</label><input class="form-control mb-3" type="password" name="password2" required></div></div>
<button class="btn btn-brand w-100">Register</button></form>
<p class="text-center mt-3 mb-0">Already registered? <a href="<?= url('login.php') ?>">Log in</a></p></div></div>
<?php require 'includes/footer.php'; ?>
