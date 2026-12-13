<?php require_once __DIR__ . '/../config/config.php'; $err = '';
if (!empty($_SESSION['admin_id'])) redirect('index.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = q('SELECT * FROM admins WHERE email=?', [strtolower(trim($_POST['email'] ?? ''))])->fetch();
    if ($a && password_verify($_POST['password'] ?? '', $a['password'])) {
        session_regenerate_id(true); $_SESSION['admin_id'] = (int)$a['id']; $_SESSION['admin_name'] = $a['name']; redirect('index.php');
    }
    $err = 'Incorrect email or password.'; usleep(500000);
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<link href="<?= url('assets/css/style.css') ?>" rel="stylesheet"></head>
<body style="background:var(--green)" class="d-flex align-items-center min-vh-100"><div class="container" style="max-width:420px"><div class="card-box">
<h2 class="brand text-center">Muscab <span style="color:var(--gold)">Admin</span></h2>
<?php if ($err) echo '<div class="alert alert-danger">' . e($err) . '</div>'; ?>
<form method="post"><?= csrf_field() ?><label class="form-label">Email</label><input class="form-control mb-3" type="email" name="email" required>
<label class="form-label">Password</label><input class="form-control mb-3" type="password" name="password" required>
<button class="btn btn-brand w-100">Sign in</button></form></div></div></body></html>
