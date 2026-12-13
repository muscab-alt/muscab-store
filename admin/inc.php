
<?php
require_once __DIR__ . '/../config/config.php';
require_admin();

function admin_header(string $title): void {
    $cur = basename($_SERVER['PHP_SELF']);

    $unread = (int)q('SELECT COUNT(*) FROM messages WHERE is_read=0')->fetchColumn();

    // Admin Sidebar Navigation
    $nav = [
        'index.php' => ['Dashboard', 'speedometer2'],
        'products.php' => ['Manage Products', 'box-seam'],
        'product_form.php' => ['Add New Product', 'plus-circle'],
        'categories.php' => ['Categories', 'tags'],
        'orders.php' => ['Manage Orders', 'receipt'],
        'customers.php' => ['Customers', 'people'],
        'payments.php' => ['Payments', 'credit-card'],
        'reports.php' => ['Reports & Analytics', 'bar-chart-line'],
        'messages.php' => ['Messages', 'envelope'],
        'settings.php' => ['Store Settings', 'gear']
    ];

    echo '<!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>' . e($title) . ' | Admin</title>

        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

        <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">

        <link href="' . url('assets/css/style.css') . '" rel="stylesheet">

    </head>
    <body>

    <div class="adm">

        <aside class="side">

            <a class="brand text-decoration-none" href="index.php">
                Muscab <span>Admin</span>
            </a>

            <nav>';

    foreach ($nav as $f => [$l, $i]) {

        $on = (
            $cur === $f &&
            !($f === 'product_form.php' && isset($_GET['id']))
        ) || (
            $f === 'products.php' &&
            $cur === 'product_form.php' &&
            isset($_GET['id'])
        );

        echo '<a class="l ' . ($on ? 'on' : '') . '" href="' . $f . '">
            <i class="bi bi-' . $i . '"></i>
            ' . $l;

        if ($f === 'messages.php' && $unread > 0) {
            echo ' <span class="badge bg-warning text-dark">' . $unread . '</span>';
        }

        echo '</a>';
    }

    echo '
        <a class="l" href="' . url() . '" target="_blank">
            <i class="bi bi-shop"></i> View Store
        </a>

        <a class="l" href="logout.php">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>

        </nav>
        </aside>

        <main>
            <h2 class="brand mb-3">' . e($title) . '</h2>';

    show_flash();
}

function admin_footer(): void {
    echo '
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script src="' . url('assets/js/app.js') . '"></script>

    </body>
    </html>';
}

function delete_image_file(string $f): void {
    $p = ROOT . '/uploads/products/' . basename($f);

    if (is_file($p)) {
        @unlink($p);
    }
}
