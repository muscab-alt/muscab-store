<?php require 'inc.php'; admin_header('Dashboard');
$one = fn($s) => q($s)->fetchColumn();
$stats = [['Total Products', $one('SELECT COUNT(*) FROM products'), 'box-seam'], ['Total Orders', $one('SELECT COUNT(*) FROM orders'), 'receipt'],
  ['Total Customers', $one('SELECT COUNT(*) FROM users'), 'people'], ['Total Revenue', money($one("SELECT COALESCE(SUM(total),0) FROM orders WHERE status<>'Cancelled'")), 'cash-coin'],
  ['Pending Orders', $one("SELECT COUNT(*) FROM orders WHERE status='Pending'"), 'hourglass-split']];
$days = q("SELECT DATE(created_at) d, SUM(total) s FROM orders WHERE status<>'Cancelled' AND created_at >= CURDATE() - INTERVAL 13 DAY GROUP BY d")->fetchAll(PDO::FETCH_KEY_PAIR);
$labels = $vals = []; for ($i = 13; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i day")); $labels[] = date('M j', strtotime($d)); $vals[] = (float)($days[$d] ?? 0); }
$recent = q('SELECT * FROM orders ORDER BY id DESC LIMIT 6')->fetchAll();
$best = q("SELECT product_name, SUM(qty) n, SUM(qty*price) rev FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.status<>'Cancelled' GROUP BY product_name ORDER BY n DESC LIMIT 5")->fetchAll();
?><div class="row g-3 mb-4"><?php foreach ($stats as [$l, $v, $i]): ?><div class="col-6 col-xl"><div class="stat"><i class="bi bi-<?= $i ?> text-muted"></i> <small><?= $l ?></small><b><?= $v ?></b></div></div><?php endforeach; ?></div>
<div class="row g-3"><div class="col-xl-8"><div class="card-box"><h5>Sales, last 14 days</h5><canvas id="sales" height="110"></canvas></div></div>
<div class="col-xl-4"><div class="card-box"><h5>Best selling products</h5><?php if (!$best) echo '<p class="text-muted mb-0">No sales yet.</p>'; foreach ($best as $b): ?>
<div class="d-flex justify-content-between border-bottom py-2"><span><?= e($b['product_name']) ?></span><span class="text-muted"><?= $b['n'] ?> sold &middot; <?= money($b['rev']) ?></span></div><?php endforeach; ?></div></div>
<div class="col-12"><div class="card-box"><h5>Recent orders</h5><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th></tr></thead><tbody>
<?php foreach ($recent as $o): ?><tr><td><a href="orders.php?id=<?= $o['id'] ?>"><?= e($o['order_no']) ?></a></td><td><?= e($o['customer_name']) ?></td><td><?= money($o['total']) ?></td><td><span class="st st-<?= $o['status'] ?>"><?= $o['status'] ?></span></td><td><?= e(substr($o['created_at'], 0, 10)) ?></td></tr><?php endforeach; if (!$recent) echo '<tr><td colspan="5" class="text-muted">No orders yet.</td></tr>'; ?></tbody></table></div></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>new Chart(document.getElementById('sales'),{type:'line',data:{labels:<?= json_encode($labels) ?>,datasets:[{label:'Revenue (USD)',data:<?= json_encode($vals) ?>,borderColor:'#064E32',backgroundColor:'rgba(244,180,0,.25)',fill:true,tension:.35}]},options:{plugins:{legend:{display:false}}}});</script>
<?php admin_footer();
