<?php
declare(strict_types=1);
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// ---- Settings: adjust if your XAMPP differs ----
const DB_HOST = 'localhost', DB_NAME = 'muscap_store', DB_USER = 'root', DB_PASS = '';
define('ROOT', dirname(__DIR__));
define('BASE', '/muscap_store'); // URL folder under htdocs

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    exit('Database connection failed. Start MySQL in XAMPP and import database.sql.');
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function redirect(string $url): never { header('Location: ' . $url); exit; }
function money($n): string { return '$' . number_format((float)$n, 2); }
function url(string $p = ''): string { return BASE . '/' . ltrim($p, '/'); }

function q(string $sql, array $params = []): PDOStatement {
    global $pdo; $st = $pdo->prepare($sql); $st->execute($params); return $st;
}
function setting(string $key, string $default = ''): string {
    static $cache = null;
    if ($cache === null) $cache = q('SELECT `key`,`value` FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    return $cache[$key] ?? $default;
}

// ---- CSRF ----
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
        !hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(419); exit('Invalid or expired form token. Go back and try again.');
    }
}

// ---- Flash messages ----
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function show_flash(): void {
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) echo '<div class="alert alert-' . e($t) . ' alert-dismissible fade show" role="alert">' . e($m) . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    unset($_SESSION['flash']);
}

// ---- Auth ----
function user_id(): int { return (int)($_SESSION['user_id'] ?? 0); }
function require_user(): void {
    if (!user_id()) { flash('warning', 'Please log in to continue.'); redirect(url('login.php?next=' . urlencode(basename($_SERVER['PHP_SELF'])))); }
}
function require_admin(): void { if (empty($_SESSION['admin_id'])) redirect(url('admin/login.php')); }

// ---- Products ----
const SELECT_PRODUCT = 'SELECT p.*, c.name AS cname, c.slug AS cslug,
  (SELECT filename FROM product_images WHERE product_id = p.id ORDER BY is_main DESC, id LIMIT 1) AS img
  FROM products p JOIN categories c ON c.id = p.category_id';

function price_now(array $p): float { return (float)(($p['discount_price'] ?? 0) > 0 ? $p['discount_price'] : $p['price']); }
function img_url(?string $f): string { return $f ? url('uploads/products/' . $f) : url('assets/images/placeholder.svg'); }
function csv_list(?string $s): array { return array_values(array_filter(array_map('trim', explode(',', (string)$s)), 'strlen')); }
function cart_count(): int { return user_id() ? (int)q('SELECT COALESCE(SUM(qty),0) FROM cart WHERE user_id=?', [user_id()])->fetchColumn() : 0; }

function upload_image(array $f): string {
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed (error ' . $f['error'] . ').');
    if ($f['size'] > 2 * 1024 * 1024) throw new RuntimeException('Each image must be 2 MB or smaller.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext || !getimagesize($f['tmp_name'])) throw new RuntimeException('Only JPG, PNG or WEBP images are allowed.');
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], ROOT . '/uploads/products/' . $name)) throw new RuntimeException('Could not save the image. Check folder permissions.');
    return $name;
}

function product_card(array $p): void {
    $sale = ($p['discount_price'] ?? 0) > 0;
    $pct = $sale ? round((1 - $p['discount_price'] / $p['price']) * 100) : 0;
    $sizes = csv_list($p['sizes']); $colors = csv_list($p['colors']); ?>
    <div class="col-6 col-md-4 col-lg-3"><div class="pcard h-100">
      <a href="<?= url('product.php?id=' . $p['id']) ?>" class="pimg">
        <?php if ($sale): ?><span class="badge-sale">-<?= $pct ?>%</span><?php endif; ?>
        <img src="<?= e(img_url($p['img'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
      </a>
      <div class="pbody">
        <small class="text-muted"><?= e($p['cname']) ?></small>
        <a href="<?= url('product.php?id=' . $p['id']) ?>" class="pname"><?= e($p['name']) ?></a>
        <div class="price"><?= money(price_now($p)) ?> <?php if ($sale): ?><del><?= money($p['price']) ?></del><?php endif; ?></div>
        <?php if ($p['stock'] > 0): ?>
        <form method="post" action="<?= url('cart.php') ?>"><?= csrf_field() ?>
          <input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= $p['id'] ?>">
          <input type="hidden" name="size" value="<?= e($sizes[0] ?? '') ?>"><input type="hidden" name="color" value="<?= e($colors[0] ?? '') ?>">
          <input type="hidden" name="qty" value="1">
          <button class="btn btn-brand w-100"><i class="bi bi-cart-plus"></i> Add to Cart</button>
        </form>
        <?php else: ?><button class="btn btn-secondary w-100" disabled>Out of stock</button><?php endif; ?>
      </div></div></div>
<?php }
