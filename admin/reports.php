
<?php
require 'inc.php';

// Date filters
$start = $_GET['start'] ?? date('Y-m-01');
$end   = $_GET['end'] ?? date('Y-m-d');

function valid_report_date($date) {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }

    [$y, $m, $d] = array_map('intval', explode('-', $date));

    return checkdate($m, $d, $y);
}

if (!valid_report_date($start) ||
    !valid_report_date($end) ||
    $start > $end) {
    $start = date('Y-m-01');
    $end = date('Y-m-d');
}

$params = [$start, $end];

// Summary statistics
$summary = q(
    "SELECT
        COUNT(*) AS total_orders,
        COALESCE(SUM(
            CASE WHEN status <> 'Cancelled' THEN total ELSE 0 END
        ), 0) AS revenue,
        SUM(CASE WHEN status = 'Delivered' THEN 1 ELSE 0 END) AS completed,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status = 'Cancelled' THEN 1 ELSE 0 END) AS cancelled
     FROM orders
     WHERE created_at >= ?
     AND created_at < DATE_ADD(?, INTERVAL 1 DAY)",
    $params
)->fetch(PDO::FETCH_ASSOC);

// Average order value
$average = q(
    "SELECT COALESCE(AVG(total), 0)
     FROM orders
     WHERE status <> 'Cancelled'
     AND created_at >= ?
     AND created_at < DATE_ADD(?, INTERVAL 1 DAY)",
    $params
)->fetchColumn();

// Sales by day
$daily = q(
    "SELECT
        DATE(created_at) AS day,
        SUM(total) AS revenue,
        COUNT(*) AS orders_count
     FROM orders
     WHERE status <> 'Cancelled'
     AND created_at >= ?
     AND created_at < DATE_ADD(?, INTERVAL 1 DAY)
     GROUP BY DATE(created_at)
     ORDER BY day ASC",
    $params
)->fetchAll(PDO::FETCH_ASSOC);

// Best selling products
$best = q(
    "SELECT
        oi.product_name,
        SUM(oi.qty) AS quantity,
        SUM(oi.qty * oi.price) AS revenue
     FROM order_items oi
     JOIN orders o ON o.id = oi.order_id
     WHERE o.status <> 'Cancelled'
     AND o.created_at >= ?
     AND o.created_at < DATE_ADD(?, INTERVAL 1 DAY)
     GROUP BY oi.product_name
     ORDER BY quantity DESC
     LIMIT 10",
    $params
)->fetchAll(PDO::FETCH_ASSOC);

// Top customers
$customers = q(
    "SELECT
        customer_name,
        COUNT(*) AS orders_count,
        SUM(total) AS spent
     FROM orders
     WHERE status <> 'Cancelled'
     AND created_at >= ?
     AND created_at < DATE_ADD(?, INTERVAL 1 DAY)
     GROUP BY customer_name
     ORDER BY spent DESC
     LIMIT 10",
    $params
)->fetchAll(PDO::FETCH_ASSOC);

// Orders by status
$statuses = q(
    "SELECT status, COUNT(*) AS total
     FROM orders
     WHERE created_at >= ?
     AND created_at < DATE_ADD(?, INTERVAL 1 DAY)
     GROUP BY status",
    $params
)->fetchAll(PDO::FETCH_ASSOC);

// Payment summary
$payments = q(
    "SELECT
        p.method,
        p.status,
        COUNT(*) AS total
     FROM payments p
     JOIN orders o ON o.id = p.order_id
     WHERE o.created_at >= ?
     AND o.created_at < DATE_ADD(?, INTERVAL 1 DAY)
     GROUP BY p.method, p.status
     ORDER BY total DESC",
    $params
)->fetchAll(PDO::FETCH_ASSOC);

// Export CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {

    $exportOrders = q(
        "SELECT
            order_no,
            customer_name,
            phone,
            subtotal,
            shipping,
            total,
            status,
            created_at
         FROM orders
         WHERE created_at >= ?
         AND created_at < DATE_ADD(?, INTERVAL 1 DAY)
         ORDER BY id DESC",
        $params
    )->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=muscab-sales-report.csv');

    $out = fopen('php://output', 'w');

    // UTF-8 Excel support
    fwrite($out, "\xEF\xBB\xBF");

    fputcsv($out, [
        'Order Number',
        'Customer',
        'Phone',
        'Subtotal',
        'Delivery',
        'Total',
        'Status',
        'Date'
    ]);

    foreach ($exportOrders as $order) {
        fputcsv($out, [
            $order['order_no'],
            $order['customer_name'],
            $order['phone'],
            $order['subtotal'],
            $order['shipping'],
            $order['total'],
            $order['status'],
            $order['created_at']
        ]);
    }

    fclose($out);
    exit;
}

