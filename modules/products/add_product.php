
<?php
session_start();

require_once __DIR__ . '/../../config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {
        $message = 'Invalid form submission. Please refresh the page.';
    } else {
        $name = trim($_POST['product_name'] ?? '');
        $sku = trim($_POST['sku'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $quantityInput = $_POST['quantity'] ?? '';
        $priceInput = $_POST['unit_price'] ?? '';
        $thresholdInput = $_POST['low_stock_threshold'] ?? '5';

        $quantity = filter_var($quantityInput, FILTER_VALIDATE_INT);
        $threshold = filter_var($thresholdInput, FILTER_VALIDATE_INT);

        $validPrice = is_string($priceInput)
            && is_numeric($priceInput)
            && is_finite((float) $priceInput);

        if ($name === '' || $sku === '' || $category === '') {
            $message = 'Please complete all product details.';
        } elseif (strlen($name) > 150 ||
                  strlen($sku) > 50 ||
                  strlen($category) > 100) {
            $message = 'One or more fields are too long.';
        } elseif ($quantity === false || $quantity < 0 ||
                  $threshold === false || $threshold < 0) {
            $message = 'Quantity and stock threshold must be non-negative whole numbers.';
        } elseif (!$validPrice || (float) $priceInput < 0 ||
                  (float) $priceInput > 9999999999.99) {
            $message = 'Enter a valid non-negative unit price.';
        } else {
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO products
                    (product_name, sku, category, quantity,
                     unit_price, low_stock_threshold)
                    VALUES (?, ?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $name,
                    $sku,
                    $category,
                    $quantity,
                    $priceInput,
                    $threshold
                ]);

                header(
                    'Location: ../../database/list_products.php?added=1'
                );
                exit;

            } catch (PDOException $e) {
                error_log('Sola product insert failed: ' . $e->getMessage());
                $message = 'Could not save the product. Check that its SKU is unique and try again.';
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
    <title>SOLA | Add Product</title>
    <link rel="stylesheet" href="../../css/style.css">
</head>
<body style="padding:30px;">

    <main style="max-width:650px; margin:30px auto;">
        <section class="glass-panel" style="padding:30px;">

            <p style="color:var(--color-gold); letter-spacing:2px;">
                SOLA INVENTORY
            </p>

            <h1>Add New Product</h1>

            <?php if ($message !== ''): ?>
                <p role="alert" style="color:var(--color-danger);">
                    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <label>Product Name</label>
                <input name="product_name" maxlength="150" required
                    style="display:block;width:100%;padding:12px;margin:8px 0 18px;"
                    placeholder="e.g. Solar Panel 600W">

                <label>SKU (unique product code)</label>
                <input name="sku" maxlength="50" required
                    style="display:block;width:100%;padding:12px;margin:8px 0 18px;"
                    placeholder="e.g. SOL-PAN-002">

                <label>Category</label>
                <select name="category" required
                    style="display:block;width:100%;padding:12px;margin:8px 0 18px;">
                    <option value="">Select a category</option>
                    <option value="Solar Panels">Solar Panels</option>
                    <option value="Inverters">Inverters</option>
                    <option value="Batteries">Batteries</option>
                    <option value="Accessories">Accessories</option>
                </select>

                <label>Quantity in Stock</label>
                <input type="number" name="quantity" min="0" step="1"
                    required
                    style="display:block;width:100%;padding:12px;margin:8px 0 18px;"
                    value="0">

                <label>Unit Price (LKR)</label>
                <input type="number" name="unit_price" min="0"
                    max="9999999999.99" step="0.01" required
                    style="display:block;width:100%;padding:12px;margin:8px 0 18px;"
                    placeholder="0.00">

                <label>Low Stock Alert Threshold</label>
                <input type="number" name="low_stock_threshold"
                    min="0" step="1" value="5" required
                    style="display:block;width:100%;padding:12px;margin:8px 0 22px;">

                <button class="gold-button" type="submit">
                    Save Product
                </button>

                <a href="../../database/list_products.php"
                    style="color:var(--color-gold);margin-left:15px;">
                    View Products
                </a>
            </form>

        </section>
    </main>

</body>
</html>
