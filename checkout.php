<?php require_once 'config/config.php'; require_user();
$uid = user_id(); $title = 'Checkout'; $errors = [];
$items = q('SELECT c.*, p.name, p.price, p.discount_price, p.stock FROM cart c JOIN products p ON p.id=c.product_id WHERE c.user_id=?', [$uid])->fetchAll();
if (!$items) { flash('warning', 'Your cart is empty.'); redirect(url('shop.php')); }
$sub = 0; foreach ($items as $i) $sub += price_now($i) * $i['qty'];
$ship = $sub >= (float)setting('free_shipping_over', '50') ? 0 : (float)setting('shipping_fee', '3'); $total = $sub + $ship;
$u = q('SELECT * FROM users WHERE id=?', [$uid])->fetch();
$f = ['name' => $u['name'], 'phone' => $u['phone'], 'city' => '', 'address' => '', 'notes' => '', 'method' => 'Cash on Delivery'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($f as $k => $_) $f[$k] = trim($_POST[$k] ?? '');
    if (mb_strlen($f['name']) < 2) $errors[] = 'Enter your full name.';
    if (!preg_match('/^[0-9+\s\-]{7,20}$/', $f['phone'])) $errors[] = 'Enter a valid phone number.';
    if ($f['city'] === '' || $f['address'] === '') $errors[] = 'City and delivery address are required.';
    if (!in_array($f['method'], ['Cash on Delivery', 'EVC Plus', 'eDahab'], true)) $errors[] = 'Choose a payment method.';
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            foreach ($items as $i) {
                $st = q('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?', [$i['qty'], $i['product_id'], $i['qty']]);
                if ($st->rowCount() === 0) throw new RuntimeException($i['name'] . ' does not have enough stock.');
            }
            $no = 'MF' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
            q('INSERT INTO orders (order_no,user_id,customer_name,phone,city,address,notes,subtotal,shipping,total) VALUES (?,?,?,?,?,?,?,?,?,?)',
                [$no, $uid, $f['name'], $f['phone'], $f['city'], $f['address'], $f['notes'], $sub, $ship, $total]);
            $oid = (int)$pdo->lastInsertId();
            foreach ($items as $i) q('INSERT INTO order_items (order_id,product_id,product_name,price,size,color,qty) VALUES (?,?,?,?,?,?,?)',
                [$oid, $i['product_id'], $i['name'], price_now($i), $i['size'], $i['color'], $i['qty']]);
            q('INSERT INTO payments (order_id,method,amount) VALUES (?,?,?)', [$oid, $f['method'], $total]);
            q('DELETE FROM cart WHERE user_id=?', [$uid]);
            $pdo->commit();
            flash('success', "Order $no placed! We will contact you to confirm.");
            redirect(url('orders.php?id=' . $oid));
        } catch (RuntimeException $ex) { $pdo->rollBack(); $errors[] = $ex->getMessage() . ' Please update your cart.'; }
    }
}
require 'includes/header.php'; ?>
<div class="page-head"><div class="container"><h1>Checkout</h1></div></div>
<div class="container mt-4"><?php foreach ($errors as $er) echo '<div class="alert alert-danger">' . e($er) . '</div>'; ?>
<form method="post" class="row g-4"><?= csrf_field() ?>
<div class="col-lg-7"><div class="card-box"><h4 class="brand mb-3">Delivery details</h4><div class="row g-3">
  <div class="col-md-6"><label class="form-label">Full name</label><input class="form-control" name="name" required value="<?= e($f['name']) ?>"></div>
  <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" required value="<?= e($f['phone']) ?>"></div>
  <div class="col-md-6"><label class="form-label">City</label><input class="form-control" name="city" required value="<?= e($f['city']) ?>"></div>
  <div class="col-md-6"><label class="form-label">Address</label><input class="form-control" name="address" required value="<?= e($f['address']) ?>"></div>
  <div class="col-12"><label class="form-label">Notes (optional)</label><textarea class="form-control" name="notes" rows="2"><?= e($f['notes']) ?></textarea></div></div>
  <h4 class="brand mt-4">Payment method</h4>
  <?php foreach (['Cash on Delivery', 'EVC Plus', 'eDahab'] as $m): ?><div class="form-check"><input class="form-check-input" type="radio" name="method" id="m<?= md5($m) ?>" value="<?= $m ?>" <?= $f['method'] === $m ? 'checked' : '' ?>><label class="form-check-label" for="m<?= md5($m) ?>"><?= $m ?></label></div><?php endforeach; ?>
  <small class="text-muted">For mobile money we will send payment instructions after you place the order.</small></div></div>
<div class="col-lg-5"><div class="card-box"><h4 class="brand">Your order</h4>
<?php foreach ($items as $i): ?><div class="d-flex justify-content-between small mb-1"><span><?= e($i['name']) ?> <?= e(trim($i['size'] . ' ' . $i['color'])) ?> x<?= $i['qty'] ?></span><span><?= money(price_now($i) * $i['qty']) ?></span></div><?php endforeach; ?><hr>
<div class="d-flex justify-content-between"><span>Subtotal</span><span><?= money($sub) ?></span></div>
<div class="d-flex justify-content-between"><span>Delivery</span><span><?= $ship ? money($ship) : 'Free' ?></span></div>
<div class="d-flex justify-content-between fs-5 fw-bold mt-2"><span>Total</span><span><?= money($total) ?></span></div>
<button class="btn btn-gold btn-lg w-100 mt-3">Place order</button></div></div></form></div>
<?php require 'includes/footer.php'; ?>