// Chart data
$labels = [];
$revenueData = [];
$orderData = [];

foreach ($daily as $d) {
    $labels[] = date('M j', strtotime($d['day']));
    $revenueData[] = (float) $d['revenue'];
    $orderData[] = (int) $d['orders_count'];
}

admin_header('Reports & Analytics');
?>

<style>
.report-card {
    background: #fff;
    border: 1px solid #eee;
    border-radius: 14px;
    padding: 20px;
    height: 100%;
}

.report-card small {
    color: #777;
}

.report-card h3 {
    font-weight: 800;
    margin: 10px 0 0;
}

.report-icon {
    width: 42px;
    height: 42px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 11px;
    background: #edf4ef;
    color: #24492f;
    font-size: 21px;
}

.report-section {
    background: white;
    border: 1px solid #eee;
    border-radius: 14px;
    padding: 22px;
    height: 100%;
}

.report-section h5 {
    font-weight: 750;
    margin-bottom: 20px;
}

.report-table th {
    background: #f7f8f7;
    white-space: nowrap;
}

.report-filter {
    background: #fff;
    border: 1px solid #eee;
    border-radius: 14px;
    padding: 20px;
}

@media print {
    .no-print,
    header,
    nav,
    aside,
    footer,
    .sidebar {
        display: none !important;
    }

    body {
        background: white !important;
    }

    .report-section,
    .report-card {
        break-inside: avoid;
        border: 1px solid #ddd !important;
        box-shadow: none !important;
    }
}
</style>

<!-- PAGE HEADER -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

    <div>
        <h3 class="fw-bold mb-1">Sales Reports</h3>
        <p class="text-muted mb-0">
            Monitor your store performance and sales.
        </p>
    </div>

    <div class="d-flex gap-2 no-print">

        <button onclick="window.print()"
                class="btn btn-outline-secondary">
            <i class="bi bi-printer"></i>
            Print
        </button>

        <a href="?start=<?= e($start) ?>&end=<?= e($end) ?>&export=csv"
           class="btn btn-brand">
            <i class="bi bi-download"></i>
            Export CSV
        </a>

    </div>

</div>


<!-- DATE FILTER -->
<div class="report-filter mb-4 no-print">

    <form method="GET" class="row g-3 align-items-end">

        <div class="col-md-4">

            <label class="form-label fw-semibold">
                Start Date
            </label>

            <input type="date"
                   name="start"
                   value="<?= e($start) ?>"
                   class="form-control"
                   required>

        </div>

        <div class="col-md-4">

            <label class="form-label fw-semibold">
                End Date
            </label>

            <input type="date"
                   name="end"
                   value="<?= e($end) ?>"
                   class="form-control"
                   required>

        </div>

        <div class="col-md-4 d-flex gap-2">

            <button class="btn btn-brand flex-grow-1">
                <i class="bi bi-funnel"></i>
                Generate Report
            </button>

            <a href="reports.php"
               class="btn btn-outline-secondary">
                Reset
            </a>

        </div>

    </form>

</div>


<!-- REPORT PERIOD -->
<div class="mb-3 text-muted">
    <i class="bi bi-calendar3"></i>
    Report period:
    <strong><?= e($start) ?></strong>
    to
    <strong><?= e($end) ?></strong>
</div>


<!-- STATISTICS -->
<div class="row g-3 mb-4">

    <?php
    $cards = [
        [
            'Total Revenue',
            money($summary['revenue']),
            'cash-stack'
        ],
        [
            'Total Orders',
            number_format((int)$summary['total_orders']),
            'receipt'
        ],
        [
            'Completed Orders',
            number_format((int)$summary['completed']),
            'check-circle'
        ],
        [
            'Pending Orders',
            number_format((int)$summary['pending']),
            'hourglass-split'
        ],
        [
            'Average Order',
            money($average),
            'graph-up'
        ],
        [
            'Cancelled Orders',
            number_format((int)$summary['cancelled']),
            'x-circle'
        ]
    ];
    ?>

    <?php foreach ($cards as [$name, $value, $icon]): ?>

        <div class="col-6 col-lg-4 col-xl-2">

            <div class="report-card">

                <div class="report-icon">
                    <i class="bi bi-<?= $icon ?>"></i>
                </div>

                <small class="d-block mt-3">
                    <?= e($name) ?>
                </small>

                <h3 class="fs-5">
                    <?= e($value) ?>
                </h3>

            </div>

        </div>

    <?php endforeach; ?>

