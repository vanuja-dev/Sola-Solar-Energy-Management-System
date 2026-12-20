
<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid order ID.');
}

$stmt = $pdo->prepare(
    "SELECT o.*, c.customer_code, c.full_name, c.email, c.phone,
            c.address, p.product_name, p.sku
     FROM orders o
     INNER JOIN customers c ON o.customer_id = c.id
     INNER JOIN products p ON o.product_id = p.id
     WHERE o.id = ?"
);
$stmt->execute([$id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    http_response_code(404);
    exit('Order not found. <a href="index.php">Return to orders</a>');
}

$allowedStatuses = ['Pending', 'Processing', 'Completed', 'Cancelled'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Order Details | Sola</title>
<link rel="stylesheet" href="../../css/style.css">
<style>
body{background:#08111F;color:#F5F7FA;font-family:Arial,sans-serif;padding:25px}
.container{max-width:850px;margin:auto}
.panel{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:18px;padding:25px;margin-bottom:20px;backdrop-filter:blur(16px)}
h1,h2{color:#F5DDA5}
table{width:100%;border-collapse:collapse;margin-top:15px}
td{padding:13px 10px;border-bottom:1px solid rgba(255,255,255,.1);overflow-wrap:anywhere}
td:first-child{width:35%;color:#A9B5C7}
input,select{width:100%;box-sizing:border-box;padding:12px;background:#101D30;color:white;border:1px solid rgba(255,255,255,.18);border-radius:8px}
label{display:block;margin:12px 0 7px;color:#A9B5C7}
button,.btn{display:inline-block;margin-top:15px;padding:11px 16px;border:0;border-radius:8px;background:#E6BE72;color:#08111F;font-weight:bold;text-decoration:none;cursor:pointer}
.secondary{background:#26364D;color:white}
.notice{color:#53D6A0}
.warning{color:#E6BE72}
</style>
</head>
<body>
<div class="container">

    <div class="panel">
        <h1>Order Details</h1>

        <?php if (isset($_GET['created'])): ?>
            <p class="notice">Order created successfully. Stock has been reserved.</p>
        <?php endif; ?>

        <?php if (isset($_GET['updated'])): ?>
            <p class="notice">Order status updated successfully.</p>
        <?php endif; ?>

        <?php if ($order['status'] === 'Cancelled'): ?>
            <p class="warning">This order is cancelled. Its reserved stock has been returned.</p>
        <?php endif; ?>

        <table>
            <tr><td>Order Code</td><td><?= e($order['order_code']) ?></td></tr>
            <tr><td>Order Date</td><td><?= e($order['order_date']) ?></td></tr>
            <tr><td>Customer Code</td><td><?= e($order['customer_code']) ?></td></tr>
            <tr><td>Customer Name</td><td><?= e($order['full_name']) ?></td></tr>
            <tr><td>Customer Phone</td><td><?= e($order['phone']) ?></td></tr>
            <tr><td>Customer Email</td><td><?= e($order['email'] ?? '') ?: 'Not provided' ?></td></tr>
            <tr><td>Product</td><td><?= e($order['product_name']) ?></td></tr>
            <tr><td>SKU</td><td><?= e($order['sku']) ?></td></tr>
            <tr><td>Quantity</td><td><?= (int)$order['quantity'] ?></td></tr>
            <tr><td>Unit Price</td><td>LKR <?= number_format((float)$order['unit_price'], 2) ?></td></tr>
            <tr><td>Total Amount</td><td><strong>LKR <?= number_format((float)$order['total_amount'], 2) ?></strong></td></tr>
            <tr><td>Status</td><td><?= e($order['status']) ?></td></tr>
            <tr><td>Notes</td><td><?= nl2br(e($order['notes'] ?? '')) ?: 'No notes' ?></td></tr>
        </table>

        <a class="btn secondary" href="index.php">Back to Orders</a>
    </div>

    <div class="panel">
        <h2>Update Order Status</h2>

        <?php if ($order['status'] === 'Cancelled'): ?>
            <p>This order is cancelled and cannot be reopened from this page.</p>
        <?php else: ?>
            <form method="POST" action="update_status.php">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">

                <label for="status">New Status</label>
                <select id="status" name="status" required>
                    <?php foreach ($allowedStatuses as $status): ?>
                    <option value="<?= e($status) ?>"
                        <?= $order['status'] === $status ? 'selected' : '' ?>>
                        <?= e($status) ?>
                    </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit"
                    onclick="return confirm('Update this order status? If cancelled, the reserved stock will be returned.');">
                    Update Status
                </button>
            </form>
        <?php endif; ?>
    </div>

</div>
</body>
</html>
