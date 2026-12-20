
<?php
require_once __DIR__ . '/../../config/database.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid customer ID.');
}

$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$id]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    http_response_code(404);
    exit('Customer not found. <a href="index.php">Return to customers</a>');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Customer Profile | Sola</title>
<link rel="stylesheet" href="../../css/style.css">
<style>
body { background:#08111F; color:#F5F7FA; font-family:Arial,sans-serif; padding:25px; }
.container { max-width:850px; margin:auto; }
.panel { background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.12); border-radius:18px; padding:25px; backdrop-filter:blur(16px); }
h1 { color:#F5DDA5; }
table { width:100%; border-collapse:collapse; margin-top:20px; }
td { padding:14px 10px; border-bottom:1px solid rgba(255,255,255,.1); overflow-wrap:anywhere; }
td:first-child { color:#A9B5C7; width:35%; }
.btn { display:inline-block; padding:11px 16px; border-radius:8px; background:#E6BE72; color:#08111F; font-weight:bold; text-decoration:none; margin:15px 8px 0 0; }
.btn-secondary { background:#26364D; color:white; }
.notice { color:#53D6A0; }
</style>
</head>
<body>
<div class="container">
<div class="panel">
    <h1>Customer Profile</h1>

    <?php if (isset($_GET['updated'])): ?>
        <p class="notice">Customer details updated successfully.</p>
    <?php endif; ?>

    <table>
        <tr><td>Customer Code</td><td><?= e($customer['customer_code']) ?></td></tr>
        <tr><td>Full Name</td><td><?= e($customer['full_name']) ?></td></tr>
        <tr><td>Phone Number</td><td><?= e($customer['phone']) ?></td></tr>
        <tr><td>Email Address</td><td><?= e($customer['email'] ?? '') ?: 'Not provided' ?></td></tr>
        <tr><td>Address</td><td><?= nl2br(e($customer['address'] ?? '')) ?: 'Not provided' ?></td></tr>
        <tr><td>Customer Type</td><td><?= e($customer['customer_type']) ?></td></tr>
        <tr><td>Status</td><td><?= e($customer['status']) ?></td></tr>
        <tr><td>Registered On</td><td><?= e($customer['created_at']) ?></td></tr>
    </table>

    <a class="btn" href="edit_customer.php?id=<?= (int)$customer['id'] ?>">Edit Customer</a>
    <a class="btn btn-secondary" href="index.php">Back to Customers</a>
</div>
</div>
</body>
</html>
