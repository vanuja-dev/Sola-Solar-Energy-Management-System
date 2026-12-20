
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
    exit('Invalid customer ID.');
}

$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$id]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    http_response_code(404);
    exit('Customer not found. <a href="index.php">Return to customers</a>');
}

$errors = [];

$customer_code = $customer['customer_code'];
$full_name = $customer['full_name'];
$email = $customer['email'] ?? '';
$phone = $customer['phone'];
$address = $customer['address'] ?? '';
$customer_type = $customer['customer_type'];
$status = $customer['status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form token. Please refresh and try again.';
    }

    $customer_code = trim($_POST['customer_code'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $customer_type = $_POST['customer_type'] ?? '';
    $status = $_POST['status'] ?? '';

    if ($customer_code === '') $errors[] = 'Customer code is required.';
    if ($full_name === '') $errors[] = 'Customer name is required.';
    if ($phone === '') $errors[] = 'Phone number is required.';

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }

    if (!in_array($customer_type, ['Individual', 'Business'], true)) {
        $errors[] = 'Invalid customer type.';
    }

    if (!in_array($status, ['Active', 'Inactive'], true)) {
        $errors[] = 'Invalid status.';
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                "UPDATE customers
                 SET customer_code = ?, full_name = ?, email = ?, phone = ?,
                     address = ?, customer_type = ?, status = ?
                 WHERE id = ?"
            );

            $stmt->execute([
                $customer_code,
                $full_name,
                $email !== '' ? $email : null,
                $phone,
                $address !== '' ? $address : null,
                $customer_type,
                $status,
                $id
            ]);

            header('Location: view_customer.php?id=' . $id . '&updated=1');
            exit;
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                $errors[] = 'That customer code is already in use.';
            } else {
                $errors[] = 'Unable to update the customer.';
                error_log($ex->getMessage());
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Customer | Sola</title>
<link rel="stylesheet" href="../../css/style.css">
<style>
body { background:#08111F; color:#F5F7FA; font-family:Arial,sans-serif; padding:25px; }
.container { max-width:800px; margin:auto; }
.panel { background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.12); border-radius:18px; padding:25px; backdrop-filter:blur(16px); }
h1 { color:#F5DDA5; }
label { display:block; margin:15px 0 7px; color:#A9B5C7; }
input, select, textarea { width:100%; box-sizing:border-box; padding:12px; background:#101D30; color:#F5F7FA; border:1px solid rgba(255,255,255,.18); border-radius:8px; }
textarea { min-height:100px; resize:vertical; }
button, .btn { display:inline-block; padding:11px 16px; border:0; border-radius:8px; background:#E6BE72; color:#08111F; font-weight:bold; text-decoration:none; cursor:pointer; margin-top:18px; }
.btn-secondary { background:#26364D; color:white; }
.error { background:rgba(255,115,115,.12); border:1px solid #FF7373; border-radius:8px; padding:12px; margin:12px 0; }
</style>
</head>
<body>
<div class="container">
<div class="panel">
    <h1>Edit Customer</h1>

    <?php if ($errors): ?>
    <div class="error">
        <?php foreach ($errors as $error): ?>
            <p><?= e($error) ?></p>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="edit_customer.php?id=<?= (int)$id ?>">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

        <label for="customer_code">Customer Code *</label>
        <input id="customer_code" name="customer_code" maxlength="30" required
               value="<?= e($customer_code) ?>">

        <label for="full_name">Full Name *</label>
        <input id="full_name" name="full_name" maxlength="150" required
               value="<?= e($full_name) ?>">

        <label for="phone">Phone Number *</label>
        <input id="phone" name="phone" maxlength="30" required
               value="<?= e($phone) ?>">

        <label for="email">Email Address</label>
        <input id="email" name="email" type="email" maxlength="150"
               value="<?= e($email) ?>">

        <label for="address">Address</label>
        <textarea id="address" name="address"><?= e($address) ?></textarea>

        <label for="customer_type">Customer Type</label>
        <select id="customer_type" name="customer_type">
            <option value="Individual" <?= $customer_type === 'Individual' ? 'selected' : '' ?>>Individual</option>
            <option value="Business" <?= $customer_type === 'Business' ? 'selected' : '' ?>>Business</option>
        </select>

        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="Active" <?= $status === 'Active' ? 'selected' : '' ?>>Active</option>
            <option value="Inactive" <?= $status === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>

        <button type="submit">Update Customer</button>
        <a class="btn btn-secondary" href="view_customer.php?id=<?= (int)$id ?>">Cancel</a>
    </form>
</div>
</div>
</body>
</html>
