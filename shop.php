<?php $title = 'Shop'; require 'includes/header.php';
$per = 12; $page_n = max(1, (int)($_GET['page'] ?? 1));
$cat = $_GET['cat'] ?? ''; $qs = trim($_GET['q'] ?? ''); $sort = $_GET['sort'] ?? 'new';
$min = $_GET['min'] ?? ''; $max = $_GET['max'] ?? '';
$where = ['1=1']; $par = [];
if ($cat !== '') { $where[] = 'c.slug = ?'; $par[] = $cat; }
if ($qs !== '') { $where[] = '(p.name LIKE ? OR p.description LIKE ?)'; $par[] = "%$qs%"; $par[] = "%$qs%"; }
$eff = 'IF(p.discount_price > 0, p.discount_price, p.price)';
if (is_numeric($min)) { $where[] = "$eff >= ?"; $par[] = $min; }
if (is_numeric($max)) { $where[] = "$eff <= ?"; $par[] = $max; }
$order = ['new' => 'p.id DESC', 'low' => "$eff ASC", 'high' => "$eff DESC", 'name' => 'p.name ASC'][$sort] ?? 'p.id DESC';
$w = implode(' AND ', $where);
$total = (int)q("SELECT COUNT(*) FROM products p JOIN categories c ON c.id=p.category_id WHERE $w", $par)->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
$rows = q(SELECT_PRODUCT . " WHERE $w ORDER BY $order LIMIT $per OFFSET " . (($page_n - 1) * $per), $par)->fetchAll();
$cats = q('SELECT * FROM categories ORDER BY id')->fetchAll();
$cname = 'All Products'; foreach ($cats as $c) if ($c['slug'] === $cat) $cname = $c['name'];
$qsb = fn($o = []) => http_build_query(array_filter(array_merge($_GET, $o), fn($v) => $v !== ''));
?>
<div class="page-head"><div class="container"><h1><?= e($cname) ?></h1><small><?= $total ?> product<?= $total === 1 ? '' : 's' ?> found</small></div></div>
<div class="container mt-4"><div class="row g-4">
<aside class="col-lg-3"><form class="card-box" method="get">
  <h5 class="brand">Filter</h5>
  <input type="hidden" name="q" value="<?= e($qs) ?>">
  <label class="form-label small fw-semibold mt-2">Category</label>
  <select name="cat" class="form-select"><option value="">All</option><?php foreach ($cats as $c): ?><option value="<?= e($c['slug']) ?>" <?= $cat === $c['slug'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
  <label class="form-label small fw-semibold mt-3">Price (USD)</label>
  <div class="d-flex gap-2"><input class="form-control" type="number" min="0" name="min" placeholder="Min" value="<?= e($min) ?>"><input class="form-control" type="number" min="0" name="max" placeholder="Max" value="<?= e($max) ?>"></div>
  <label class="form-label small fw-semibold mt-3">Sort by</label>
  <select name="sort" class="form-select"><?php foreach (['new' => 'Newest', 'low' => 'Price: low to high', 'high' => 'Price: high to low', 'name' => 'Name'] as $k => $v): ?><option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select>
  <button class="btn btn-brand w-100 mt-3">Apply filters</button>
  <a href="<?= url('shop.php') ?>" class="btn btn-link w-100">Clear</a></form></aside>
<div class="col-lg-9"><div class="row g-3">
<?php foreach ($rows as $p) { product_card($p); } if (!$rows) echo '<div class="col-12"><div class="card-box text-center">No products match your search. Try clearing the filters.</div></div>'; ?>
</div>
<?php if ($pages > 1): ?><nav class="mt-4"><ul class="pagination justify-content-center">
<?php for ($i = 1; $i <= $pages; $i++): ?><li class="page-item <?= $i === $page_n ? 'active' : '' ?>"><a class="page-link" href="?<?= e($qsb(['page' => $i])) ?>"><?= $i ?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
</div></div></div>
<?php require 'includes/footer.php'; ?>
