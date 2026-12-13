<?php require 'inc.php';
function slugify(string $s): string { return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-') ?: 'cat-' . time(); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = $_POST['action'] ?? ''; $name = trim($_POST['name'] ?? ''); $id = (int)($_POST['id'] ?? 0);
    try {
        if ($a === 'add' || $a === 'edit') {
            if ($name === '' || mb_strlen($name) > 100) throw new RuntimeException('Enter a category name.');
            if ($a === 'add') q('INSERT INTO categories (name,slug) VALUES (?,?)', [$name, slugify($name)]);
            else q('UPDATE categories SET name=? WHERE id=?', [$name, $id]);
            flash('success', 'Category saved.');
        } elseif ($a === 'delete') {
            if (q('SELECT COUNT(*) FROM products WHERE category_id=?', [$id])->fetchColumn() > 0) throw new RuntimeException('Move or delete this category\'s products first.');
            q('DELETE FROM categories WHERE id=?', [$id]); flash('success', 'Category deleted.');
        }
    } catch (RuntimeException $ex) { flash('danger', $ex->getMessage()); } catch (PDOException $ex) { flash('danger', 'That category name already exists.'); }
    redirect('categories.php');
}
admin_header('Categories');
$rows = q('SELECT c.*, (SELECT COUNT(*) FROM products WHERE category_id=c.id) n FROM categories c ORDER BY id')->fetchAll(); ?>
<div class="row g-3"><div class="col-lg-4"><form method="post" class="card-box"><?= csrf_field() ?><input type="hidden" name="action" value="add"><h5>Add category</h5><input class="form-control mb-3" name="name" placeholder="Category name" required><button class="btn btn-brand">Add category</button></form></div>
<div class="col-lg-8"><div class="card-box"><table class="table align-middle mb-0"><thead><tr><th>Name</th><th>Products</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><form method="post" class="d-flex gap-2"><?= csrf_field() ?><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?= $r['id'] ?>"><input class="form-control" name="name" value="<?= e($r['name']) ?>"><button class="btn btn-outline-brand">Save</button></form></td><td><?= $r['n'] ?></td>
<td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-outline-danger" data-confirm="Delete this category?">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></div></div></div>
<?php admin_footer();
