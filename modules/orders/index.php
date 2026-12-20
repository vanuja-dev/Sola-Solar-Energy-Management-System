
<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$search = trim($_GET['search'] ?? '');

$sql = "SELECT o.*, c.full_name, p.product_name
        FROM orders o
        INNER JOIN customers c ON o.customer_id = c.id
        INNER JOIN products p ON o.product_id = p.id";

if ($search !== '') {
    $sql .= " WHERE o.order_code LIKE ?
              OR c.full_name LIKE ?
              OR p.product_name LIKE ?
              OR o.status LIKE ?";
    $stmt = $pdo->prepare($sql . " ORDER BY o.id DESC");
    $term = "%$search%";
    $stmt->execute([$term, $term, $term, $term]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $pdo->query($sql . " ORDER BY o.id DESC");
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$totalOrders = count($orders);
$totalValue = array_sum(array_column($orders, 'total_amount'));

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Orders | Sola</title>
<link rel="stylesheet" href="../../css/style.css">
<style>
body{background:#08111F;color:#F5F7FA;font-family:Arial,sans-serif;padding:25px}
.container{max-width:1250px;margin:auto}
.panel{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:18px;padding:24px;margin-bottom:20px;backdrop-filter:blur(16px)}
.top,.actions{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
h1{color:#F5DDA5}
.muted{color:#A9B5C7}
input{background:#101D30;color:white;border:1px solid rgba(255,255,255,.18);padding:11px;border-radius:8px}
.btn,button{display:inline-block;padding:10px 14px;border:0;border-radius:8px;background:#E6BE72;color:#08111F;text-decoration:none;font-weight:bold;cursor:pointer}
.secondary{background:#26364D;color:white}
table{width:100%;border-collapse:collapse;margin-top:18px}
th,td{text-align:left;padding:13px 10px;border-bottom:1px solid rgba(255,255,255,.1)}
th{color:#F5DDA5}
.status{font-weight:bold}
.Pending{color:#E6BE72}.Processing{color:#75BFFF}.Completed{color:#53D6A0}.Cancelled{color:#FF7373}
@media(max-width:750px){.table-wrap{overflow-x:auto}table{min-width:850px}}
</style>
</head>
<body>
<div class="container">
    <div class="top">
        <div>
            <h1>Orders Management</h1>
            <p class="muted">Manage solar product orders.</p>
        </div>
        <div class="actions">
            <a class="btn secondary" href="../../index.php">Dashboard</a>
            <a class="btn" href="add_order.php">+ Create Order</a>
        </div>
    </div>

    <div class="panel">
        <div class="actions">
            <div>
                <h2><?= $totalOrders ?> Orders</h2>
                <p class="muted">Value of listed orders: LKR <?= number_format((float)$totalValue, 2) ?></p>
            </div>
            <form method="GET" class="actions">
                <input type="search" name="search"
                       placeholder="Search orders..."
                       value="<?= e($search) ?>">
                <button type="submit">Search</button>
                <a class="btn secondary" href="index.php">Clear</a>
            </form>
        </div>

        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Order Code</th>
                    <th>Customer</th>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Total (LKR)</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$orders): ?>
                <tr><td colspan="8" class="muted">No orders found.</td></tr>
            <?php else: ?>
                <?php foreach ($orders as $order): ?>
                <tr>
                    <td><?= e($order['order_code']) ?></td>
                    <td><?= e($order['full_name']) ?></td>
                    <td><?= e($order['product_name']) ?></td>
                    <td><?= (int)$order['quantity'] ?></td>
                    <td><?= number_format((float)$order['total_amount'], 2) ?></td>
                    <td><?= e($order['order_date']) ?></td>
                    <td class="status <?= e($order['status']) ?>"><?= e($order['status']) ?></td>
                    <td>
                        <a class="btn secondary"
                           href="view_order.php?id=<?= (int)$order['id'] ?>">View</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
</body>
</html>
