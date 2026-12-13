<?php require 'inc.php'; admin_header('Customers'); $s = trim($_GET['s'] ?? '');
$rows = q('SELECT u.*, COUNT(o.id) n, COALESCE(SUM(CASE WHEN o.status<>\'Cancelled\' THEN o.total END),0) spent FROM users u LEFT JOIN orders o ON o.user_id=u.id WHERE u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? GROUP BY u.id ORDER BY u.id DESC', ["%$s%", "%$s%", "%$s%"])->fetchAll(); ?>
<div class="card-box"><form class="mb-3 d-flex gap-2"><input class="form-control" style="max-width:320px" name="s" placeholder="Search customers" value="<?= e($s) ?>"><button class="btn btn-brand">Search</button></form>
<div class="table-responsive"><table class="table"><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Orders</th><th>Spent</th><th>Joined</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e($r['email']) ?></td><td><?= e($r['phone']) ?></td><td><?= $r['n'] ?></td><td><?= money($r['spent']) ?></td><td><?= e(substr($r['created_at'], 0, 10)) ?></td></tr><?php endforeach; if (!$rows) echo '<tr><td colspan="6" class="text-muted">No customers yet.</td></tr>'; ?></tbody></table></div></div>
<?php admin_footer();
