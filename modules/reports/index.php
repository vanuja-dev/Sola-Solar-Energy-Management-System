
<?php
require_once __DIR__ . '/../../config/database.php';

$reportType = $_GET['type'] ?? 'overview';
$allowedTypes = ['overview', 'inventory', 'orders', 'maintenance'];

if (!in_array($reportType, $allowedTypes, true)) {
    $reportType = 'overview';
}

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ||
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) ||
    $from > $to) {
    $from = date('Y-m-01');
    $to = date('Y-m-d');
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$products = [];
$orders = [];
$maintenanceJobs = [];

$totalProducts = 0;
$totalStock = 0;
$stockValue = 0;
$lowStock = 0;
$totalOrders = 0;
$orderValue = 0;
$completedOrders = 0;
$totalMaintenance = 0;
$maintenanceCost = 0;
$completedMaintenance = 0;

try {
    // Inventory summary
    $stmt = $pdo->query("
        SELECT
            COUNT(*) AS total_products,
            COALESCE(SUM(quantity), 0) AS total_stock,
            COALESCE(SUM(quantity * unit_price), 0) AS stock_value,
            COALESCE(SUM(
                CASE
                    WHEN quantity <= low_stock_threshold THEN 1
                    ELSE 0
                END
            ), 0) AS low_stock
        FROM products
    ");
    $inventorySummary = $stmt->fetch(PDO::FETCH_ASSOC);

    $totalProducts = (int)$inventorySummary['total_products'];
    $totalStock = (int)$inventorySummary['total_stock'];
    $stockValue = (float)$inventorySummary['stock_value'];
    $lowStock = (int)$inventorySummary['low_stock'];

    // Orders summary and date-filtered report
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total_orders,
            COALESCE(SUM(
                CASE WHEN status <> 'Cancelled'
                THEN total_amount ELSE 0 END
            ), 0) AS order_value,
            COALESCE(SUM(
                CASE WHEN status = 'Completed'
                THEN 1 ELSE 0 END
            ), 0) AS completed_orders
        FROM orders
        WHERE DATE(order_date) BETWEEN ? AND ?
    ");
    $stmt->execute([$from, $to]);
    $orderSummary = $stmt->fetch(PDO::FETCH_ASSOC);

    $totalOrders = (int)$orderSummary['total_orders'];
    $orderValue = (float)$orderSummary['order_value'];
    $completedOrders = (int)$orderSummary['completed_orders'];

    // Maintenance summary
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total_jobs,
            COALESCE(SUM(
                CASE WHEN status <> 'Cancelled'
                THEN maintenance_cost ELSE 0 END
            ), 0) AS maintenance_cost,
            COALESCE(SUM(
                CASE WHEN status = 'Completed'
                THEN 1 ELSE 0 END
            ), 0) AS completed_jobs
        FROM maintenance
        WHERE DATE(created_at) BETWEEN ? AND ?
    ");
    $stmt->execute([$from, $to]);
    $maintenanceSummary = $stmt->fetch(PDO::FETCH_ASSOC);

    $totalMaintenance = (int)$maintenanceSummary['total_jobs'];
    $maintenanceCost = (float)$maintenanceSummary['maintenance_cost'];
    $completedMaintenance = (int)$maintenanceSummary['completed_jobs'];

    // Inventory detail
    if ($reportType === 'inventory') {
        $stmt = $pdo->query("
            SELECT product_name, sku, category, quantity,
                   unit_price, low_stock_threshold,
                   (quantity * unit_price) AS stock_value
            FROM products
            ORDER BY product_name
        ");
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Orders detail
    if ($reportType === 'orders') {
        $stmt = $pdo->prepare("
            SELECT o.order_code, o.order_date, c.full_name,
                   p.product_name, o.quantity, o.total_amount,
                   o.status
            FROM orders o
            JOIN customers c ON c.id = o.customer_id
            JOIN products p ON p.id = o.product_id
            WHERE DATE(o.order_date) BETWEEN ? AND ?
            ORDER BY o.order_date DESC
        ");
        $stmt->execute([$from, $to]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Maintenance detail
    if ($reportType === 'maintenance') {
        $stmt = $pdo->prepare("
            SELECT m.job_code, m.system_name, c.full_name,
                   m.technician_name, m.service_date,
                   m.maintenance_cost, m.status, m.created_at
            FROM maintenance m
            JOIN customers c ON c.id = m.customer_id
            WHERE DATE(m.created_at) BETWEEN ? AND ?
            ORDER BY m.created_at DESC
        ");
        $stmt->execute([$from, $to]);
        $maintenanceJobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (PDOException $e) {
    error_log('Sola reports error: ' . $e->getMessage());
    die('Unable to generate the report. Check your database tables and column names.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sola | Reports Management</title>
    <link rel="stylesheet" href="../../css/style.css">
    <style>
        body {
            margin: 0;
            padding: 28px;
            background:
                radial-gradient(circle at top right,
                    rgba(230,190,114,.13), transparent 35%),
                #08111F;
            color: #F5F7FA;
            font-family: Arial, sans-serif;
        }
        .report-container { max-width: 1250px; margin: auto; }
        .topbar {
            display:flex; justify-content:space-between;
            align-items:center; flex-wrap:wrap; gap:16px;
            margin-bottom:28px;
        }
        .muted { color:#A9B5C7; }
        .gold { color:#E6BE72; }
        .glass {
            background:rgba(255,255,255,.06);
            border:1px solid rgba(255,255,255,.12);
            border-radius:18px;
            padding:22px;
            backdrop-filter:blur(18px);
            box-shadow:0 10px 35px rgba(0,0,0,.18);
        }
        .report-nav {
            display:flex; flex-wrap:wrap; gap:10px;
            margin-bottom:22px;
        }
        a { color:#F5DDA5; text-decoration:none; }
        .report-nav a, .btn {
            display:inline-block; padding:11px 15px;
            border:1px solid rgba(230,190,114,.3);
            border-radius:10px;
            background:rgba(230,190,114,.08);
        }
        .report-nav a.active, .btn.primary {
            background:#E6BE72; color:#08111F;
            font-weight:bold;
        }
        .stats {
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(190px,1fr));
            gap:16px; margin:20px 0;
        }
        .stat-number {
            font-size:27px; font-weight:bold;
            margin-top:12px; overflow-wrap:anywhere;
        }
        .filters {
            display:flex; flex-wrap:wrap; gap:14px;
            align-items:end; margin:20px 0;
        }
        label { display:block; margin-bottom:8px; color:#A9B5C7; }
        input, select {
            padding:11px; border-radius:9px;
            border:1px solid rgba(255,255,255,.18);
            background:#101D30; color:#F5F7FA;
        }
        .table-wrap { overflow-x:auto; }
        table { width:100%; border-collapse:collapse; min-width:650px; }
        th, td {
            padding:13px; text-align:left;
            border-bottom:1px solid rgba(255,255,255,.1);
        }
        th { color:#E6BE72; }
        .status { color:#E6BE72; }
        .section-heading { margin-top:28px; }
        .empty { padding:22px; color:#A9B5C7; }
        @media print {
            body { background:white; color:black; padding:0; }
            .no-print { display:none !important; }
            .glass { background:white; color:black; box-shadow:none;
                     border:1px solid #ccc; }
            .muted, label { color:#444; }
            th { color:#222; }
            td, th { border-bottom:1px solid #ddd; }
            a { color:black; }
        }
    </style>
</head>
<body>
<div class="report-container">

    <header class="topbar">
        <div>
            <p class="gold">S O L A · MANAGEMENT SYSTEM</p>
            <h1>Reports <span class="gold">Management</span></h1>
            <p class="muted">Make better decisions with your solar business data.</p>
        </div>
        <div class="no-print">
            <a class="btn" href="../../index.php">← Dashboard</a>
            <button class="btn primary" onclick="window.print()">
                Print / Save PDF
            </button>
        </div>
    </header>

    <nav class="report-nav no-print">
        <a class="<?= $reportType === 'overview' ? 'active' : '' ?>"
           href="?type=overview&from=<?= h($from) ?>&to=<?= h($to) ?>">Overview</a>
        <a class="<?= $reportType === 'inventory' ? 'active' : '' ?>"
           href="?type=inventory&from=<?= h($from) ?>&to=<?= h($to) ?>">Inventory</a>
        <a class="<?= $reportType === 'orders' ? 'active' : '' ?>"
           href="?type=orders&from=<?= h($from) ?>&to=<?= h($to) ?>">Orders</a>
        <a class="<?= $reportType === 'maintenance' ? 'active' : '' ?>"
           href="?type=maintenance&from=<?= h($from) ?>&to=<?= h($to) ?>">Maintenance</a>
    </nav>

    <section class="glass no-print">
        <h2>Report Period</h2>
        <form class="filters" method="GET">
            <input type="hidden" name="type" value="<?= h($reportType) ?>">
            <div>
                <label for="from">From date</label>
                <input id="from" type="date" name="from"
                       value="<?= h($from) ?>" required>
            </div>
            <div>
                <label for="to">To date</label>
                <input id="to" type="date" name="to"
                       value="<?= h($to) ?>" required>
            </div>
            <button class="btn primary" type="submit">Generate Report</button>
        </form>
        <p class="muted">Orders and maintenance use their creation dates.
        Inventory shows current stock, regardless of date range.</p>
    </section>

    <?php if ($reportType === 'overview'): ?>
        <h2 class="section-heading">Business Overview</h2>
        <div class="stats">
            <div class="glass">
                <div class="muted">Products</div>
                <div class="stat-number"><?= number_format($totalProducts) ?></div>
            </div>
            <div class="glass">
                <div class="muted">Units in Stock</div>
                <div class="stat-number"><?= number_format($totalStock) ?></div>
            </div>
            <div class="glass">
                <div class="muted">Current Stock Value</div>
                <div class="stat-number">Rs. <?= number_format($stockValue, 2) ?></div>
            </div>
            <div class="glass">
                <div class="muted">Low-Stock Products</div>
                <div class="stat-number"><?= number_format($lowStock) ?></div>
            </div>
            <div class="glass">
                <div class="muted">Orders in Period</div>
                <div class="stat-number"><?= number_format($totalOrders) ?></div>
            </div>
            <div class="glass">
                <div class="muted">Non-cancelled Order Value</div>
                <div class="stat-number">Rs. <?= number_format($orderValue, 2) ?></div>
            </div>
            <div class="glass">
                <div class="muted">Completed Orders</div>
                <div class="stat-number"><?= number_format($completedOrders) ?></div>
            </div>
            <div class="glass">
                <div class="muted">Maintenance Jobs</div>
                <div class="stat-number"><?= number_format($totalMaintenance) ?></div>
            </div>
            <div class="glass">
                <div class="muted">Maintenance Cost (excl. cancelled)</div>
                <div class="stat-number">Rs. <?= number_format($maintenanceCost, 2) ?></div>
            </div>
            <div class="glass">
                <div class="muted">Completed Maintenance</div>
                <div class="stat-number"><?= number_format($completedMaintenance) ?></div>
            </div>
        </div>

    <?php elseif ($reportType === 'inventory'): ?>
        <h2 class="section-heading">Inventory Report</h2>
        <div class="glass table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Product</th><th>SKU</th><th>Category</th>
                    <th>Quantity</th><th>Unit Price</th>
                    <th>Stock Value</th><th>Stock Status</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td><?= h($p['product_name']) ?></td>
                        <td><?= h($p['sku']) ?></td>
                        <td><?= h($p['category']) ?></td>
                        <td><?= number_format((int)$p['quantity']) ?></td>
                        <td>Rs. <?= number_format((float)$p['unit_price'], 2) ?></td>
                        <td>Rs. <?= number_format((float)$p['stock_value'], 2) ?></td>
                        <td class="status">
                            <?= (int)$p['quantity'] <= (int)$p['low_stock_threshold']
                                ? 'Low Stock' : 'In Stock' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$products): ?>
                    <tr><td colspan="7">No products found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($reportType === 'orders'): ?>
        <h2 class="section-heading">Orders Report</h2>
        <div class="glass table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Order Code</th><th>Date</th><th>Customer</th>
                    <th>Product</th><th>Qty</th><th>Total</th><th>Status</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><?= h($o['order_code']) ?></td>
                        <td><?= h($o['order_date']) ?></td>
                        <td><?= h($o['full_name']) ?></td>
                        <td><?= h($o['product_name']) ?></td>
                        <td><?= number_format((int)$o['quantity']) ?></td>
                        <td>Rs. <?= number_format((float)$o['total_amount'], 2) ?></td>
                        <td class="status"><?= h($o['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$orders): ?>
                    <tr><td colspan="7">No orders in this date range.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($reportType === 'maintenance'): ?>
        <h2 class="section-heading">Maintenance Report</h2>
        <div class="glass table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Job Code</th><th>System</th><th>Customer</th>
                    <th>Technician</th><th>Service Date</th>
                    <th>Cost</th><th>Status</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($maintenanceJobs as $m): ?>
                    <tr>
                        <td><?= h($m['job_code']) ?></td>
                        <td><?= h($m['system_name']) ?></td>
                        <td><?= h($m['full_name']) ?></td>
                        <td><?= h($m['technician_name'] ?: 'Not assigned') ?></td>
                        <td><?= h($m['service_date'] ?: 'Not scheduled') ?></td>
                        <td>Rs. <?= number_format((float)$m['maintenance_cost'], 2) ?></td>
                        <td class="status"><?= h($m['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$maintenanceJobs): ?>
                    <tr><td colspan="7">No maintenance jobs in this date range.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <p class="muted" style="margin-top:28px">
        Sola Solar Energy Management System · Generated <?= date('Y-m-d H:i') ?>
    </p>
</div>
</body>
</html>
