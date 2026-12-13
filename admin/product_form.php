<?php require 'inc.php';
$id = (int)($_GET['id'] ?? 0); $errors = [];
$p = $id ? q('SELECT * FROM products WHERE id=?', [$id])->fetch() : null;
if ($id && !$p) { flash('danger', 'Product not found.'); redirect('products.php'); }
$p = $p ?: ['category_id' => 0, 'name' => '', 'description' => '', 'price' => '', 'discount_price' => '', 'sizes' => 'S,M,L,XL,XXL', 'colors' => '', 'stock' => 0, 'featured' => 0];
$cats = q('SELECT * FROM categories ORDER BY name')->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $d = ['category_id' => (int)($_POST['category_id'] ?? 0), 'name' => trim($_POST['name'] ?? ''), 'description' => trim($_POST['description'] ?? ''),
        'price' => $_POST['price'] ?? '', 'discount_price' => $_POST['discount_price'] ?? '', 'colors' => trim($_POST['colors'] ?? ''),
        'stock' => $_POST['stock'] ?? '', 'featured' => isset($_POST['featured']) ? 1 : 0];
    $okSizes = array_values(array_intersect(['S', 'M', 'L', 'XL', 'XXL'], (array)($_POST['sizes'] ?? []))); $d['sizes'] = implode(',', $okSizes);
    if ($d['name'] === '' || mb_strlen($d['name']) > 200) $errors[] = 'Product name is required (max 200 characters).';
    if (!q('SELECT 1 FROM categories WHERE id=?', [$d['category_id']])->fetch()) $errors[] = 'Choose a category.';
    if (!is_numeric($d['price']) || $d['price'] <= 0) $errors[] = 'Enter a valid price in USD.';
    if ($d['discount_price'] !== '' && (!is_numeric($d['discount_price']) || $d['discount_price'] <= 0 || $d['discount_price'] >= $d['price'])) $errors[] = 'Discount price must be lower than the price.';
    if (!ctype_digit((string)$d['stock'])) $errors[] = 'Stock must be a whole number (0 or more).';
    $d['discount_price'] = $d['discount_price'] === '' ? null : $d['discount_price'];
    $files = [];
    if (!empty($_FILES['images']['name'][0])) foreach ($_FILES['images']['name'] as $k => $_) if ($_FILES['images']['error'][$k] !== UPLOAD_ERR_NO_FILE)
        $files[] = ['name' => $_FILES['images']['name'][$k], 'tmp_name' => $_FILES['images']['tmp_name'][$k], 'size' => $_FILES['images']['size'][$k], 'error' => $_FILES['images']['error'][$k]];
    if (!$errors) {
        $saved = [];
        try {
            foreach ($files as $f) $saved[] = upload_image($f);
            $vals = [$d['category_id'], $d['name'], $d['description'], $d['price'], $d['discount_price'], $d['sizes'], $d['colors'], (int)$d['stock'], $d['featured']];
            if ($id) { q('UPDATE products SET category_id=?,name=?,description=?,price=?,discount_price=?,sizes=?,colors=?,stock=?,featured=? WHERE id=?', [...$vals, $id]); }
            else { q('INSERT INTO products (category_id,name,description,price,discount_price,sizes,colors,stock,featured) VALUES (?,?,?,?,?,?,?,?,?)', $vals); $id = (int)$pdo->lastInsertId(); }
            foreach ((array)($_POST['remove_img'] ?? []) as $iid) {
                $f = q('SELECT filename FROM product_images WHERE id=? AND product_id=?', [(int)$iid, $id])->fetchColumn();
                if ($f) { delete_image_file($f); q('DELETE FROM product_images WHERE id=?', [(int)$iid]); }
            }
            foreach ($saved as $f) q('INSERT INTO product_images (product_id,filename,is_main) VALUES (?,?,0)', [$id, $f]);
            if (!q('SELECT 1 FROM product_images WHERE product_id=? AND is_main=1', [$id])->fetch()) q('UPDATE product_images SET is_main=1 WHERE product_id=? ORDER BY id LIMIT 1', [$id]);
            if (!empty($_POST['main_img'])) { q('UPDATE product_images SET is_main=0 WHERE product_id=?', [$id]); q('UPDATE product_images SET is_main=1 WHERE id=? AND product_id=?', [(int)$_POST['main_img'], $id]); }
            flash('success', 'Product saved.'); redirect('products.php');
        } catch (RuntimeException $ex) { foreach ($saved as $f) delete_image_file($f); $errors[] = $ex->getMessage(); }
    }
    $p = array_merge($p, $d);
}
$imgs = $id ? q('SELECT * FROM product_images WHERE product_id=? ORDER BY is_main DESC,id', [$id])->fetchAll() : [];
admin_header($id ? 'Edit Product' : 'Add New Product'); foreach ($errors as $er) echo '<div class="alert alert-danger py-2">' . e($er) . '</div>';
$have = csv_list($p['sizes']); ?>
<form method="post" enctype="multipart/form-data" class="card-box"><?= csrf_field() ?><div class="row g-3">
<div class="col-md-8"><label class="form-label">Product name</label><input class="form-control" name="name" required value="<?= e($p['name']) ?>"></div>
<div class="col-md-4"><label class="form-label">Category</label><select class="form-select" name="category_id" required><option value="">Select...</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= (int)$p['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
<div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="4"><?= e($p['description']) ?></textarea></div>
<div class="col-md-3"><label class="form-label">Price (USD)</label><input class="form-control" type="number" step="0.01" min="0.01" name="price" required value="<?= e($p['price']) ?>"></div>
<div class="col-md-3"><label class="form-label">Discount price (USD)</label><input class="form-control" type="number" step="0.01" min="0" name="discount_price" value="<?= e($p['discount_price']) ?>"></div>
<div class="col-md-3"><label class="form-label">Stock quantity</label><input class="form-control" type="number" min="0" name="stock" required value="<?= e($p['stock']) ?>"></div>
<div class="col-md-3 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="featured" id="ft" <?= $p['featured'] ? 'checked' : '' ?>><label class="form-check-label" for="ft">Featured on home page</label></div></div>
<div class="col-md-6"><label class="form-label d-block">Sizes (leave empty for accessories)</label><?php foreach (['S', 'M', 'L', 'XL', 'XXL'] as $s): ?><div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="sizes[]" id="s<?= $s ?>" value="<?= $s ?>" <?= in_array($s, $have, true) ? 'checked' : '' ?>><label class="form-check-label" for="s<?= $s ?>"><?= $s ?></label></div><?php endforeach; ?></div>
<div class="col-md-6"><label class="form-label">Colors (comma separated)</label><input class="form-control" name="colors" placeholder="Black, White, Green" value="<?= e($p['colors']) ?>"></div>
<div class="col-12"><label class="form-label">Product images (JPG, PNG, WEBP, max 2 MB each)</label><input class="form-control" type="file" id="images" name="images[]" accept=".jpg,.jpeg,.png,.webp" multiple><div id="preview" class="mt-2"></div></div>
<?php if ($imgs): ?><div class="col-12"><label class="form-label">Current images</label><div class="d-flex flex-wrap gap-3"><?php foreach ($imgs as $im): ?><div class="text-center small"><img class="thumb" style="width:90px;height:90px" src="<?= e(img_url($im['filename'])) ?>" alt=""><br>
<label><input type="radio" name="main_img" value="<?= $im['id'] ?>" <?= $im['is_main'] ? 'checked' : '' ?>> Main</label><br><label class="text-danger"><input type="checkbox" name="remove_img[]" value="<?= $im['id'] ?>"> Remove</label></div><?php endforeach; ?></div></div><?php endif; ?>
<div class="col-12"><button class="btn btn-brand px-4">Save product</button> <a class="btn btn-link" href="products.php">Cancel</a></div></div></form>
<?php admin_footer();
