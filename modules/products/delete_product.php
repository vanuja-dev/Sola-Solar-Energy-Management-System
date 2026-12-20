
<?php
session_start();

require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: index.php');
    exit;
}

try {
    $stmt = $pdo->prepare(
        'DELETE FROM products WHERE id = ?'
    );

    $stmt->execute([$id]);

    header('Location: index.php?deleted=1');
    exit;
} catch (PDOException $e) {
    error_log('Sola product deletion failed: ' . $e->getMessage());

    header('Location: index.php?delete_error=1');
    exit;
}