</div>


<!-- SALES CHART -->
<div class="row g-3 mb-4">

    <div class="col-xl-8">

        <div class="report-section">

            <h5>
                <i class="bi bi-graph-up-arrow text-success"></i>
                Sales Performance
            </h5>

            <canvas id="salesChart" height="110"></canvas>

        </div>

    </div>

    <div class="col-xl-4">

        <div class="report-section">

            <h5>
                <i class="bi bi-pie-chart text-success"></i>
                Order Status
            </h5>

            <?php if ($statuses): ?>

                <?php foreach ($statuses as $s): ?>

                    <div class="d-flex justify-content-between align-items-center border-bottom py-3">

                        <span>
                            <?= e($s['status']) ?>
                        </span>

                        <strong>
                            <?= number_format($s['total']) ?>
                        </strong>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="text-muted">No orders found.</p>

            <?php endif; ?>

        </div>

    </div>

</div>


<!-- BEST SELLING PRODUCTS -->
<div class="row g-3 mb-4">

    <div class="col-lg-6">

        <div class="report-section">

            <h5>
                <i class="bi bi-trophy text-warning"></i>
                Best Selling Products
            </h5>

            <div class="table-responsive">

                <table class="table report-table align-middle">

                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Sold</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($best as $b): ?>

                            <tr>

                                <td class="fw-semibold">
                                    <?= e($b['product_name']) ?>
                                </td>

                                <td>
                                    <?= number_format($b['quantity']) ?>
                                </td>

                                <td>
                                    <?= money($b['revenue']) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (!$best): ?>

                            <tr>
                                <td colspan="3" class="text-muted">
                                    No sales found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>


    <!-- TOP CUSTOMERS -->
    <div class="col-lg-6">

        <div class="report-section">

            <h5>
                <i class="bi bi-people text-success"></i>
                Top Customers
            </h5>

            <div class="table-responsive">

                <table class="table report-table align-middle">

                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Orders</th>
                            <th>Spent</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($customers as $c): ?>

                            <tr>

                                <td class="fw-semibold">
                                    <?= e($c['customer_name']) ?>
                                </td>

                                <td>
                                    <?= number_format($c['orders_count']) ?>
                                </td>

                                <td>
                                    <?= money($c['spent']) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (!$customers): ?>

                            <tr>
                                <td colspan="3" class="text-muted">
                                    No customers found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>


<!-- PAYMENT REPORT -->
<div class="report-section mb-4">

    <h5>
        <i class="bi bi-credit-card text-success"></i>
        Payment Summary
    </h5>

    <div class="table-responsive">

        <table class="table report-table align-middle">

            <thead>
                <tr>
                    <th>Payment Method</th>
                    <th>Payment Status</th>
                    <th>Transactions</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($payments as $p): ?>

                    <tr>

                        <td>
                            <?= e($p['method'] ?? 'Unknown') ?>
                        </td>

                        <td>
                            <?= e($p['status'] ?? 'Unknown') ?>
                        </td>

                        <td>
                            <?= number_format($p['total']) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (!$payments): ?>

                    <tr>
                        <td colspan="3" class="text-muted">
                            No payment records found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<div class="text-center text-muted small mb-4">
    MUSCAB FASHION STORE — Sales Report
    <br>
    Generated: <?= date('Y-m-d H:i:s') ?>
</div>


<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

<script>

const salesLabels = <?= json_encode($labels) ?>;
const salesValues = <?= json_encode($revenueData) ?>;
const orderValues = <?= json_encode($orderData) ?>;

new Chart(document.getElementById('salesChart'), {

    type: 'line',

    data: {
        labels: salesLabels,

        datasets: [

            {
                label: 'Revenue (USD)',
                data: salesValues,
                borderColor: '#24492f',
                backgroundColor: 'rgba(36,73,47,.10)',
                fill: true,
                tension: .35,
                yAxisID: 'y'
            },

            {
                label: 'Orders',
                data: orderValues,
                borderColor: '#f4a700',
                backgroundColor: 'rgba(244,167,0,.10)',
                tension: .35,
                yAxisID: 'y1'
            }

        ]
    },

    options: {

        responsive: true,

        interaction: {
            intersect: false,
            mode: 'index'
        },

        plugins: {
            legend: {
                position: 'bottom'
            }
        },

        scales: {

            y: {
                beginAtZero: true,
                position: 'left'
            },

            y1: {
                beginAtZero: true,
                position: 'right',
                grid: {
                    drawOnChartArea: false
                }
            }

        }

    }

});

</script>

<?php admin_footer(); ?>
