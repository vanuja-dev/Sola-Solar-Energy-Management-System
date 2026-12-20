
<?php
require_once __DIR__ . '/../../config/database.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$search = trim($_GET['search'] ?? '');

$sql = "SELECT m.*, c.full_name, c.customer_code
        FROM maintenance m
        INNER JOIN customers c ON m.customer_id = c.id";

if ($search !== '') {
    $sql .= " WHERE m.job_code LIKE ?
              OR c.full_name LIKE ?
              OR m.system_name LIKE ?
              OR m.technician_name LIKE ?
              OR m.status LIKE ?";
    $stmt = $pdo->prepare($sql . " ORDER BY m.id DESC");
    $term = "%$search%";
    $stmt->execute([$term, $term, $term, $term, $term]);
    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $pdo->query($sql . " ORDER BY m.id DESC");
    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$totalJobs = count($jobs);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Maintenance | Sola</title>
<link rel="stylesheet" href="../../css/style.css">
<style>
body{background:#08111F;color:#F5F7FA;font-family:Arial,sans-serif;padding:25px}
.container{max-width:1250px;margin:auto}
.panel{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:18px;padding:24px;margin-bottom:20px;backdrop-filter:blur(16px)}
.top,.actions{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
h1{color:#F5DDA5}
.muted{color:#A9B5C7}
input{background:#101D30;color:white;border:1px solid rgba(255,255,255,.18);padding:11px;border-radius:8px}
.btn,button{display:inline-block;padding:10px 14px;border:0;border-radius:8px;background:#E6BE72;color:#08111F;text-decoration:none;font-weight:bold;cursor:pointer}
.secondary{background:#26364D;color:white}
table{width:100%;border-collapse:collapse;margin-top:18px}
th,td{text-align:left;padding:13px 10px;border-bottom:1px solid rgba(255,255,255,.1)}
th{color:#F5DDA5}
.Pending{color:#E6BE72}.Scheduled{color:#75BFFF}.InProgress{color:#B6A0FF}.Completed{color:#53D6A0}.Cancelled{color:#FF7373}
@media(max-width:800px){.table-wrap{overflow-x:auto}table{min-width:900px}}
</style>
</head>
<body>
<div class="container">
    <div class="top">
        <div>
            <h1>Maintenance Management</h1>
            <p class="muted">Track solar service jobs and repairs.</p>
        </div>
        <div class="actions">
            <a class="btn secondary" href="../../index.php">Dashboard</a>
            <a class="btn" href="add_maintenance.php">+ New Job</a>
        </div>
    </div>

    <div class="panel">
        <div class="actions">
            <h2><?= $totalJobs ?> Maintenance Jobs</h2>
            <form method="GET" class="actions">
                <input type="search" name="search"
                       placeholder="Search jobs..."
                       value="<?= e($search) ?>">
                <button type="submit">Search</button>
                <a class="btn secondary" href="index.php">Clear</a>
            </form>
        </div>

        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Job Code</th>
                    <th>Customer</th>
                    <th>Solar System</th>
                    <th>Technician</th>
                    <th>Service Date</th>
                    <th>Cost (LKR)</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$jobs): ?>
                <tr><td colspan="8" class="muted">No maintenance jobs found.</td></tr>
            <?php else: ?>
                <?php foreach ($jobs as $job): ?>
                <?php $statusClass = str_replace(' ', '', $job['status']); ?>
                <tr>
                    <td><?= e($job['job_code']) ?></td>
                    <td><?= e($job['full_name']) ?></td>
                    <td><?= e($job['system_name']) ?></td>
                    <td><?= e($job['technician_name'] ?: 'Not assigned') ?></td>
                    <td><?= e($job['service_date'] ?: 'Not scheduled') ?></td>
                    <td><?= number_format((float)$job['maintenance_cost'], 2) ?></td>
                    <td class="<?= e($statusClass) ?>"><?= e($job['status']) ?></td>
                    <td>
                        <a class="btn secondary"
                           href="view_maintenance.php?id=<?= (int)$job['id'] ?>">
                           View
                        </a>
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
