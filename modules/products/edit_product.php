
<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid product ID.');
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    http_response_code(404);
    exit('Product not found.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {
        $message = 'Invalid form submission. Refresh and try again.';
    } else {
        $name = trim($_POST['product_name'] ?? '');
        $sku = trim($_POST['sku'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $quantityInput = $_POST['quantity'] ?? '';
        $priceInput = $_POST['unit_price'] ?? '';
        $thresholdInput = $_POST['low_stock_threshold'] ?? '';

        $quantity = filter_var($quantityInput, FILTER_VALIDATE_INT);
        $threshold = filter_var($thresholdInput, FILTER_VALIDATE_INT);

        $validPrice = is_string($priceInput)
            && is_numeric($priceInput)
            && is_finite((float)$priceInput);

        if ($name === '' || $sku === '' || $category === '') {
            $message = 'Complete all product fields.';
        } elseif (strlen($name) > 150 || strlen($sku) > 50 ||
                  strlen($category) > 100) {
            $message = 'One or more fields are too long.';
        } elseif ($quantity === false || $quantity < 0 ||
                  $threshold === false || $threshold < 0) {
            $message = 'Quantity and threshold must be non-negative whole numbers.';
        } elseif (!$validPrice || (float)$priceInput < 0 ||
                  (float)$priceInput > 9999999999.99) {
            $message = 'Enter a valid non-negative price.';
        } else {
            try {
                $update = $pdo->prepare(
                    "UPDATE products
                     SET product_name = ?, sku = ?, category = ?,
                         quantity = ?, unit_price = ?,
                         low_stock_threshold = ?
                     WHERE id = ?"
                );

                $update->execute([
                    $name, $sku, $category, $quantity,
                    $priceInput, $threshold, $id
                ]);

                header('Location: index.php?updated=1');
                exit;
            } catch (PDOException $e) {
                error_log('Sola product update failed: ' . $e->getMessage());
                $message = 'Could not update. Check whether the SKU is already used.';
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
    <title>SOLA | Edit Product</title>
    <link rel="stylesheet" href="../../css/style.css">
</head>
<body style="padding:30px;">
<main style="max-width:650px;margin:30px auto;">
    <section class="glass-panel" style="padding:30px;">
        <h1 style="color:var(--color-gold);">Edit Product</h1>

        <?php if ($message !== ''): ?>
            <p role="alert" style="color:var(--color-danger);">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <label>Product Name</label>
            <input name="product_name" required maxlength="150"
                value="<?= htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8') ?>"
                style="display:block;width:100%;padding:12px;margin:8px 0 18px;">

            <label>SKU</label>
            <input name="sku" required maxlength="50"
                value="<?= htmlspecialchars($product['sku'], ENT_QUOTES, 'UTF-8') ?>"
                style="display:block;width:100%;padding:12px;margin:8px 0 18px;">

            <label>Category</label>
            <select name="category" required
                style="display:block;width:100%;padding:12px;margin:8px 0 18px;">
                <?php foreach (['Solar Panels','Inverters','Batteries','Accessories'] as $category): ?>
                    <option value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>"
                        <?= $product['category'] === $category ? 'selected' : '' ?>>
                        <?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Quantity</label>
            <input type="number" name="quantity" min="0" step="1" required
                value="<?= (int)$product['quantity'] ?>"
                style="display:block;width:100%;padding:12px;margin:8px 0 18px;">

            <label>Unit Price (LKR)</label>
            <input type="number" name="unit_price" min="0"
                max="9999999999.99" step="0.01" required
                value="<?= htmlspecialchars((string)$product['unit_price'], ENT_QUOTES, 'UTF-8') ?>"
                style="display:block;width:100%;padding:12px;margin:8px 0 18px;">

            <label>Low Stock Threshold</label>
            <input type="number" name="low_stock_threshold" min="0"
                step="1" required
                value="<?= (int)$product['low_stock_threshold'] ?>"
                style="display:block;width:100%;padding:12px;margin:8px 0 22px;">

            <button class="gold-button" type="submit">Update Product</button>
            <a href="index.php" style="color:var(--color-gold);margin-left:12px;">
                Cancel
            </a>
        </form>
    </section>
</main>
</body>
</html>
