<?php require_once 'config/config.php';
$p = q(SELECT_PRODUCT . ' WHERE p.id = ?', [(int)($_GET['id'] ?? 0)])->fetch();
if (!$p) { http_response_code(404); $title = 'Not found'; require 'includes/header.php'; echo '<div class="container my-5"><div class="alert alert-warning">Product not found. <a href="' . url('shop.php') . '">Back to shop</a></div></div>'; require 'includes/footer.php'; exit; }
$title = $p['name'];
$imgs = q('SELECT filename FROM product_images WHERE product_id=? ORDER BY is_main DESC, id', [$p['id']])->fetchAll(PDO::FETCH_COLUMN);
$sizes = csv_list($p['sizes']); $colors = csv_list($p['colors']);
$rel = q(SELECT_PRODUCT . ' WHERE p.category_id = ? AND p.id <> ? ORDER BY RAND() LIMIT 4', [$p['category_id'], $p['id']])->fetchAll();
$sale = ($p['discount_price'] ?? 0) > 0;
require 'includes/header.php'; ?>
<div class="container mt-4"><div class="row g-5">
  <div class="col-md-6"><img id="mainImg" class="main-img" src="<?= e(img_url($imgs[0] ?? null)) ?>" alt="<?= e($p['name']) ?>">
    <div class="mt-3 d-flex gap-2 flex-wrap"><?php if (count($imgs) > 1) foreach ($imgs as $f): ?><img class="thumb" src="<?= e(img_url($f)) ?>" alt=""><?php endforeach; ?></div></div>
  <div class="col-md-6"><a href="<?= url('shop.php?cat=' . $p['cslug']) ?>" class="small"><?= e($p['cname']) ?></a>
    <h1 class="mt-1"><?= e($p['name']) ?></h1>
    <div class="fs-3 price"><?= money(price_now($p)) ?> <?php if ($sale): ?><del><?= money($p['price']) ?></del> <span class="badge bg-success">Save <?= round((1 - $p['discount_price'] / $p['price']) * 100) ?>%</span><?php endif; ?></div>
    <p class="mt-3"><?= nl2br(e($p['description'])) ?></p>
    <p><?= $p['stock'] > 0 ? '<span class="text-success fw-semibold"><i class="bi bi-check-circle"></i> In stock (' . (int)$p['stock'] . ' available)</span>' : '<span class="text-danger fw-semibold">Out of stock</span>' ?></p>
    <?php if ($p['stock'] > 0): ?>
    <form method="post" action="<?= url('cart.php') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= $p['id'] ?>">
      <?php if ($sizes): ?><div class="mb-3"><div class="fw-semibold mb-1">Size</div><?php foreach ($sizes as $i => $s): ?><label class="size-opt"><input type="radio" name="size" value="<?= e($s) ?>" <?= $i === 0 ? 'checked' : '' ?>><span><?= e($s) ?></span></label> <?php endforeach; ?></div><?php endif; ?>
      <?php if ($colors): ?><div class="mb-3"><div class="fw-semibold mb-1">Color</div><?php foreach ($colors as $i => $c): ?><label class="color-opt"><input type="radio" name="color" value="<?= e($c) ?>" <?= $i === 0 ? 'checked' : '' ?>><span><?= e($c) ?></span></label> <?php endforeach; ?></div><?php endif; ?>
      <div class="input-group mb-3" style="width:150px"><button type="button" class="btn btn-outline-secondary" data-qty="-1" data-target="qty">-</button>
        <input id="qty" name="qty" type="number" class="form-control text-center" value="1" min="1" max="<?= (int)$p['stock'] ?>"><button type="button" class="btn btn-outline-secondary" data-qty="1" data-target="qty">+</button></div>
      <button class="btn btn-brand btn-lg rounded-pill px-5"><i class="bi bi-cart-plus"></i> Add to Cart</button>
    </form><?php endif; ?>
  </div></div>
  <?php if ($rel): ?><h2 class="section-title mt-5 mb-4">You may also like</h2><div class="row g-3"><?php foreach ($rel as $r) product_card($r); ?></div><?php endif; ?>
</div>
<?php require 'includes/footer.php'; ?>
