
<?php
require 'inc.php';

const STATUSES = [
    'Pending',
    'Confirmed',
    'Processing',
    'Shipped',
    'Delivered',
    'Cancelled'
];

const FINAL_STATUSES = ['Delivered', 'Cancelled'];

// Update order status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $id = (int)($_POST['id'] ?? 0);
    $new = $_POST['status'] ?? '';

    $pdo->beginTransaction();

    try {
        // Lock order while updating
        $o = q(
            'SELECT status FROM orders WHERE id=? FOR UPDATE',
            [$id]
        )->fetch();

        if (!$o) {
            throw new Exception('Order not found.');
        }

        // Prevent changes to final statuses
        if (in_array($o['status'], FINAL_STATUSES, true)) {
            throw new Exception(
                'This order is already ' . $o['status'] . '. It cannot be changed.'
            );
        }

        if (!in_array($new, STATUSES, true)) {
            throw new Exception('Invalid order status.');
        }

        if ($o['status'] === $new) {
            throw new Exception('Order already has this status.');
        }

        // Restore stock when cancelling
        if ($new === 'Cancelled') {
            q(
                'UPDATE products p
                 JOIN order_items i ON i.product_id=p.id
                 SET p.stock=p.stock+i.qty
                 WHERE i.order_id=?',
                [$id]
            );
        }

        // Update order
        q(
            'UPDATE orders SET status=? WHERE id=?',
            [$new, $id]
        );

        // Payment updates
        if ($new === 'Delivered') {
            q(
                "UPDATE payments SET status='Paid' WHERE order_id=?",
                [$id]
            );
        }

        if ($new === 'Cancelled') {
            q(
                "UPDATE payments
                 SET status='Failed'
                 WHERE order_id=? AND status='Pending'",
                [$id]
            );
        }

        $pdo->commit();

        flash('success', 'Order status updated successfully.');

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        flash('danger', $e->getMessage());
    }

    redirect('orders.php' . ($_POST['back'] ?? ''));
}

// Get single order
$one = isset($_GET['id'])
    ? q(
        'SELECT o.*,
        (SELECT method FROM payments WHERE order_id=o.id LIMIT 1) method,
        (SELECT status FROM payments WHERE order_id=o.id LIMIT 1) pstatus
        FROM orders o WHERE id=?',
        [(int)$_GET['id']]
    )->fetch()
    : null;

admin_header($one ? 'Order ' . $one['order_no'] : 'Manage Orders');

// Status form
function status_form(array $o, string $back = ''): void {
    $locked = in_array($o['status'], FINAL_STATUSES, true);

    if ($locked) {
        echo '<span class="badge bg-secondary mb-1">Final Status - Locked</span>';
        echo '<div class="text-muted small">This order cannot be changed.</div>';
        return;
    }

    echo '<form method="post" class="d-flex gap-2">';
    echo csrf_field();
    echo '<input type="hidden" name="id" value="' . (int)$o['id'] . '">';
    echo '<input type="hidden" name="back" value="' . e($back) . '">';

    echo '<select name="status" class="form-select form-select-sm">';

    foreach (STATUSES as $s) {
        echo '<option value="' . e($s) . '" '
            . ($s === $o['status'] ? 'selected' : '')
            . '>' . e($s) . '</option>';
    }

    echo '</select>';
    echo '<button class="btn btn-sm btn-brand">Update</button>';
    echo '</form>';
}

// Single order details
if ($one):

    $its = q(
        'SELECT * FROM order_items WHERE order_id=?',
        [$one['id']]
    )->fetchAll();
?>

<div class="row g-3">

    <div class="col-lg-8">
        <div class="card-box">
            <table class="table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Price</th>
                        <th>Qty</th>
                        <th>Total</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($its as $i): ?>
                    <tr>
                        <td>
                            <?= e($i['product_name']) ?>
                            <small class="text-muted">
                                <?= e(trim($i['size'] . ' ' . $i['color'])) ?>
                            </small>
                        </td>

                        <td><?= money($i['price']) ?></td>
                        <td><?= (int)$i['qty'] ?></td>
                        <td><?= money($i['price'] * $i['qty']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="text-end">
                Subtotal <?= money($one['subtotal']) ?>
                &middot;
                Delivery <?= money($one['shipping']) ?>
                &middot;
                <b>Total <?= money($one['total']) ?></b>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card-box">

            <b>Status</b>

            <span class="st st-<?= e($one['status']) ?>">
                <?= e($one['status']) ?>
            </span>

            <div class="mt-2">
                <?php status_form($one, '?id=' . $one['id']); ?>
            </div>

            <hr class="my-3">

            <b><?= e($one['customer_name']) ?></b><br>

            <?= e($one['phone']) ?><br>

            <?= e($one['address'] . ', ' . $one['city']) ?><br>

            <?php if ($one['notes']): ?>
                Notes: <?= e($one['notes']) ?><br>
            <?php endif; ?>

            <hr>

            Payment:
            <?= e($one['method'] ?? '') ?>
            (<?= e($one['pstatus'] ?? '') ?>)

            <br>

            Placed: <?= e($one['created_at']) ?>

        </div>
    </div>

</div>

<a class="btn btn-link mt-2" href="orders.php">
    Back to orders
</a>

<?php
else:

    $st = $_GET['status'] ?? '';
    $s = trim($_GET['s'] ?? '');

    $w = ['1=1'];
    $pa = [];

    if (in_array($st, STATUSES, true)) {
        $w[] = 'status=?';
        $pa[] = $st;
    }

    if ($s !== '') {
        $w[] = '(order_no LIKE ? OR customer_name LIKE ? OR phone LIKE ?)';
        array_push($pa, "%$s%", "%$s%", "%$s%");
    }

    $rows = q(
        'SELECT * FROM orders WHERE ' . implode(' AND ', $w) .
        ' ORDER BY id DESC LIMIT 200',
        $pa
    )->fetchAll();
?>

<div class="card-box">

    <form class="row g-2 mb-3">

        <div class="col-md-5">
            <input
                class="form-control"
                name="s"
                placeholder="Order no, name or phone"
                value="<?= e($s) ?>"
            >
        </div>

        <div class="col-md-3">
            <select class="form-select" name="status">
                <option value="">All statuses</option>

                <?php foreach (STATUSES as $x): ?>
                    <option value="<?= e($x) ?>"
                        <?= $x === $st ? 'selected' : '' ?>>
                        <?= e($x) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <div class="col-md-2">
            <button class="btn btn-brand">Filter</button>
        </div>

    </form>

    <div class="table-responsive">
        <table class="table align-middle">

            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th>Date</th>
                    <th style="min-width:230px">Status</th>
                    <th></th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($rows as $o): ?>
                <tr>

                    <td class="fw-semibold">
                        <?= e($o['order_no']) ?>
                    </td>

                    <td>
                        <?= e($o['customer_name']) ?><br>
                        <small class="text-muted">
                            <?= e($o['phone']) ?>
                        </small>
                    </td>

                    <td><?= money($o['total']) ?></td>

                    <td>
                        <?= e(substr($o['created_at'], 0, 10)) ?>
                    </td>

                    <td>
                        <?php status_form($o); ?>
                    </td>

                    <td>
                        <a
                            class="btn btn-sm btn-outline-brand"
                            href="?id=<?= (int)$o['id'] ?>"
                        >
                            View
                        </a>
                    </td>

                </tr>
                <?php endforeach; ?>

                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="6" class="text-muted">
                            No orders found.
                        </td>
                    </tr>
                <?php endif; ?>

            </tbody>

        </table>
    </div>

</div>

<?php endif; ?>

<?php admin_footer(); ?>
