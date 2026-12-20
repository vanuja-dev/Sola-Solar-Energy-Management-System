
<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$submittedToken = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['csrf_token'] ?? '';

if (
    !is_string($submittedToken) ||
    !is_string($sessionToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $submittedToken)
) {
    http_response_code(403);
    exit('Invalid request token. Return to the maintenance page and try again.');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$status = $_POST['status'] ?? '';

$allowedStatuses = [
    'Pending',
    'Scheduled',
    'In Progress',
    'Completed',
    'Cancelled'
];

if (!$id || $id < 1 || !in_array($status, $allowedStatuses, true)) {
    http_response_code(400);
    exit('Invalid maintenance job ID or status.');
}

try {
    $stmt = $pdo->prepare(
        "UPDATE maintenance SET status = ? WHERE id = ?"
    );
    $stmt->execute([$status, $id]);

    if ($stmt->rowCount() === 0) {
        $check = $pdo->prepare("SELECT id FROM maintenance WHERE id = ?");
        $check->execute([$id]);

        if (!$check->fetch()) {
            http_response_code(404);
            exit('Maintenance job not found.');
        }
    }

    header('Location: view_maintenance.php?id=' . $id . '&updated=1');
    exit;

} catch (PDOException $ex) {
    error_log($ex->getMessage());
    http_response_code(500);
    exit('Unable to update the maintenance status. Please try again.');
}
