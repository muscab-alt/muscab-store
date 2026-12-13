<?php $title = 'About Us'; require 'includes/header.php'; ?>
<div class="page-head"><div class="container"><h1>About Us</h1></div></div>
<div class="container my-5"><div class="row g-4 align-items-center"><div class="col-lg-7">
<h2 class="brand">Fashion that fits life in Somalia</h2>
<p><?= e(setting('store_name')) ?> started with a simple idea: good clothing should be easy to find, fairly priced and delivered to your door. We stock men's and women's clothing, shoes and accessories chosen for quality and comfort.</p>
<p>Order online, pick your size and color, and pay with cash on delivery or mobile money. Our team confirms every order personally and you can track it from your account.</p>
<a class="btn btn-brand" href="<?= url('shop.php') ?>">Browse the shop</a></div>
<div class="col-lg-5"><div class="card-box"><h5 class="brand">Visit or contact us</h5><i class="bi bi-geo-alt"></i> <?= e(setting('address')) ?><br><i class="bi bi-telephone"></i> <?= e(setting('phone')) ?><br><i class="bi bi-envelope"></i> <?= e(setting('email')) ?></div></div></div></div>
<?php require 'includes/footer.php'; ?>
