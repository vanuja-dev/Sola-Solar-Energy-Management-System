
<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$search = trim($_GET['search'] ?? '');

try {
    if ($search !== '') {
        $stmt = $pdo->prepare(
            "SELECT * FROM customers
             WHERE full_name LIKE ?
                OR customer_code LIKE ?
                OR phone LIKE ?
                OR email LIKE ?
             ORDER BY id DESC"
        );
        $term = "%$search%";
        $stmt->execute([$term, $term, $term, $term]);
    } else {
        $stmt = $pdo->query(
            "SELECT * FROM customers ORDER BY id DESC"
        );
    }

    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $total = count($customers);
} catch (PDOException $e) {
    die('Unable to load customers. Please check the database table.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Customers | Sola</title>
<link rel="stylesheet" href="../../css/style.css">
<style>
body {
    background: #08111F;
    color: #F5F7FA;
    font-family: Arial, sans-serif;
    padding: 25px;
}
.container { max-width: 1200px; margin: auto; }
.panel {
    background: rgba(255,255,255,.06);
    border: 1px solid rgba(255,255,255,.12);
    border-radius: 18px;
    padding: 24px;
    margin-bottom: 20px;
    backdrop-filter: blur(16px);
}
.top, .actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}
h1 { color: #F5DDA5; }
input, select {
    background: #101D30;
    color: #F5F7FA;
    border: 1px solid rgba(255,255,255,.18);
    padding: 11px;
    border-radius: 8px;
}
button, .btn {
    display: inline-block;
    border: 0;
    border-radius: 8px;
    padding: 10px 14px;
    background: #E6BE72;
    color: #08111F;
    text-decoration: none;
    font-weight: bold;
    cursor: pointer;
}
.btn-secondary { background: #26364D; color: white; }
.btn-danger { background: #8F343C; color: white; }
table { width: 100%; border-collapse: collapse; margin-top: 18px; }
th, td {
    text-align: left;
    padding: 13px 10px;
    border-bottom: 1px solid rgba(255,255,255,.1);
}
th { color: #F5DDA5; }
.muted { color: #A9B5C7; }
.status { color: #53D6A0; }
@media(max-width: 750px) {
    .table-wrap { overflow-x: auto; }
    table { min-width: 850px; }
}
</style>
</head>
<body>
<div class="container">

    <div class="top">
        <div>
            <h1>Customer Management</h1>
            <p class="muted">Manage your solar customers.</p>
        </div>
        <div class="actions">
            <a class="btn btn-secondary" href="../../index.php">Dashboard</a>
            <a class="btn" href="add_customer.php">+ Add Customer</a>
        </div>
    </div>

    <div class="panel">
        <h2>Customers (<?= count($customers) ?>)</h2>

        <form method="GET" class="actions">
            <input
                type="search"
                name="search"
                placeholder="Search name, code, phone or email..."
                value="<?= e($search) ?>"
                style="flex:1; min-width:220px;"
            >
            <button type="submit">Search</button>
            <a class="btn btn-secondary" href="index.php">Clear</a>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Code</th>
                    <th>Customer Name</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$customers): ?>
                    <tr>
                        <td colspan="7" class="muted">
                            No customers found. Add your first customer.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($customers as $customer): ?>
                    <tr>
                        <td><?= e($customer['customer_code']) ?></td>
                        <td><?= e($customer['full_name']) ?></td>
                        <td><?= e($customer['phone']) ?></td>
                        <td><?= e($customer['email'] ?? '') ?></td>
                        <td><?= e($customer['customer_type']) ?></td>
                        <td class="status"><?= e($customer['status']) ?></td>
                        <td>
                            <div class="actions">
                                <a class="btn btn-secondary"
                                   href="view_customer.php?id=<?= (int)$customer['id'] ?>">
                                    View
                                </a>
                                <a class="btn"
                                   href="edit_customer.php?id=<?= (int)$customer['id'] ?>">
                                    Edit
                                </a>
                                <form method="POST" action="delete_customer.php"
                                      onsubmit="return confirm('Delete this customer? This cannot be undone.');">
                                    <input type="hidden" name="id"
                                           value="<?= (int)$customer['id'] ?>">
                                    <input type="hidden" name="csrf_token"
                                           value="<?= e($_SESSION['csrf_token']) ?>">
                                    <button class="btn-danger" type="submit">
                                        Delete
                                    </button>
                                </form>
                            </div>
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
