
<?php
require_once 'config/config.php';
require_user();

$title = 'My Orders';

const FLOW = [
    'Pending',
    'Confirmed',
    'Processing',
    'Shipped',
    'Delivered'
];

// View single order
$one = null;

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $one = q(
        'SELECT o.*,
            (SELECT method FROM payments WHERE order_id = o.id LIMIT 1) AS method,
            (SELECT status FROM payments WHERE order_id = o.id LIMIT 1) AS pstatus
         FROM orders o
         WHERE o.id = ? AND o.user_id = ?',
        [(int) $_GET['id'], user_id()]
    )->fetch();
}

require 'includes/header.php';
?>

<style>
.receipt-header {
    border-bottom: 2px dashed #ddd;
    padding-bottom: 20px;
    margin-bottom: 20px;
}

.receipt-logo {
    font-size: 25px;
    font-weight: 800;
    color: #24492f;
}

.receipt-total {
    background: #f7f7f7;
    padding: 15px;
    border-radius: 8px;
}

.steps {
    display: flex;
    gap: 8px;
    margin-top: 15px;
}

.steps div {
    height: 7px;
    flex: 1;
    background: #ddd;
    border-radius: 20px;
}

.steps div.on {
    background: #24492f;
}

.receipt-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

@media print {
    body {
        background: white !important;
    }

    header,
    footer,
    nav,
    .page-head,
    .receipt-actions,
    .back-btn,
    .no-print {
        display: none !important;
    }

    .container {
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .card-box {
        box-shadow: none !important;
        border: 1px solid #ddd !important;
        break-inside: avoid;
    }

    .row {
        display: flex !important;
    }

    @page {
        size: A4;
        margin: 15mm;
    }
}
</style>

<div class="page-head">
    <div class="container">
        <h1>
            <?= $one ? 'Order ' . e($one['order_no']) : 'My Orders' ?>
        </h1>
    </div>
</div>

<div class="container mt-4">

<?php if ($one): ?>

    <?php
    $its = q(
        'SELECT * FROM order_items WHERE order_id = ?',
        [$one['id']]
    )->fetchAll();

    $pos = array_search($one['status'], FLOW, true);
    ?>

    <!-- Receipt Actions -->
    <div class="receipt-actions mb-4 no-print">

        <button onclick="window.print()"
                class="btn btn-brand">
            <i class="bi bi-printer"></i>
            Print Receipt
        </button>

        <button onclick="window.print()"
                class="btn btn-outline-brand">
            <i class="bi bi-file-earmark-pdf"></i>
            Download PDF
        </button>

    </div>

    <!-- Order Status -->
    <div class="card-box mb-4 no-print">

        <div class="d-flex justify-content-between mb-2">
            <b>Order status</b>

            <span class="st st-<?= e($one['status']) ?>">
                <?= e($one['status']) ?>
            </span>
        </div>

        <?php if ($one['status'] !== 'Cancelled'): ?>

            <div class="steps">

                <?php foreach (FLOW as $k => $s): ?>

                    <div class="<?= ($pos !== false && $k <= $pos) ? 'on' : '' ?>"
                         title="<?= e($s) ?>">
                    </div>

                <?php endforeach; ?>

            </div>

            <div class="d-flex justify-content-between small text-muted mt-2">

                <?php foreach (FLOW as $s): ?>
                    <span><?= e($s) ?></span>
                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div>

    <!-- RECEIPT -->
    <div id="receipt" class="card-box mb-4">

        <div class="receipt-header">

            <div class="receipt-logo">
                MUSCAB FASHION STORE
            </div>

            <p class="text-muted mb-1">
                Premium Fashion & Style
            </p>

            <h3 class="mt-4">ORDER RECEIPT</h3>

            <div class="row mt-3">

                <div class="col-6">
                    <b>Order Number:</b><br>
                    <?= e($one['order_no']) ?>
                </div>

                <div class="col-6 text-end">
                    <b>Order Date:</b><br>
                    <?= e($one['created_at']) ?>
                </div>

            </div>

        </div>

        <!-- Customer Information -->
        <h5>Customer Information</h5>

        <p class="mb-1">
            <b>Name:</b>
            <?= e($one['customer_name']) ?>
        </p>

        <p class="mb-1">
            <b>Phone:</b>
            <?= e($one['phone']) ?>
        </p>

        <p class="mb-1">
            <b>Address:</b>
            <?= e($one['address']) ?>,
            <?= e($one['city']) ?>
        </p>

        <hr>

        <!-- Products -->
        <h5>Order Items</h5>

        <div class="table-responsive">

            <table class="table align-middle">

                <thead class="table-light">
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Qty</th>
                        <th>Total</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($its as $i): ?>

                        <tr>

                            <td>
                                <b><?= e($i['product_name']) ?></b>

                                <br>

                                <small class="text-muted">
                                    <?= e(trim(($i['size'] ?? '') . ' ' . ($i['color'] ?? ''))) ?>
                                </small>
                            </td>

                            <td>
                                <?= money($i['price']) ?>
                            </td>

                            <td>
                                <?= (int) $i['qty'] ?>
                            </td>

                            <td>
                                <?= money($i['price'] * $i['qty']) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <hr>

        <!-- Payment Information -->
        <div class="row">

            <div class="col-md-6">

                <h5>Payment Information</h5>

                <p class="mb-1">
                    <b>Method:</b>
                    <?= e($one['method'] ?? 'Not specified') ?>
                </p>

                <p class="mb-1">
                    <b>Payment Status:</b>
                    <?= e($one['pstatus'] ?? 'Pending') ?>
                </p>

                <p class="mb-1">
                    <b>Order Status:</b>
                    <?= e($one['status']) ?>
                </p>

            </div>

            <div class="col-md-6">

                <div class="receipt-total">

                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal</span>
                        <b><?= money($one['subtotal']) ?></b>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span>Delivery</span>
                        <b><?= money($one['shipping']) ?></b>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between">
                        <strong>Grand Total</strong>
                        <strong><?= money($one['total']) ?></strong>
                    </div>

                </div>

            </div>

        </div>

        <hr>

        <div class="text-center mt-4">

            <h5>Thank You For Shopping!</h5>

            <p class="text-muted mb-0">
                MUSCAB FASHION STORE
            </p>

            <small>
                We appreciate your business.
            </small>

        </div>

    </div>

    <a href="<?= url('orders.php') ?>"
       class="btn btn-link mt-2 back-btn">
        <i class="bi bi-arrow-left"></i>
        Back to all orders
    </a>

<?php else: ?>

    <?php
    $os = q(
        'SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC',
        [user_id()]
    )->fetchAll();
    ?>

    <?php if (empty($os)): ?>

        <div class="card-box text-center py-5">

            <i class="bi bi-bag-x fs-1"></i>

            <h4>No Orders Yet</h4>

            <p class="text-muted">
                You have not placed any orders yet.
            </p>

            <a href="<?= url('shop.php') ?>"
               class="btn btn-brand">
                Start Shopping
            </a>

        </div>

    <?php else: ?>

        <div class="card-box p-0 table-responsive">

            <table class="table align-middle mb-0">

                <thead class="table-light">
                    <tr>
                        <th>Order</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Receipt</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($os as $o): ?>

                        <tr>

                            <td class="fw-semibold">
                                <?= e($o['order_no']) ?>
                            </td>

                            <td>
                                <?= e(substr($o['created_at'], 0, 10)) ?>
                            </td>

                            <td>
                                <?= money($o['total']) ?>
                            </td>

                            <td>
                                <span class="st st-<?= e($o['status']) ?>">
                                    <?= e($o['status']) ?>
                                </span>
                            </td>

                            <td>

                                <a class="btn btn-sm btn-outline-brand"
                                   href="?id=<?= (int) $o['id'] ?>">
                                    <i class="bi bi-receipt"></i>
                                    View Receipt
                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

<?php endif; ?>

</div>

<?php require 'includes/footer.php'; ?>
