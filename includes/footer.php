
<footer class="footer mt-5 pt-5 pb-3">

    <div class="container">

        <div class="row g-4">

            <!-- STORE INFORMATION -->
            <div class="col-lg-4 col-md-6">

                <h5 class="mb-3">
                    <i class="bi bi-shop"></i>
                    Muscab Fashion Store
                </h5>

                <p>
                    <?= e(setting('tagline')) ?>
                </p>

                <p>
                    Quality clothing, shoes, bags and accessories
                    delivered across Somalia.
                </p>

                <p class="mb-2">
                    <i class="bi bi-geo-alt"></i>
                    <?= e(setting('address')) ?>
                </p>

            </div>


            <!-- QUICK LINKS -->
            <div class="col-lg-2 col-md-6">

                <h5 class="mb-3">Quick Links</h5>

                <a href="<?= url('index.php') ?>">Home</a><br>

                <a href="<?= url('shop.php') ?>">Shop</a><br>

                <a href="<?= url('about.php') ?>">About Us</a><br>

                <a href="<?= url('contact.php') ?>">Contact Us</a><br>

                <a href="<?= url('orders.php') ?>">My Orders</a><br>

                <a href="<?= url('cart.php') ?>">Shopping Cart</a><br>

            </div>


            <!-- CATEGORIES -->
            <div class="col-lg-3 col-md-6">

                <h5 class="mb-3">Our Categories</h5>

                <a href="<?= url('shop.php?cat=men') ?>">Men's Clothing</a><br>

                <a href="<?= url('shop.php?cat=women') ?>">Women's Clothing</a><br>

                <a href="<?= url('shop.php?cat=shoes') ?>">Shoes</a><br>

                <a href="<?= url('shop.php?cat=accessories') ?>">Accessories</a><br>

                <a href="<?= url('shop.php?cat=bags') ?>">Bags</a><br>

                <a href="<?= url('shop.php?cat=watches') ?>">Watches</a><br>

                <a href="<?= url('shop.php?cat=hoodies') ?>">Hoodies</a><br>

                <a href="<?= url('shop.php?cat=perfumes') ?>">Perfumes</a><br>

            </div>


            <!-- CONTACT -->
            <div class="col-lg-3 col-md-6">

                <h5 class="mb-3">Contact Us</h5>

                <p>
                    <i class="bi bi-envelope"></i>
                    <?= e(setting('email')) ?>
                </p>

                <p>
                    <i class="bi bi-telephone"></i>
                    <?= e(setting('phone')) ?>
                </p>

                <p>
                    <i class="bi bi-truck"></i>
                    Delivery Across Somalia
                </p>

                <h6 class="mt-3">Payment Methods</h6>

                <p>
                    Cash on Delivery<br>
                    EVC Plus<br>
                    eDahab
                </p>

            </div>

        </div>


        <hr class="my-4">


        <!-- BOTTOM FOOTER -->
        <div class="row align-items-center text-center">

            <div class="col-md-6 text-md-start">

                <small>
                    &copy; <?= date('Y') ?>
                    Muscab Fashion Store.
                    All rights reserved.
                </small>

            </div>

            <div class="col-md-6 text-md-end">

                <small>
                    Designed & Developed by
                    <strong>Eng Muscab</strong>
                </small>

            </div>

        </div>

    </div>

</footer>


<!-- BOOTSTRAP JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- CUSTOM JS -->
<script src="<?= url('assets/js/app.js') ?>"></script>

</body>
</html>
