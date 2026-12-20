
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
     FROM customers ORDER BY full_name"
)->fetchAll(PDO::FETCH_ASSOC);

$errors = [];
$customerId = '';
$systemName = '';
$issue = '';
$technician = '';
$serviceDate = '';
$cost = '0.00';
$status = 'Pending';
$notes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = 'Invalid form token. Refresh the page and try again.';
    }

    $customerId = filter_var(
        $_POST['customer_id'] ?? '',
        FILTER_VALIDATE_INT
    );
    $systemName = trim($_POST['system_name'] ?? '');
    $issue = trim($_POST['issue_description'] ?? '');
    $technician = trim($_POST['technician_name'] ?? '');
    $serviceDate = trim($_POST['service_date'] ?? '');
    $cost = trim($_POST['maintenance_cost'] ?? '0');
    $status = $_POST['status'] ?? 'Pending';
    $notes = trim($_POST['notes'] ?? '');

    if (!$customerId) $errors[] = 'Select a customer.';
    if ($systemName === '') $errors[] = 'Enter the solar system name.';
    if ($issue === '') $errors[] = 'Describe the maintenance issue.';

    if (!in_array($status, [
        'Pending', 'Scheduled', 'In Progress', 'Completed', 'Cancelled'
    ], true)) {
        $errors[] = 'Select a valid status.';
    }

    if (!is_numeric($cost) || (float)$cost < 0 ||
        (float)$cost > 9999999999.99) {
        $errors[] = 'Enter a valid non-negative maintenance cost.';
    }

    if ($serviceDate !== '') {
        $date = DateTime::createFromFormat('!Y-m-d', $serviceDate);
        if (!$date || $date->format('Y-m-d') !== $serviceDate) {
            $errors[] = 'Enter a valid service date.';
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM customers WHERE id = ?");
            $stmt->execute([$customerId]);

            if (!$stmt->fetch()) {
                $errors[] = 'The selected customer does not exist.';
            } else {
                $pdo->beginTransaction();

                $jobCode = 'MNT-' . date('Ymd') . '-' .
                           strtoupper(bin2hex(random_bytes(3)));

                $stmt = $pdo->prepare(
                    "INSERT INTO maintenance
                    (job_code, customer_id, system_name, issue_description,
                     technician_name, service_date, maintenance_cost,
                     status, notes)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $jobCode,
                    $customerId,
                    $systemName,
                    $issue,
                    $technician !== '' ? $technician : null,
                    $serviceDate !== '' ? $serviceDate : null,
                    $cost,
                    $status,
                    $notes !== '' ? $notes : null
                ]);

                $jobId = (int)$pdo->lastInsertId();
                $pdo->commit();

                header('Location: view_maintenance.php?id=' . $jobId . '&created=1');
                exit;
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($ex->getMessage());
            $errors[] = 'Unable to save the maintenance job. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>New Maintenance Job | Sola</title>
<link rel="stylesheet" href="../../css/style.css">
<style>
body{background:#08111F;color:#F5F7FA;font-family:Arial,sans-serif;padding:25px}
.container{max-width:850px;margin:auto}
.panel{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:18px;padding:25px;backdrop-filter:blur(16px)}
h1{color:#F5DDA5}
label{display:block;margin:15px 0 7px;color:#A9B5C7}
input,select,textarea{width:100%;box-sizing:border-box;padding:12px;background:#101D30;color:white;border:1px solid rgba(255,255,255,.18);border-radius:8px}
textarea{min-height:95px}
.btn,button{display:inline-block;margin-top:18px;padding:11px 16px;border:0;border-radius:8px;background:#E6BE72;color:#08111F;font-weight:bold;text-decoration:none;cursor:pointer}
.secondary{background:#26364D;color:white}
.error{background:rgba(255,115,115,.12);border:1px solid #FF7373;border-radius:8px;padding:12px}
.muted{color:#A9B5C7}
</style>
</head>
<body>
<div class="container">
<div class="panel">
    <h1>Register Maintenance Job</h1>
    <p class="muted">Enter the customer and service details.</p>

    <?php if ($errors): ?>
    <div class="error">
        <?php foreach ($errors as $error): ?>
            <p><?= e($error) ?></p>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!$customers): ?>
        <p class="error">No customers exist yet. Add a customer first.</p>
    <?php else: ?>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

        <label for="customer_id">Customer *</label>
        <select id="customer_id" name="customer_id" required>
            <option value="">Select customer</option>
            <?php foreach ($customers as $customer): ?>
            <option value="<?= (int)$customer['id'] ?>"
                <?= (string)$customerId === (string)$customer['id'] ? 'selected' : '' ?>>
                <?= e($customer['customer_code'] . ' - ' . $customer['full_name']) ?>
            </option>
            <?php endforeach; ?>
        </select>

        <label for="system_name">Solar System Name *</label>
        <input id="system_name" name="system_name" maxlength="150" required
               placeholder="e.g. Home Solar System - 5 kW"
               value="<?= e($systemName) ?>">

        <label for="issue_description">Issue / Service Required *</label>
        <textarea id="issue_description" name="issue_description" required
                  placeholder="Describe the repair or maintenance required"><?= e($issue) ?></textarea>

        <label for="technician_name">Technician Name</label>
        <input id="technician_name" name="technician_name" maxlength="150"
               value="<?= e($technician) ?>"
               placeholder="Enter technician name if assigned">

        <label for="service_date">Service Date</label>
        <input id="service_date" type="date" name="service_date"
               value="<?= e($serviceDate) ?>">

        <label for="maintenance_cost">Estimated / Actual Cost (LKR)</label>
        <input id="maintenance_cost" type="number" name="maintenance_cost"
               min="0" max="9999999999.99" step="0.01"
               value="<?= e($cost) ?>" required>

        <label for="status">Job Status</label>
        <select id="status" name="status">
            <?php foreach (['Pending','Scheduled','In Progress','Completed','Cancelled'] as $option): ?>
            <option value="<?= e($option) ?>"
                <?= $status === $option ? 'selected' : '' ?>>
                <?= e($option) ?>
            </option>
            <?php endforeach; ?>
        </select>

        <label for="notes">Additional Notes</label>
        <textarea id="notes" name="notes" maxlength="5000"
                  placeholder="Optional notes"><?= e($notes) ?></textarea>

        <button type="submit">Save Maintenance Job</button>
        <a class="btn secondary" href="index.php">Cancel</a>
    </form>
    <?php endif; ?>
</div>
</div>
</body>
</html>
