
<?php
require_once __DIR__ . '/../config/config.php';

$page = basename($_SERVER['PHP_SELF']);
$cslug = $_GET['cat'] ?? '';

// Navigation links
$nav = [
    'index.php' => 'Home',
    'shop.php' => 'Shop',
    'shop.php?cat=men' => 'Men',
    'shop.php?cat=women' => 'Women',
    'shop.php?cat=shoes' => 'Shoes',
    'shop.php?cat=accessories' => 'Accessories',
    'shop.php?cat=bags' => 'Bags',
    'shop.php?cat=watches' => 'Watches',
    'shop.php?cat=hoodies' => 'Hoodies',
    'shop.php?cat=perfumes' => 'Perfumes',
    'about.php' => 'About',
    'contact.php' => 'Contact'
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>
<?= e(($title ?? 'Home') . ' | ' . setting('store_name', 'Muscab Fashion Store')) ?>
</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">

<link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">

</head>

<body>

<!-- TOP BAR -->
<div class="topbar">
    <div class="container d-flex justify-content-between flex-wrap gap-2">

        <span>
            <i class="bi bi-truck"></i>
            Free delivery on orders over
            <?= money(setting('free_shipping_over', '50')) ?>
        </span>

        <span>
            <i class="bi bi-envelope"></i>
            <?= e(setting('email')) ?>

            &nbsp;

            <i class="bi bi-telephone"></i>
            <?= e(setting('phone')) ?>
        </span>

    </div>
</div>


<!-- MAIN NAVBAR -->
<div class="navbar-main">

    <div class="container py-2 d-flex align-items-center gap-3 flex-wrap">

        <!-- BRAND -->
        <a href="<?= url() ?>" class="brand text-decoration-none">
            Muscab <span>Fashion</span>
        </a>

        <!-- SEARCH -->
        <form class="flex-grow-1 d-flex"
              action="<?= url('shop.php') ?>"
              style="max-width:520px">

            <input
                class="form-control rounded-start-pill"
                name="q"
                placeholder="Search for products..."
                value="<?= e($_GET['q'] ?? '') ?>"
            >

            <button class="btn btn-brand rounded-end-pill px-3">
                <i class="bi bi-search"></i>
            </button>

        </form>


        <!-- USER ACCOUNT AND CART -->
        <div class="ms-auto d-flex align-items-center gap-3">

            <?php if (user_id()): ?>

                <div class="dropdown">

                    <a class="dropdown-toggle fw-medium"
                       href="#"
                       data-bs-toggle="dropdown">

                        <i class="bi bi-person-circle"></i>

                        <?= e(explode(' ', $_SESSION['user_name'])[0]) ?>

                    </a>

                    <ul class="dropdown-menu dropdown-menu-end">

                        <li>
                            <a class="dropdown-item"
                               href="<?= url('orders.php') ?>">
                                My Orders
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item"
                               href="<?= url('logout.php') ?>">
                                Logout
                            </a>
                        </li>

                    </ul>

                </div>

            <?php else: ?>

                <a class="btn btn-gold btn-sm"
                   href="<?= url('login.php') ?>">

                    <i class="bi bi-person"></i>
                    Login / Register

                </a>

            <?php endif; ?>


            <!-- SHOPPING CART -->
            <a href="<?= url('cart.php') ?>"
               class="position-relative fs-4">

                <i class="bi bi-cart3"></i>

                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark">

                    <?= cart_count() ?>

                </span>

            </a>

        </div>

    </div>


    <!-- NAVIGATION LINKS -->
    <div class="navlinks">

        <div class="container">

            <ul class="nav flex-wrap">

                <?php foreach ($nav as $href => $label): ?>

                    <?php
                    if (str_contains($href, '?')) {
                        $slug = explode('=', $href)[1];

                        $on = (
                            $page === 'shop.php'
                            && $cslug === $slug
                        );

                    } elseif ($href === 'shop.php') {

                        $on = (
                            $page === 'shop.php'
                            && empty($cslug)
                        );

                    } else {

                        $on = ($page === $href);

                    }
                    ?>

                    <li class="nav-item">

                        <a
                            class="nav-link <?= $on ? 'active' : '' ?>"
                            href="<?= url($href) ?>"
                        >
                            <?= e($label) ?>
                        </a>

                    </li>

                <?php endforeach; ?>


                <?php if (user_id()): ?>

                    <li class="nav-item">

                        <a
                            class="nav-link <?= $page === 'orders.php' ? 'active' : '' ?>"
                            href="<?= url('orders.php') ?>"
                        >
                            My Orders
                        </a>

                    </li>

                <?php endif; ?>

            </ul>

        </div>

    </div>

</div>


<!-- FLASH MESSAGES -->
<div class="container mt-3">

    <?php show_flash(); ?>

</div>
</body>
</html>
