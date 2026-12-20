
<?php
require_once __DIR__ . '/../../config/database.php';

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$products = [];
$totalProducts = 0;
$totalUnits = 0;
$lowStockCount = 0;
$totalStockValue = 0;

try {
    $stmt = $pdo->query("
        SELECT id, product_name, sku, category, quantity,
               unit_price, low_stock_threshold, created_at
        FROM products
        ORDER BY id DESC
    ");

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalProducts = count($products);

    foreach ($products as $product) {
        $quantity = (int)$product['quantity'];
        $threshold = (int)$product['low_stock_threshold'];

        $totalUnits += $quantity;
        $totalStockValue += $quantity * (float)$product['unit_price'];

        if ($quantity <= $threshold) {
            $lowStockCount++;
        }
    }
} catch (PDOException $e) {
    error_log('Sola products error: ' . $e->getMessage());
    http_response_code(500);
    exit('Unable to load products. Please check your database connection and products table.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sola | Products & Stock</title>

    <link rel="stylesheet" href="../../css/style.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 28px;
            background:
                radial-gradient(
                    circle at top right,
                    rgba(230, 190, 114, 0.13),
                    transparent 35%
                ),
                #08111F;
            color: #F5F7FA;
            font-family: Arial, sans-serif;
        }

        .page-container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 28px;
        }

        .brand-label {
            color: #E6BE72;
            letter-spacing: 4px;
            font-size: 12px;
            font-weight: bold;
        }

        .topbar h1 {
            margin: 10px 0;
            font-size: clamp(25px, 4vw, 36px);
        }

        .gold {
            color: #E6BE72;
        }

        .muted {
            color: #A9B5C7;
        }

        .topbar p {
            margin-bottom: 0;
        }

        .header-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .btn {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            padding: 12px 17px;
            border: 1px solid rgba(230, 190, 114, 0.3);
            border-radius: 10px;
            background: rgba(230, 190, 114, 0.08);
            color: #F5DDA5;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .btn:hover {
            transform: translateY(-1px);
            border-color: #E6BE72;
            background: rgba(230, 190, 114, 0.16);
        }

        .btn.primary {
            background: #E6BE72;
            color: #08111F;
            border-color: #E6BE72;
        }

        .btn.primary:hover {
            background: #F5DDA5;
        }

        .btn.small {
            padding: 8px 11px;
            font-size: 12px;
        }

        .btn.danger {
            color: #FF9999;
            border-color: rgba(255, 115, 115, 0.3);
            background: rgba(255, 115, 115, 0.08);
        }

        .glass {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 18px;
            padding: 22px;
            backdrop-filter: blur(18px);
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.18);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 25px;
        }

        .stat-card {
            padding: 21px;
        }

        .stat-label {
            color: #A9B5C7;
            font-size: 13px;
        }

        .stat-value {
            margin-top: 12px;
            font-size: clamp(22px, 3vw, 29px);
            font-weight: bold;
            overflow-wrap: anywhere;
        }

        .stat-icon {
            font-size: 22px;
            margin-bottom: 13px;
        }

        .inventory-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 20px;
        }

        .inventory-header h2 {
            margin: 0 0 7px;
        }

        .search-box {
            position: relative;
            flex: 1;
            min-width: 220px;
            max-width: 420px;
        }

        .search-box input {
            width: 100%;
            padding: 13px 15px 13px 42px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 11px;
            background: rgba(8, 17, 31, 0.7);
            color: #F5F7FA;
            font-size: 14px;
        }

        .search-box input:focus {
            outline: 2px solid rgba(230, 190, 114, 0.35);
            border-color: #E6BE72;
        }

        .search-icon {
            position: absolute;
            left: 15px;
            top: 12px;
            color: #A9B5C7;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 950px;
            border-collapse: collapse;
        }

        th, td {
            padding: 15px 13px;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.09);
            vertical-align: middle;
        }

        th {
            color: #E6BE72;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            white-space: nowrap;
        }

        td {
            font-size: 13px;
        }

        tbody tr {
            transition: background 0.2s ease;
        }

        tbody tr:hover {
            background: rgba(255, 255, 255, 0.035);
        }

        .product-name {
            font-weight: bold;
            color: #F5F7FA;
        }

        .sku {
            color: #A9B5C7;
            font-size: 12px;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            white-space: nowrap;
        }

        .status.in-stock {
            color: #53D6A0;
            background: rgba(83, 214, 160, 0.1);
        }

        .status.low-stock {
            color: #FFD080;
            background: rgba(255, 208, 128, 0.1);
        }

        .status.out-stock {
            color: #FF9999;
            background: rgba(255, 115, 115, 0.1);
        }

        .actions {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
        }

        .empty-state {
            padding: 45px 20px;
            text-align: center;
            color: #A9B5C7;
        }

        .empty-state .emoji {
            font-size: 36px;
            margin-bottom: 12px;
        }

        .table-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            padding-top: 18px;
            color: #A9B5C7;
            font-size: 13px;
        }

        .footer-note {
            text-align: center;
            margin-top: 28px;
            color: #A9B5C7;
            font-size: 12px;
        }

        @media (max-width: 950px) {
            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            body {
                padding: 14px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .glass {
                padding: 16px;
            }

            .header-actions,
            .header-actions .btn {
                width: 100%;
            }

            .search-box {
                max-width: none;
                width: 100%;
            }
        }

        @media print {
            body {
                background: white;
                color: black;
                padding: 0;
            }

            .no-print,
            .actions {
                display: none !important;
            }

            .glass {
                background: white;
                color: black;
                box-shadow: none;
                border: 1px solid #ddd;
            }

            th {
                color: black;
            }

            .product-name {
                color: black;
            }

            .muted,
            .stat-label {
                color: #444;
            }

            table {
                min-width: 0;
            }

            th, td {
                padding: 8px;
                border-bottom: 1px solid #ddd;
            }
        }
    </style>
</head>

<body>
<div class="page-container">

    <!-- PAGE HEADER -->
    <header class="topbar">
        <div>
            <div class="brand-label">S O L A · MANAGEMENT SYSTEM</div>

            <h1>
                Products <span class="gold">& Stock</span>
            </h1>

            <p class="muted">
                Manage solar products, inventory levels, and stock value.
            </p>
        </div>

        <div class="header-actions no-print">
            <!-- Correct link to the main Sola dashboard -->
            <a href="../../index.php" class="btn">
                ← Dashboard
            </a>

            <a href="add_product.php" class="btn primary">
                + Add Product
            </a>
        </div>
    </header>

    <!-- INVENTORY SUMMARY -->
    <section class="stats-grid">
        <div class="glass stat-card">
            <div class="stat-icon">📦</div>
            <div class="stat-label">Total Products</div>
            <div class="stat-value"><?= number_format($totalProducts) ?></div>
        </div>

        <div class="glass stat-card">
            <div class="stat-icon">☀️</div>
            <div class="stat-label">Units in Stock</div>
            <div class="stat-value"><?= number_format($totalUnits) ?></div>
        </div>

        <div class="glass stat-card">
            <div class="stat-icon">💰</div>
            <div class="stat-label">Total Stock Value</div>
            <div class="stat-value">
                Rs. <?= number_format($totalStockValue, 2) ?>
            </div>
        </div>

        <div class="glass stat-card">
            <div class="stat-icon">⚠️</div>
            <div class="stat-label">Low / Out of Stock</div>
            <div class="stat-value"><?= number_format($lowStockCount) ?></div>
        </div>
    </section>

    <!-- PRODUCT INVENTORY -->
    <section class="glass">

        <div class="inventory-header">
            <div>
                <h2>Inventory List</h2>
                <p class="muted">
                    Search by product name, SKU, category, or stock status.
                </p>
            </div>

            <div class="search-box no-print">
                <span class="search-icon">⌕</span>
                <input
                    type="search"
                    id="productSearch"
                    placeholder="Search products..."
                    autocomplete="off"
                    aria-label="Search products"
                >
            </div>
        </div>

        <div class="table-wrapper">
            <table id="productsTable">
                <thead>
                <tr>
                    <th>Product</th>
                    <th>SKU</th>
                    <th>Category</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Stock Value</th>
                    <th>Status</th>
                    <th class="no-print">Actions</th>
                </tr>
                </thead>

                <tbody id="productsTableBody">

                <?php foreach ($products as $product): ?>
                    <?php
                    $quantity = (int)$product['quantity'];
                    $threshold = (int)$product['low_stock_threshold'];
                    $unitPrice = (float)$product['unit_price'];
                    $stockValue = $quantity * $unitPrice;

                    if ($quantity <= 0) {
                        $statusText = 'Out of Stock';
                        $statusClass = 'out-stock';
                    } elseif ($quantity <= $threshold) {
                        $statusText = 'Low Stock';
                        $statusClass = 'low-stock';
                    } else {
                        $statusText = 'In Stock';
                        $statusClass = 'in-stock';
                    }
                    ?>

                    <tr class="product-row">
                        <td>
                            <div class="product-name">
                                <?= h($product['product_name']) ?>
                            </div>
                        </td>

                        <td>
                            <span class="sku"><?= h($product['sku']) ?></span>
                        </td>

                        <td><?= h($product['category']) ?></td>

                        <td><?= number_format($quantity) ?></td>

                        <td>Rs. <?= number_format($unitPrice, 2) ?></td>

                        <td>Rs. <?= number_format($stockValue, 2) ?></td>

                        <td>
                            <span class="status <?= h($statusClass) ?>">
                                <?= h($statusText) ?>
                            </span>
                        </td>

                        <td class="no-print">
                            <div class="actions">
                                <a
                                    class="btn small"
                                    href="edit_product.php?id=<?= (int)$product['id'] ?>"
                                >
                                    Edit
                                </a>

                                <a
                                    class="btn small danger"
                                    href="delete_product.php?id=<?= (int)$product['id'] ?>"
                                    onclick="return confirm('Are you sure you want to delete this product?');"
                                >
                                    Delete
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>

                </tbody>
            </table>
        </div>

        <div id="noResults" class="empty-state" style="display:none;">
            <div class="emoji">🔍</div>
            <h3>No matching products</h3>
            <p>Try a different product name, SKU, or category.</p>
        </div>

        <?php if (empty($products)): ?>
            <div class="empty-state" id="emptyInventory">
                <div class="emoji">☀️</div>
                <h3>Your inventory is empty</h3>
                <p>Add your first solar product to get started.</p>
                <a href="add_product.php" class="btn primary no-print">
                    + Add Your First Product
                </a>
            </div>
        <?php endif; ?>

        <div class="table-footer">
            <span id="resultCount">
                Showing <?= number_format($totalProducts) ?> products
            </span>

            <span>Inventory Management · Sola</span>
        </div>

    </section>

    <footer class="footer-note">
        Sola Solar Energy Management System · Products & Stock
    </footer>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('productSearch');
    const tableBody = document.getElementById('productsTableBody');
    const rows = Array.from(tableBody.querySelectorAll('.product-row'));
    const noResults = document.getElementById('noResults');
    const resultCount = document.getElementById('resultCount');
    const table = document.getElementById('productsTable');

    function filterProducts() {
        const searchTerm = searchInput.value.trim().toLowerCase();
        let visibleCount = 0;

        rows.forEach(function (row) {
            const rowText = row.textContent.toLowerCase();
            const matches = rowText.includes(searchTerm);

            row.style.display = matches ? '' : 'none';

            if (matches) {
                visibleCount++;
            }
        });

        resultCount.textContent =
            'Showing ' + visibleCount + ' of ' + rows.length + ' products';

        noResults.style.display =
            rows.length > 0 && visibleCount === 0 ? 'block' : 'none';

        table.style.display =
            rows.length > 0 && visibleCount === 0 ? 'none' : 'table';
    }

    searchInput.addEventListener('input', filterProducts);
});
</script>

</body>
</html>
