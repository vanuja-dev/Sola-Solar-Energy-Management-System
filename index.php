
<?php
session_start();

require_once __DIR__ . '/config/database.php';

/*
|--------------------------------------------------------------------------
| Sola Dashboard
| Load real inventory statistics from the database.
|--------------------------------------------------------------------------
*/

$totalProducts = 0;
$totalUnits = 0;
$inventoryValue = 0;
$lowStockCount = 0;

try {
    $stmt = $pdo->query(
        "SELECT
            COUNT(*) AS total_products,
            COALESCE(SUM(quantity), 0) AS total_units,
            COALESCE(SUM(quantity * unit_price), 0) AS inventory_value,
            COALESCE(
                SUM(
                    CASE
                        WHEN quantity <= low_stock_threshold THEN 1
                        ELSE 0
                    END
                ), 0
            ) AS low_stock_count
         FROM products"
    );

    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    $totalProducts = (int) ($stats['total_products'] ?? 0);
    $totalUnits = (int) ($stats['total_units'] ?? 0);
    $inventoryValue = (float) ($stats['inventory_value'] ?? 0);
    $lowStockCount = (int) ($stats['low_stock_count'] ?? 0);

} catch (PDOException $e) {
    error_log('Sola dashboard statistics error: ' . $e->getMessage());
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sola | Solar Energy Management</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        :root {
            --sidebar-width: 250px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background:
                radial-gradient(
                    circle at 80% 5%,
                    rgba(57, 91, 150, 0.20),
                    transparent 32%
                ),
                radial-gradient(
                    circle at 10% 90%,
                    rgba(230, 190, 114, 0.08),
                    transparent 30%
                ),
                var(--color-background, #08111F);
            color: var(--color-text, #F5F7FA);
            font-family: Arial, Helvetica, sans-serif;
        }

        a {
            text-decoration: none;
        }

        .app-layout {
            min-height: 100vh;
        }

        .sidebar {
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 1000;
            width: var(--sidebar-width);
            padding: 26px 17px;
            overflow-y: auto;
            background: rgba(8, 17, 31, 0.88);
            border-right: 1px solid var(--color-border);
            backdrop-filter: blur(22px);
            -webkit-backdrop-filter: blur(22px);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 4px 10px 30px;
        }

        .brand-icon {
            display: grid;
            place-items: center;
            width: 43px;
            height: 43px;
            border-radius: 13px;
            background: linear-gradient(
                135deg,
                var(--color-gold-light),
                var(--color-gold)
            );
            color: #08111F;
            font-size: 23px;
            font-weight: 800;
        }

        .brand-name {
            margin: 0;
            color: var(--color-gold-light);
            font-size: 25px;
            letter-spacing: 3px;
        }

        .brand-subtitle {
            margin: 4px 0 0;
            color: var(--color-muted);
            font-size: 10px;
            letter-spacing: 1.5px;
        }

        .nav-label {
            padding: 12px 12px 10px;
            color: var(--color-muted);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.8px;
            text-transform: uppercase;
        }

        .sidebar-nav {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 13px 14px;
            border: 1px solid transparent;
            border-radius: 11px;
            color: var(--color-text);
            font-size: 14px;
            transition:
                background 0.2s ease,
                border-color 0.2s ease,
                color 0.2s ease;
        }

        .nav-link:hover,
        .nav-link.active {
            color: var(--color-gold-light);
            background: rgba(230, 190, 114, 0.10);
            border-color: rgba(230, 190, 114, 0.20);
        }

        .nav-icon {
            display: inline-grid;
            place-items: center;
            width: 23px;
            font-size: 17px;
        }

        .sidebar-bottom {
            margin-top: 35px;
            padding: 15px;
            border: 1px solid var(--color-border);
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.035);
        }

        .sidebar-bottom strong {
            display: block;
            margin-bottom: 7px;
            color: var(--color-gold-light);
            font-size: 12px;
        }

        .sidebar-bottom p {
            margin: 0;
            color: var(--color-muted);
            font-size: 12px;
            line-height: 1.6;
        }

        .main-content {
            min-height: 100vh;
            margin-left: var(--sidebar-width);
            padding: 28px 34px 40px;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            flex-wrap: wrap;
            margin-bottom: 35px;
        }

        .page-heading h1 {
            margin: 0;
            font-size: clamp(24px, 3vw, 32px);
            letter-spacing: -0.5px;
        }

        .page-heading p {
            margin: 9px 0 0;
            color: var(--color-muted);
            font-size: 14px;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .system-status {
            padding: 9px 13px;
            border: 1px solid rgba(83, 214, 160, 0.25);
            border-radius: 20px;
            background: rgba(83, 214, 160, 0.08);
            color: var(--color-success);
            font-size: 12px;
        }

        .welcome-panel {
            position: relative;
            overflow: hidden;
            padding: 30px;
            margin-bottom: 28px;
            border: 1px solid var(--color-border);
            border-radius: 20px;
            background:
                linear-gradient(
                    110deg,
                    rgba(230, 190, 114, 0.12),
                    rgba(255, 255, 255, 0.025) 55%,
                    rgba(70, 115, 185, 0.12)
                );
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
        }

        .welcome-panel h2 {
            max-width: 620px;
            margin: 0 0 12px;
            font-size: clamp(23px, 3vw, 34px);
            line-height: 1.3;
        }

        .welcome-panel h2 span {
            color: var(--color-gold-light);
        }

        .welcome-panel p {
            max-width: 600px;
            margin: 0;
            color: var(--color-muted);
            font-size: 14px;
            line-height: 1.8;
        }

        .section-title {
            margin: 0 0 18px;
            font-size: 18px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 17px;
            margin-bottom: 32px;
        }

        .stat-card {
            min-width: 0;
            padding: 21px;
            border: 1px solid var(--color-border);
            border-radius: 17px;
            background: rgba(255, 255, 255, 0.045);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
        }

        .stat-label {
            margin: 0 0 15px;
            color: var(--color-muted);
            font-size: 12px;
            line-height: 1.5;
        }

        .stat-value {
            display: block;
            overflow-wrap: anywhere;
            color: var(--color-text);
            font-size: clamp(22px, 2vw, 29px);
            font-weight: 700;
        }

        .stat-description {
            margin: 10px 0 0;
            color: var(--color-muted);
            font-size: 11px;
            line-height: 1.5;
        }

        .gold-value {
            color: var(--color-gold-light);
        }

        .warning-value {
            color: var(--color-danger);
        }

        .modules-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 17px;
        }

        .module-card {
            display: block;
            min-width: 0;
            padding: 22px;
            border: 1px solid var(--color-border);
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.035);
            color: var(--color-text);
            transition:
                transform 0.2s ease,
                border-color 0.2s ease,
                background 0.2s ease;
        }

        .module-card:hover {
            transform: translateY(-3px);
            border-color: rgba(230, 190, 114, 0.45);
            background: rgba(255, 255, 255, 0.065);
        }

        .module-card-icon {
            display: grid;
            place-items: center;
            width: 44px;
            height: 44px;
            margin-bottom: 17px;
            border: 1px solid rgba(230, 190, 114, 0.22);
            border-radius: 13px;
            background: rgba(230, 190, 114, 0.09);
            font-size: 21px;
        }

        .module-card h3 {
            margin: 0 0 9px;
            font-size: 16px;
        }

        .module-card p {
            min-height: 42px;
            margin: 0 0 16px;
            color: var(--color-muted);
            font-size: 12px;
            line-height: 1.7;
        }

        .module-card .open-module {
            color: var(--color-gold-light);
            font-size: 12px;
            font-weight: 700;
        }

        .footer {
            margin-top: 35px;
            padding-top: 18px;
            border-top: 1px solid var(--color-border);
            color: var(--color-muted);
            font-size: 11px;
            text-align: center;
        }

        .mobile-menu-button {
            display: none;
            padding: 9px 12px;
            border: 1px solid var(--color-border);
            border-radius: 9px;
            background: var(--color-surface);
            color: var(--color-text);
            font-size: 19px;
            cursor: pointer;
        }

        .sidebar-overlay {
            display: none;
        }

        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .modules-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .main-content {
                padding-right: 24px;
                padding-left: 24px;
            }
        }

        @media (max-width: 760px) {
            :root {
                --sidebar-width: 260px;
            }

            .sidebar {
                transform: translateX(-105%);
                transition: transform 0.25s ease;
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .sidebar-overlay.open {
                display: block;
                position: fixed;
                inset: 0;
                z-index: 900;
                background: rgba(0, 0, 0, 0.55);
            }

            .main-content {
                margin-left: 0;
                padding: 20px 16px 30px;
            }

            .mobile-menu-button {
                display: inline-block;
            }

            .topbar {
                align-items: flex-start;
                margin-bottom: 25px;
            }

            .topbar-right {
                width: 100%;
                justify-content: space-between;
            }

            .welcome-panel {
                padding: 23px;
            }

            .stats-grid {
                gap: 12px;
            }

            .stat-card {
                padding: 16px;
            }

            .modules-grid {
                grid-template-columns: 1fr;
            }

            .module-card p {
                min-height: auto;
            }
        }
    </style>
</head>

<body>
<div class="app-layout">

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <aside class="sidebar" id="sidebar">

        <a href="index.php" class="brand">
            <div class="brand-icon">☼</div>

            <div>
                <h1 class="brand-name">SOLA</h1>
                <p class="brand-subtitle">SOLAR MANAGEMENT</p>
            </div>
        </a>

        <div class="nav-label">Main Menu</div>

        <nav class="sidebar-nav">

            <a href="index.php" class="nav-link active">
                <span class="nav-icon">⌂</span>
                <span>Dashboard</span>
            </a>

            <a href="modules/products/index.php" class="nav-link">
                <span class="nav-icon">▦</span>
                <span>Products &amp; Stock</span>
            </a>

            <a href="modules/customers/index.php" class="nav-link">
                <span class="nav-icon">♙</span>
                <span>Customers</span>
            </a>

            <a href="modules/orders/index.php" class="nav-link">
                <span class="nav-icon">🛒</span>
                <span>Orders</span>
            </a>

            <a href="modules/maintenance/index.php" class="nav-link">
                <span class="nav-icon">⚙</span>
                <span>Maintenance</span>
            </a>

            <div class="nav-label">Business</div>

            <a href="modules/reports/index.php" class="nav-link">
                <span class="nav-icon">▤</span>
                <span>Reports</span>
            </a>

            <a href="modules/settings/index.php" class="nav-link">
                <span class="nav-icon">⚙</span>
                <span>Settings</span>
            </a>

        </nav>

        <div class="sidebar-bottom">
            <strong>☀ Solar Energy Management</strong>
            <p>One workspace to manage products, customers, orders, and maintenance.</p>
        </div>

    </aside>

    <main class="main-content">

        <header class="topbar">

            <div style="display:flex;align-items:center;gap:13px;">
                <button
                    type="button"
                    class="mobile-menu-button"
                    id="mobileMenuButton"
                    aria-label="Open navigation menu"
                    aria-expanded="false"
                >
                    ☰
                </button>

                <div class="page-heading">
                    <h1>Dashboard</h1>
                    <p>Your solar business at a glance.</p>
                </div>
            </div>

            <div class="topbar-right">
                <span class="system-status">● Sola Workspace</span>
                <span style="color:var(--color-muted);font-size:12px;">
                    <?= date('d M Y') ?>
                </span>
            </div>

        </header>

        <section class="welcome-panel">
            <h2>
                Welcome to your
                <span>solar management</span>
                workspace.
            </h2>

            <p>
                Monitor your inventory, manage customer relationships,
                organize orders, and keep track of maintenance operations
                from one central dashboard.
            </p>
        </section>

        <section aria-labelledby="overviewHeading">
            <h2 class="section-title" id="overviewHeading">
                Inventory Overview
            </h2>

            <div class="stats-grid">

                <article class="stat-card">
                    <p class="stat-label">Total Products</p>

                    <span class="stat-value gold-value">
                        <?= number_format($totalProducts) ?>
                    </span>

                    <p class="stat-description">
                        Different products recorded in inventory
                    </p>
                </article>

                <article class="stat-card">
                    <p class="stat-label">Total Units in Stock</p>

                    <span class="stat-value">
                        <?= number_format($totalUnits) ?>
                    </span>

                    <p class="stat-description">
                        Combined quantity across all products
                    </p>
                </article>

                <article class="stat-card">
                    <p class="stat-label">Estimated Inventory Value</p>

                    <span class="stat-value gold-value">
                        LKR <?= number_format($inventoryValue, 2) ?>
                    </span>

                    <p class="stat-description">
                        Quantity multiplied by recorded unit price
                    </p>
                </article>

                <article class="stat-card">
                    <p class="stat-label">Low-Stock Products</p>

                    <span class="stat-value <?= $lowStockCount > 0 ? 'warning-value' : '' ?>">
                        <?= number_format($lowStockCount) ?>
                    </span>

                    <p class="stat-description">
                        Products at or below their stock threshold
                    </p>
                </article>

            </div>
        </section>

        <section aria-labelledby="modulesHeading">
            <h2 class="section-title" id="modulesHeading">
                Management Modules
            </h2>

            <div class="modules-grid">

                <a href="modules/products/index.php" class="module-card">
                    <div class="module-card-icon">▦</div>
                    <h3>Products &amp; Stock</h3>
                    <p>
                        Manage solar panels, inverters, batteries,
                        quantities, prices, and stock levels.
                    </p>
                    <span class="open-module">Open Inventory →</span>
                </a>

                <a href="modules/customers/index.php" class="module-card">
                    <div class="module-card-icon">♙</div>
                    <h3>Customers</h3>
                    <p>
                        Maintain customer details, contact information,
                        and business relationships.
                    </p>
                    <span class="open-module">Open Customers →</span>
                </a>

                <a href="modules/orders/index.php" class="module-card">
                    <div class="module-card-icon">🛒</div>
                    <h3>Orders</h3>
                    <p>
                        Organize sales orders, order items, payments,
                        and order progress.
                    </p>
                    <span class="open-module">Open Orders →</span>
                </a>

                <a href="modules/maintenance/index.php" class="module-card">
                    <div class="module-card-icon">⚙</div>
                    <h3>Maintenance</h3>
                    <p>
                        Schedule service visits and track solar-system
                        maintenance requests.
                    </p>
                    <span class="open-module">Open Maintenance →</span>
                </a>

                <a href="modules/reports/index.php" class="module-card">
                    <div class="module-card-icon">▤</div>
                    <h3>Reports</h3>
                    <p>
                        Review inventory summaries, business performance,
                        and operational reports.
                    </p>
                    <span class="open-module">Open Reports →</span>
                </a>

                <a href="modules/settings/index.php" class="module-card">
                    <div class="module-card-icon">⚙</div>
                    <h3>Settings</h3>
                    <p>
                        Configure business information and system
                        preferences.
                    </p>
                    <span class="open-module">Open Settings →</span>
                </a>

            </div>
        </section>

        <footer class="footer">
            SOLA Solar Energy Management System
            &nbsp;|&nbsp;
            Smart Inventory. Better Operations.
        </footer>

    </main>

</div>

<script>
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const menuButton = document.getElementById('mobileMenuButton');

    function openSidebar() {
        sidebar.classList.add('open');
        overlay.classList.add('open');
        menuButton.setAttribute('aria-expanded', 'true');
    }

    function closeSidebar() {
        sidebar.classList.remove('open');
        overlay.classList.remove('open');
        menuButton.setAttribute('aria-expanded', 'false');
    }

    menuButton.addEventListener('click', function () {
        if (sidebar.classList.contains('open')) {
            closeSidebar();
        } else {
            openSidebar();
        }
    });

    overlay.addEventListener('click', closeSidebar);

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });
</script>

</body>
</html>
