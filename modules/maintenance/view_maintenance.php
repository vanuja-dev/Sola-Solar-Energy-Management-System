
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
    exit('Invalid maintenance job ID.');
}

$stmt = $pdo->prepare(
    "SELECT m.*, c.full_name, c.customer_code, c.phone, c.email
     FROM maintenance m
     INNER JOIN customers c ON m.customer_id = c.id
     WHERE m.id = ?"
);
$stmt->execute([$id]);
$job = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$job) {
    http_response_code(404);
    exit('Maintenance job not found. <a href="index.php">Return to jobs</a>');
}

$statuses = ['Pending', 'Scheduled', 'In Progress', 'Completed', 'Cancelled'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Maintenance Details | Sola</title>
<link rel="stylesheet" href="../../css/style.css">
<style>
body{background:#08111F;color:#F5F7FA;font-family:Arial,sans-serif;padding:25px}
.container{max-width:850px;margin:auto}
.panel{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:18px;padding:25px;margin-bottom:20px;backdrop-filter:blur(16px)}
h1,h2{color:#F5DDA5}
table{width:100%;border-collapse:collapse;margin-top:15px}
td{padding:13px 10px;border-bottom:1px solid rgba(255,255,255,.1);overflow-wrap:anywhere}
td:first-child{width:35%;color:#A9B5C7}
label{display:block;margin:12px 0 7px;color:#A9B5C7}
select{width:100%;box-sizing:border-box;padding:12px;background:#101D30;color:white;border:1px solid rgba(255,255,255,.18);border-radius:8px}
.btn,button{display:inline-block;margin-top:15px;padding:11px 16px;border:0;border-radius:8px;background:#E6BE72;color:#08111F;font-weight:bold;text-decoration:none;cursor:pointer}
.secondary{background:#26364D;color:white}
.notice{color:#53D6A0}
</style>
</head>
<body>
<div class="container">

    <div class="panel">
        <h1>Maintenance Job Details</h1>

        <?php if (isset($_GET['created'])): ?>
            <p class="notice">Maintenance job created successfully.</p>
        <?php endif; ?>

        <?php if (isset($_GET['updated'])): ?>
            <p class="notice">Maintenance status updated successfully.</p>
        <?php endif; ?>

        <table>
            <tr><td>Job Code</td><td><?= e($job['job_code']) ?></td></tr>
            <tr><td>Customer Code</td><td><?= e($job['customer_code']) ?></td></tr>
            <tr><td>Customer Name</td><td><?= e($job['full_name']) ?></td></tr>
            <tr><td>Phone</td><td><?= e($job['phone']) ?></td></tr>
            <tr><td>Email</td><td><?= e($job['email'] ?? '') ?: 'Not provided' ?></td></tr>
            <tr><td>Solar System</td><td><?= e($job['system_name']) ?></td></tr>
            <tr><td>Issue / Service Required</td><td><?= nl2br(e($job['issue_description'])) ?></td></tr>
            <tr><td>Technician</td><td><?= e($job['technician_name'] ?: 'Not assigned') ?></td></tr>
            <tr><td>Service Date</td><td><?= e($job['service_date'] ?: 'Not scheduled') ?></td></tr>
            <tr><td>Maintenance Cost</td><td>LKR <?= number_format((float)$job['maintenance_cost'], 2) ?></td></tr>
            <tr><td>Status</td><td><?= e($job['status']) ?></td></tr>
            <tr><td>Notes</td><td><?= nl2br(e($job['notes'] ?? '')) ?: 'No notes' ?></td></tr>
            <tr><td>Created At</td><td><?= e($job['created_at']) ?></td></tr>
        </table>

        <a class="btn secondary" href="index.php">Back to Maintenance</a>
    </div>

    <div class="panel">
        <h2>Update Job Status</h2>
        <form method="POST" action="update_status.php">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="id" value="<?= (int)$job['id'] ?>">

            <label for="status">Status</label>
            <select name="status" id="status" required>
                <?php foreach ($statuses as $status): ?>
                <option value="<?= e($status) ?>"
                    <?= $job['status'] === $status ? 'selected' : '' ?>>
                    <?= e($status) ?>
                </option>
                <?php endforeach; ?>
            </select>

            <button type="submit">Update Status</button>
        </form>
    </div>

</div>
</body>
</html>
