<?php require 'inc.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'delete') {
        $id = (int)$_POST['id'];
        foreach (q('SELECT filename FROM product_images WHERE product_id=?', [$id])->fetchAll(PDO::FETCH_COLUMN) as $f) delete_image_file($f);
        q('DELETE FROM products WHERE id=?', [$id]); flash('success', 'Product deleted.');
    }
    redirect('products.php');
}
admin_header('Manage Products');
$s = trim($_GET['s'] ?? ''); $c = (int)($_GET['c'] ?? 0); $stock = $_GET['stock'] ?? '';
$w = ['1=1']; $p = [];
if ($s !== '') { $w[] = 'p.name LIKE ?'; $p[] = "%$s%"; }
if ($c) { $w[] = 'p.category_id=?'; $p[] = $c; }
if ($stock === 'low') $w[] = 'p.stock <= 5';
$rows = q(SELECT_PRODUCT . ' WHERE ' . implode(' AND ', $w) . ' ORDER BY p.id DESC', $p)->fetchAll();
$cats = q('SELECT * FROM categories')->fetchAll(); ?>
<div class="card-box"><form class="row g-2 mb-3"><div class="col-md-4"><input class="form-control" name="s" placeholder="Search products" value="<?= e($s) ?>"></div>
<div class="col-md-3"><select class="form-select" name="c"><option value="0">All categories</option><?php foreach ($cats as $x): ?><option value="<?= $x['id'] ?>" <?= $c === (int)$x['id'] ? 'selected' : '' ?>><?= e($x['name']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><select class="form-select" name="stock"><option value="">Any stock</option><option value="low" <?= $stock === 'low' ? 'selected' : '' ?>>Low stock (5 or less)</option></select></div>
<div class="col-md-2 d-flex gap-2"><button class="btn btn-brand">Filter</button><a class="btn btn-gold" href="product_form.php">Add</a></div></form>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><img class="thumb" src="<?= e(img_url($r['img'])) ?>" alt=""></td><td class="fw-semibold"><?= e($r['name']) ?><?= $r['featured'] ? ' <span class="badge bg-warning text-dark">Featured</span>' : '' ?></td><td><?= e($r['cname']) ?></td>
<td><?= money(price_now($r)) ?><?= ($r['discount_price'] ?? 0) > 0 ? ' <del class="text-muted small">' . money($r['price']) . '</del>' : '' ?></td>
<td><span class="badge <?= $r['stock'] <= 5 ? 'bg-danger' : 'bg-success' ?>"><?= $r['stock'] ?></span></td>
<td class="text-nowrap"><a class="btn btn-sm btn-outline-brand" href="product_form.php?id=<?= $r['id'] ?>">Edit</a>
<form class="d-inline" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-danger" data-confirm="Delete this product and its images?">Delete</button></form></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="6" class="text-muted">No products found.</td></tr>'; ?></tbody></table></div></div>
<?php admin_footer();
