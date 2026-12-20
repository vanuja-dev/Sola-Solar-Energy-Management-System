
<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

function redirectWithMessage($message) {
    header('Location: index.php?message=' . urlencode($message));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Validate the form token.
$submittedToken = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['sola_settings_csrf'] ?? '';

if (
    !is_string($submittedToken) ||
    !is_string($sessionToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $submittedToken)
) {
    http_response_code(403);
    exit('Invalid form token. Please return to Settings and try again.');
}

$companyName = trim($_POST['company_name'] ?? '');
$email = trim($_POST['company_email'] ?? '');
$phone = trim($_POST['company_phone'] ?? '');
$address = trim($_POST['company_address'] ?? '');
$website = trim($_POST['company_website'] ?? '');
$currency = $_POST['currency'] ?? 'LKR';
$dateFormat = $_POST['date_format'] ?? 'Y-m-d';
$timezone = $_POST['timezone'] ?? 'Asia/Colombo';
$theme = $_POST['theme'] ?? 'dark';
$accentColor = $_POST['accent_color'] ?? '#E6BE72';
$lowStock = $_POST['low_stock_threshold'] ?? '5';
$notifications = isset($_POST['notifications_enabled']) ? '1' : '0';

// Validate user input.
if (
    $companyName === '' ||
    mb_strlen($companyName) > 150 ||
    mb_strlen($email) > 150 ||
    ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) ||
    mb_strlen($phone) > 30 ||
    mb_strlen($address) > 1000 ||
    mb_strlen($website) > 200 ||
    ($website !== '' && (
        !filter_var($website, FILTER_VALIDATE_URL) ||
        !in_array(strtolower((string)parse_url($website, PHP_URL_SCHEME)), ['http', 'https'], true)
    )) ||
    !in_array($currency, ['LKR', 'USD', 'GBP', 'EUR', 'INR'], true) ||
    !in_array($dateFormat, ['Y-m-d', 'd/m/Y', 'm/d/Y'], true) ||
    !in_array($timezone, [
        'Asia/Colombo', 'UTC', 'Asia/Kolkata',
        'Europe/London', 'America/New_York', 'Australia/Sydney'
    ], true) ||
    !in_array($theme, ['dark', 'light'], true) ||
    !preg_match('/^#[0-9a-fA-F]{6}$/', $accentColor) ||
    !is_string($lowStock) ||
    !ctype_digit($lowStock) ||
    (int)$lowStock > 100000
) {
    redirectWithMessage('invalid');
}

$values = [
    'company_name' => $companyName,
    'company_email' => $email,
    'company_phone' => $phone,
    'company_address' => $address,
    'company_website' => $website,
    'currency' => $currency,
    'date_format' => $dateFormat,
    'timezone' => $timezone,
    'theme' => $theme,
    'accent_color' => strtoupper($accentColor),
    'low_stock_threshold' => (string)(int)$lowStock,
    'notifications_enabled' => $notifications
];

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        INSERT INTO system_settings (setting_key, setting_value)
        VALUES (:setting_key, :setting_value)
        ON DUPLICATE KEY UPDATE
            setting_value = VALUES(setting_value)
    ");

    foreach ($values as $key => $value) {
        $stmt->execute([
            ':setting_key' => $key,
            ':setting_value' => $value
        ]);
    }

    $pdo->commit();

    redirectWithMessage('saved');

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Sola settings save error: ' . $e->getMessage());
    redirectWithMessage('error');
}
