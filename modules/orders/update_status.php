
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
    exit('Invalid request token. Return to the order and try again.');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$newStatus = $_POST['status'] ?? '';

$allowedStatuses = ['Pending', 'Processing', 'Completed', 'Cancelled'];

if (!$id || $id < 1 || !in_array($newStatus, $allowedStatuses, true)) {
    http_response_code(400);
    exit('Invalid order ID or status.');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "SELECT id, product_id, quantity, status
         FROM orders WHERE id = ? FOR UPDATE"
    );
    $stmt->execute([$id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        throw new RuntimeException('Order not found.');
    }

    $oldStatus = $order['status'];

    if ($oldStatus === 'Cancelled' && $newStatus !== 'Cancelled') {
        throw new RuntimeException('A cancelled order cannot be reopened here.');
    }

    if ($oldStatus !== 'Cancelled' && $newStatus === 'Cancelled') {
        $stmt = $pdo->prepare(
            "UPDATE products SET quantity = quantity + ? WHERE id = ?"
        );
        $stmt->execute([(int)$order['quantity'], (int)$order['product_id']]);

        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('Could not return stock to inventory.');
        }
    }

    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$newStatus, $id]);

    $pdo->commit();

    header('Location: view_order.php?id=' . $id . '&updated=1');
    exit;

} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($ex instanceof RuntimeException) {
        http_response_code(400);
        exit(htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8'));
    }

    error_log($ex->getMessage());
    http_response_code(500);
    exit('Could not update the order status. Please check the database.');
}
