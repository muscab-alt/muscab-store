
<?php
$title = 'Home';
require_once 'includes/header.php';

// Featured products
$feat = q(
    SELECT_PRODUCT . " WHERE p.featured = 1 OR p.discount_price > 0 ORDER BY p.id DESC LIMIT 8"
)->fetchAll(PDO::FETCH_ASSOC);

// All categories
$cats = q(
    "SELECT * FROM categories ORDER BY id ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// Category icons
$icons = [
    'men'         => 'bi-person-standing',
    'women'       => 'bi-person-standing-dress',
    'shoes'       => 'bi-bag-heart',
    'accessories' => 'bi-gem',
    'bags'        => 'bi-handbag',
    'watches'     => 'bi-watch',
    'hoodies'     => 'bi-person',
    'perfumes'    => 'bi-droplet-half'
];
?>

<!-- HERO SECTION -->
<section class="hero">
    <div class="blob"></div>
    <div class="blob2"></div>

    <div class="container position-relative">
        <div class="row align-items-center">

            <div class="col-lg-7">

                <p class="fw-semibold mb-1">
                    Welcome to Muscab Fashion Store
                </p>

                <h1>
                    Wear the look<br>
                    you came for.
                </h1>

                <p class="lead my-3">
                    Quality clothing, shoes and accessories at prices
                    that make sense, delivered across Somalia.
                </p>

                <a href="<?= url('shop.php') ?>"
                   class="btn btn-brand btn-lg rounded-pill px-4 me-2">
                    <i class="bi bi-bag"></i> Shop now
                </a>

                <a href="<?= url('about.php') ?>"
                   class="btn btn-outline-brand btn-lg rounded-pill px-4">
                    Learn more
                </a>

            </div>

            <div class="col-lg-4 offset-lg-1 mt-4 mt-lg-0">

                <div class="hero-card">

                    <i class="bi bi-stars fs-1 text-warning"></i>

                    <div class="big brand">
                        Best Price
                    </div>

                    <p class="mb-0">
                        Free delivery over
                        <?= money(setting('free_shipping_over', '50')) ?>
                    </p>

                </div>

            </div>

        </div>
    </div>
</section>


<!-- SHOP BY CATEGORY -->
<section class="container my-5">

    <h2 class="section-title mb-4">
        Shop by category
    </h2>

    <div class="row g-3">

        <?php foreach ($cats as $c): ?>

            <div class="col-6 col-md-3">

                <a class="cat-tile"
                   href="<?= url('shop.php?cat=' . urlencode($c['slug'])) ?>">

                    <i class="bi <?= $icons[$c['slug']] ?? 'bi-tag' ?>"></i>

                    <?= e($c['name']) ?>

                </a>

            </div>

        <?php endforeach; ?>

    </div>

</section>


<!-- FEATURED PRODUCTS -->
<section class="container my-5">

    <div class="d-flex justify-content-between align-items-end mb-4">

        <h2 class="section-title m-0">
            Featured products
        </h2>

        <a href="<?= url('shop.php') ?>" class="fw-semibold">
            View all products
        </a>

    </div>

    <div class="row g-3">

        <?php if (!empty($feat)): ?>

            <?php foreach ($feat as $p): ?>

                <?php product_card($p); ?>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="col-12">
                <p class="text-muted">
                    No products yet. Add some in the admin panel.
                </p>
            </div>

        <?php endif; ?>

    </div>

</section>


<!-- STORE BENEFITS -->
<section class="perks py-4">

    <div class="container">

        <div class="row g-3 text-center">

            <?php
            $benefits = [
                [
                    'bi-shield-check',
                    'Secure payments',
                    'Your data is safe'
                ],
                [
                    'bi-headset',
                    '24/7 support',
                    'Always here to help'
                ],
                [
                    'bi-truck',
                    'Fast delivery',
                    'Across Somalia'
                ],
                [
                    'bi-arrow-repeat',
                    'Easy returns',
                    'Hassle-free returns'
                ]
            ];

            foreach ($benefits as $benefit):
            ?>

                <div class="col-6 col-md-3">

                    <i class="bi <?= $benefit[0] ?>"></i>

                    <div class="fw-semibold">
                        <?= e($benefit[1]) ?>
                    </div>

                    <small class="text-muted">
                        <?= e($benefit[2]) ?>
                    </small>

                </div>

            <?php endforeach; ?>

        </div>

    </div>

</section>


<?php require_once 'includes/footer.php'; ?>
