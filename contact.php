<?php require_once 'config/config.php'; $title = 'Contact Us'; $errors = []; $f = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); foreach ($f as $k => $_) $f[$k] = trim($_POST[$k] ?? '');
    if (mb_strlen($f['name']) < 2) $errors[] = 'Enter your name.';
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
    if ($f['subject'] === '' || mb_strlen($f['subject']) > 150) $errors[] = 'Enter a subject (max 150 characters).';
    if (mb_strlen($f['message']) < 10) $errors[] = 'Message must be at least 10 characters.';
    if (!$errors) { q('INSERT INTO messages (name,email,subject,message) VALUES (?,?,?,?)', array_values($f)); flash('success', 'Thank you! Your message was sent.'); redirect(url('contact.php')); }
}
require 'includes/header.php'; ?>
<div class="page-head"><div class="container"><h1>Contact Us</h1></div></div>
<div class="container my-5"><div class="row g-4"><div class="col-lg-7"><div class="card-box">
<?php foreach ($errors as $er) echo '<div class="alert alert-danger py-2">' . e($er) . '</div>'; ?>
<form method="post"><?= csrf_field() ?><div class="row g-3">
<div class="col-md-6"><input class="form-control" name="name" placeholder="Your name" required value="<?= e($f['name']) ?>"></div>
<div class="col-md-6"><input class="form-control" type="email" name="email" placeholder="Your email" required value="<?= e($f['email']) ?>"></div>
<div class="col-12"><input class="form-control" name="subject" placeholder="Subject" required value="<?= e($f['subject']) ?>"></div>
<div class="col-12"><textarea class="form-control" name="message" rows="5" placeholder="How can we help?" required><?= e($f['message']) ?></textarea></div>
<div class="col-12"><button class="btn btn-brand px-4">Send message</button></div></div></form></div></div>
<div class="col-lg-5"><div class="card-box"><h5 class="brand">Store details</h5><p><i class="bi bi-geo-alt"></i> <?= e(setting('address')) ?></p><p><i class="bi bi-telephone"></i> <?= e(setting('phone')) ?></p><p class="mb-0"><i class="bi bi-envelope"></i> <?= e(setting('email')) ?></p></div></div></div></div>
<?php require 'includes/footer.php'; ?>
