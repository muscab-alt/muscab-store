
<?php
require 'inc.php';

const PAYMENT_STATUSES = ['Pending', 'Paid', 'Failed'];

// Update payment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $id = (int)($_POST['id'] ?? 0);
    $new = $_POST['status'] ?? '';

    try {
        if (!in_array($new, PAYMENT_STATUSES, true)) {
            throw new Exception('Invalid payment status.');
        }

        $pdo->beginTransaction();

        // Lock payment record
        $payment = q(
            'SELECT status FROM payments WHERE id=? FOR UPDATE',
            [$id]
        )->fetch();

        if (!$payment) {
            throw new Exception('Payment not found.');
        }

        // Paid payments cannot be changed
        if ($payment['status'] === 'Paid') {
            throw new Exception(
                'This payment is already Paid. It cannot be changed.'
            );
        }

        if ($payment['status'] === $new) {
            throw new Exception('Payment already has this status.');
        }

        q(
            'UPDATE payments SET status=? WHERE id=?',
            [$new, $id]
        );

        $pdo->commit();

        flash('success', 'Payment updated successfully.');

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        flash('danger', $e->getMessage());
    }

    redirect('payments.php');
}

admin_header('Payments');

$paid = q(
    "SELECT COALESCE(SUM(amount),0)
     FROM payments WHERE status='Paid'"
)->fetchColumn();

$pend = q(
    "SELECT COALESCE(SUM(amount),0)
     FROM payments p
     JOIN orders o ON o.id=p.order_id
     WHERE p.status='Pending'
     AND o.status<>'Cancelled'"
)->fetchColumn();

$rows = q(
    'SELECT p.*, o.order_no, o.customer_name
     FROM payments p
     JOIN orders o ON o.id=p.order_id
     ORDER BY p.id DESC LIMIT 200'
)->fetchAll();
?>

<div class="row g-3 mb-3">

    <div class="col-md-3">
        <div class="stat">
            <small>Paid</small>
            <b><?= money($paid) ?></b>
        </div>
    </div>

    <div class="col-md-3">
        <div class="stat">
            <small>Awaiting payment</small>
            <b><?= money($pend) ?></b>
        </div>
    </div>

</div>

<div class="card-box table-responsive">

    <table class="table align-middle">

        <thead>
            <tr>
                <th>Order</th>
                <th>Customer</th>
                <th>Method</th>
                <th>Amount</th>
                <th>Date</th>
                <th style="min-width:200px">Status</th>
            </tr>
        </thead>

        <tbody>

        <?php foreach ($rows as $r): ?>

            <tr>

                <td><?= e($r['order_no']) ?></td>

                <td><?= e($r['customer_name']) ?></td>

                <td><?= e($r['method']) ?></td>

                <td><?= money($r['amount']) ?></td>

                <td>
                    <?= e(substr($r['created_at'], 0, 10)) ?>
                </td>

                <td>

                    <?php if ($r['status'] === 'Paid'): ?>

                        <span class="badge bg-success">
                            <i class="bi bi-check-circle"></i>
                            Paid - Locked
                        </span>

                    <?php else: ?>

                        <form method="post" class="d-flex gap-2">

                            <?= csrf_field() ?>

                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int)$r['id'] ?>"
                            >

                            <select
                                class="form-select form-select-sm"
                                name="status"
                            >

                                <?php foreach (PAYMENT_STATUSES as $s): ?>

                                    <option
                                        value="<?= e($s) ?>"
                                        <?= $s === $r['status'] ? 'selected' : '' ?>
                                    >
                                        <?= e($s) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <button class="btn btn-sm btn-brand">
                                Save
                            </button>

                        </form>

                    <?php endif; ?>

                </td>

            </tr>

        <?php endforeach; ?>

        <?php if (!$rows): ?>

            <tr>
                <td colspan="6" class="text-muted">
                    No payments yet.
                </td>
            </tr>

        <?php endif; ?>

        </tbody>

    </table>

</div>

<?php admin_footer(); ?>
