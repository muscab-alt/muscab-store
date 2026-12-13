<?php require_once 'config/config.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); require_user();
    $a = $_POST['action'] ?? ''; $uid = user_id();
    if ($a === 'add') {
        $pid = (int)($_POST['product_id'] ?? 0); $qty = max(1, (int)($_POST['qty'] ?? 1));
        $p = q('SELECT * FROM products WHERE id=?', [$pid])->fetch();
        $size = trim($_POST['size'] ?? ''); $color = trim($_POST['color'] ?? '');
        if (!$p || $p['stock'] < 1) flash('danger', 'This product is not available.');
        elseif (($size !== '' && !in_array($size, csv_list($p['sizes']), true)) || ($color !== '' && !in_array($color, csv_list($p['colors']), true))) flash('danger', 'Please choose a valid size and color.');
        else {
            $have = (int)q('SELECT COALESCE(SUM(qty),0) FROM cart WHERE user_id=? AND product_id=? AND size=? AND color=?', [$uid, $pid, $size, $color])->fetchColumn();
            $new = min($have + $qty, (int)$p['stock']);
            q('INSERT INTO cart (user_id,product_id,size,color,qty) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE qty=VALUES(qty)', [$uid, $pid, $size, $color, $new]);
            flash('success', $p['name'] . ' added to your cart.');
        }
        redirect($_POST['back'] ?? ($_SERVER['HTTP_REFERER'] ?? url('cart.php')));
    }
    if ($a === 'update') {
        foreach ((array)($_POST['qty'] ?? []) as $id => $n) {
            $row = q('SELECT c.id, p.stock FROM cart c JOIN products p ON p.id=c.product_id WHERE c.id=? AND c.user_id=?', [(int)$id, $uid])->fetch();
            if ($row) q('UPDATE cart SET qty=? WHERE id=?', [max(1, min((int)$n, max(1, (int)$row['stock']))), $row['id']]);
        }
        flash('success', 'Cart updated.');
    }
    if ($a === 'remove') { q('DELETE FROM cart WHERE id=? AND user_id=?', [(int)($_POST['id'] ?? 0), $uid]); flash('success', 'Item removed.'); }
    redirect(url('cart.php'));
}
$title = 'Shopping Cart'; require_user();
$items = q('SELECT c.*, p.name, p.price, p.discount_price, p.stock, (SELECT filename FROM product_images WHERE product_id=p.id ORDER BY is_main DESC,id LIMIT 1) img FROM cart c JOIN products p ON p.id=c.product_id WHERE c.user_id=? ORDER BY c.id', [user_id()])->fetchAll();
$sub = 0; foreach ($items as $i) $sub += price_now($i) * $i['qty'];
$ship = $items ? ($sub >= (float)setting('free_shipping_over', '50') ? 0 : (float)setting('shipping_fee', '3')) : 0;
require 'includes/header.php'; ?>
<div class="page-head"><div class="container"><h1>Shopping Cart</h1></div></div>
<div class="container mt-4">
<?php if (!$items): ?><div class="card-box text-center py-5"><i class="bi bi-cart-x fs-1 text-muted"></i><p class="mt-2">Your cart is empty.</p><a class="btn btn-brand" href="<?= url('shop.php') ?>">Start shopping</a></div>
<?php else: ?><div class="row g-4"><div class="col-lg-8">
<form method="post" id="upd"><?= csrf_field() ?><input type="hidden" name="action" value="update"></form>
<div class="card-box p-0 table-responsive"><table class="table align-middle mb-0"><thead class="table-light"><tr><th>Product</th><th>Price</th><th style="width:110px">Qty</th><th>Total</th><th></th></tr></thead><tbody>
<?php foreach ($items as $i): ?><tr>
  <td><div class="d-flex gap-2 align-items-center"><img class="thumb" src="<?= e(img_url($i['img'])) ?>" alt=""><div><a class="fw-semibold" href="<?= url('product.php?id=' . $i['product_id']) ?>"><?= e($i['name']) ?></a><br><small class="text-muted"><?= e(trim($i['size'] . ' ' . $i['color'])) ?></small></div></div></td>
  <td><?= money(price_now($i)) ?></td>
  <td><input form="upd" type="number" min="1" max="<?= max(1, (int)$i['stock']) ?>" name="qty[<?= $i['id'] ?>]" value="<?= $i['qty'] ?>" class="form-control"></td>
  <td class="fw-semibold"><?= money(price_now($i) * $i['qty']) ?></td>
  <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= $i['id'] ?>"><button class="btn btn-sm btn-outline-danger" aria-label="Remove"><i class="bi bi-trash"></i></button></form></td></tr>
<?php endforeach; ?></tbody></table></div>
<button form="upd" class="btn btn-outline-brand mt-3"><i class="bi bi-arrow-repeat"></i> Update cart</button>
<a href="<?= url('shop.php') ?>" class="btn btn-link mt-3">Continue shopping</a></div>
<div class="col-lg-4"><div class="card-box"><h4 class="brand">Order summary</h4>
  <div class="d-flex justify-content-between"><span>Subtotal</span><span><?= money($sub) ?></span></div>
  <div class="d-flex justify-content-between"><span>Delivery</span><span><?= $ship ? money($ship) : 'Free' ?></span></div><hr>
  <div class="d-flex justify-content-between fs-5 fw-bold"><span>Total</span><span><?= money($sub + $ship) ?></span></div>
  <a href="<?= url('checkout.php') ?>" class="btn btn-gold w-100 mt-3 btn-lg">Proceed to checkout</a></div></div></div>
<?php endif; ?></div>
<?php require 'includes/footer.php'; ?>
