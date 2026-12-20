<?php
require_once __DIR__ . '/../config/database.php';

$stmt = $pdo->query(
    "SELECT product_name, sku, category, quantity, unit_price
     FROM products
     ORDER BY id ASC"
);

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SOLA | Product Test</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body style="padding:30px;">

    <h1 style="color:var(--color-gold);">SOLA Products</h1>
    <p style="color:var(--color-muted);">
        Products retrieved from the database
    </p>

    <div class="glass-panel" style="padding:20px; overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse; text-align:left;">
            <thead>
                <tr>
                    <th style="padding:12px;">Product</th>
                    <th style="padding:12px;">SKU</th>
                    <th style="padding:12px;">Category</th>
                    <th style="padding:12px;">Quantity</th>
                    <th style="padding:12px;">Unit Price (LKR)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td style="padding:12px;">
                            <?= htmlspecialchars($product['product_name']) ?>
                        </td>
                        <td style="padding:12px;">
                            <?= htmlspecialchars($product['sku']) ?>
                        </td>
                        <td style="padding:12px;">
                            <?= htmlspecialchars($product['category']) ?>
                        </td>
                        <td style="padding:12px;">
                            <?= (int) $product['quantity'] ?>
                        </td>
                        <td style="padding:12px;">
                            <?= number_format((float) $product['unit_price'], 2) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <p>Total products: <?= count($products) ?></p>

</body>
</html>