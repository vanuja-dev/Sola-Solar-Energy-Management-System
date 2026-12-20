
<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$customers = $pdo->query(
    "SELECT id, customer_code, full_name
     FROM customers WHERE status = 'Active'
     ORDER BY full_name"
)->fetchAll(PDO::FETCH_ASSOC);

$products = $pdo->query(
    "SELECT id, product_name, sku, quantity, unit_price
     FROM products ORDER BY product_name"
)->fetchAll(PDO::FETCH_ASSOC);

$errors = [];
$customerId = '';
$productId = '';
$quantity = '1';
$notes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form token. Refresh the page and try again.';
    }

    $customerId = filter_var(
        $_POST['customer_id'] ?? '',
        FILTER_VALIDATE_INT
    );
    $productId = filter_var(
        $_POST['product_id'] ?? '',
        FILTER_VALIDATE_INT
    );
    $quantity = filter_var(
        $_POST['quantity'] ?? '',
        FILTER_VALIDATE_INT
    );
    $notes = trim($_POST['notes'] ?? '');

    if (!$customerId || !$productId) {
        $errors[] = 'Please select a valid customer and product.';
    }
    if (!$quantity || $quantity < 1) {
        $errors[] = 'Quantity must be at least 1.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "SELECT id FROM customers
                 WHERE id = ? AND status = 'Active'"
            );
            $stmt->execute([$customerId]);
            if (!$stmt->fetch()) {
                throw new RuntimeException('The selected customer is not active.');
            }

            // Lock the product row to avoid reserving the same stock twice.
            $stmt = $pdo->prepare(
                "SELECT id, quantity, unit_price
                 FROM products WHERE id = ? FOR UPDATE"
            );
            $stmt->execute([$productId]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$product) {
                throw new RuntimeException('The selected product was not found.');
            }

            if ((int)$product['quantity'] < $quantity) {
                throw new RuntimeException(
                    'Insufficient stock. Available quantity: ' .
                    (int)$product['quantity']
                );
            }

            $unitPrice = (float)$product['unit_price'];
            $total = round($unitPrice * $quantity, 2);
            $orderCode = 'ORD-' . date('Ymd') . '-' .
                         strtoupper(bin2hex(random_bytes(3)));

            $stmt = $pdo->prepare(
                "INSERT INTO orders
                (order_code, customer_id, product_id, quantity,
                 unit_price, total_amount, status, notes)
                 VALUES (?, ?, ?, ?, ?, ?, 'Pending', ?)"
            );
            $stmt->execute([
                $orderCode,
                $customerId,
                $productId,
                $quantity,
                $unitPrice,
                $total,
                $notes !== '' ? $notes : null
            ]);

            $orderId = (int)$pdo->lastInsertId();

            $stmt = $pdo->prepare(
                "UPDATE products SET quantity = quantity - ?
                 WHERE id = ? AND quantity >= ?"
            );
            $stmt->execute([$quantity, $productId, $quantity]);

            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('Stock could not be reserved.');
            }

            $pdo->commit();

            header('Location: view_order.php?id=' . $orderId . '&created=1');
            exit;

        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = $ex instanceof RuntimeException
                ? $ex->getMessage()
                : 'Could not create the order. Please check the database.';
            if (!($ex instanceof RuntimeException)) {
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
<title>Create Order | Sola</title>
<link rel="stylesheet" href="../../css/style.css">
<style>
body{background:#08111F;color:#F5F7FA;font-family:Arial,sans-serif;padding:25px}
.container{max-width:800px;margin:auto}
.panel{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:18px;padding:25px;backdrop-filter:blur(16px)}
h1{color:#F5DDA5}
label{display:block;margin:15px 0 7px;color:#A9B5C7}
input,select,textarea{width:100%;box-sizing:border-box;padding:12px;background:#101D30;color:#F5F7FA;border:1px solid rgba(255,255,255,.18);border-radius:8px}
textarea{min-height:90px}
button,.btn{display:inline-block;margin-top:18px;padding:11px 16px;border:0;border-radius:8px;background:#E6BE72;color:#08111F;font-weight:bold;text-decoration:none;cursor:pointer}
.secondary{background:#26364D;color:white}
.error{background:rgba(255,115,115,.12);border:1px solid #FF7373;border-radius:8px;padding:12px}
.muted{color:#A9B5C7}
</style>
</head>
<body>
<div class="container">
<div class="panel">
    <h1>Create Order</h1>
    <p class="muted">Select a customer and a product to place an order.</p>

    <?php if ($errors): ?>
        <div class="error">
        <?php foreach ($errors as $error): ?>
            <p><?= e($error) ?></p>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!$customers): ?>
        <p class="error">No active customers found. Add or activate a customer first.</p>
    <?php endif; ?>

    <?php if (!$products): ?>
        <p class="error">No products found. Add a product first.</p>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

        <label for="customer_id">Customer *</label>
        <select name="customer_id" id="customer_id" required>
            <option value="">Choose a customer</option>
            <?php foreach ($customers as $customer): ?>
            <option value="<?= (int)$customer['id'] ?>"
                <?= (string)$customerId === (string)$customer['id'] ? 'selected' : '' ?>>
                <?= e($customer['customer_code'] . ' - ' . $customer['full_name']) ?>
            </option>
            <?php endforeach; ?>
        </select>

        <label for="product_id">Product *</label>
        <select name="product_id" id="product_id" required>
            <option value="">Choose a product</option>
            <?php foreach ($products as $product): ?>
            <option value="<?= (int)$product['id'] ?>"
                data-price="<?= e($product['unit_price']) ?>"
                data-stock="<?= (int)$product['quantity'] ?>"
                <?= (string)$productId === (string)$product['id'] ? 'selected' : '' ?>>
                <?= e($product['product_name'] . ' (' . $product['sku'] .
                    ') — Stock: ' . $product['quantity'] .
                    ' — LKR ' . number_format((float)$product['unit_price'], 2)) ?>
            </option>
            <?php endforeach; ?>
        </select>

        <label for="quantity">Quantity *</label>
        <input type="number" id="quantity" name="quantity"
               min="1" required value="<?= e($quantity) ?>">

        <p id="estimate" class="muted">Select a product to see the estimated total.</p>

        <label for="notes">Order Notes</label>
        <textarea id="notes" name="notes" maxlength="2000"
                  placeholder="Optional delivery or order notes"><?= e($notes) ?></textarea>

        <button type="submit" <?= (!$customers || !$products) ? 'disabled' : '' ?>>
            Create Order
        </button>
        <a class="btn secondary" href="index.php">Cancel</a>
    </form>
</div>
</div>

<script>
const productSelect = document.getElementById('product_id');
const quantityInput = document.getElementById('quantity');
const estimate = document.getElementById('estimate');

function updateEstimate() {
    const option = productSelect.options[productSelect.selectedIndex];
    const price = Number(option?.dataset.price || 0);
    const stock = Number(option?.dataset.stock || 0);
    const quantity = Number(quantityInput.value || 0);

    if (!option || !option.value) {
        estimate.textContent = 'Select a product to see the estimated total.';
        return;
    }

    const total = price * quantity;
    estimate.textContent =
        'Available stock: ' + stock +
        ' | Estimated total: LKR ' +
        total.toLocaleString('en-LK', {minimumFractionDigits: 2, maximumFractionDigits: 2});

    if (quantity > stock) {
        estimate.textContent += ' — Quantity exceeds available stock.';
    }
}

productSelect.addEventListener('change', updateEstimate);
quantityInput.addEventListener('input', updateEstimate);
updateEstimate();
</script>
</body>
</html>
