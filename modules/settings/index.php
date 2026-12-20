
<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

if (empty($_SESSION['sola_settings_csrf'])) {
    $_SESSION['sola_settings_csrf'] = bin2hex(random_bytes(32));
}

$defaults = [
    'company_name' => 'Sola Solar Energy',
    'company_email' => '',
    'company_phone' => '',
    'company_address' => '',
    'company_website' => '',
    'currency' => 'LKR',
    'date_format' => 'Y-m-d',
    'timezone' => 'Asia/Colombo',
    'theme' => 'dark',
    'accent_color' => '#E6BE72',
    'low_stock_threshold' => '5',
    'notifications_enabled' => '1'
];

$settings = $defaults;

try {
    $stmt = $pdo->query(
        "SELECT setting_key, setting_value FROM system_settings"
    );

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (array_key_exists($row['setting_key'], $defaults)) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
} catch (PDOException $e) {
    error_log('Sola settings load error: ' . $e->getMessage());
    http_response_code(500);
    exit('Unable to load settings. Check that the system_settings table exists.');
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$message = $_GET['message'] ?? '';
$allowedMessages = [
    'saved' => 'Settings saved successfully.',
    'invalid' => 'Please check your inputs and try again.',
    'error' => 'Settings could not be saved. Please try again.'
];

$notice = $allowedMessages[$message] ?? '';
$noticeType = $message === 'saved' ? 'success' : 'error';

$timezones = [
    'Asia/Colombo' => 'Sri Lanka (Asia/Colombo)',
    'UTC' => 'UTC',
    'Asia/Kolkata' => 'India (Asia/Kolkata)',
    'Europe/London' => 'London (Europe/London)',
    'America/New_York' => 'New York (America/New_York)',
    'Australia/Sydney' => 'Sydney (Australia/Sydney)'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sola | Settings Management</title>
    <link rel="stylesheet" href="../../css/style.css">

    <style>
        body {
            margin: 0;
            padding: 28px;
            background:
                radial-gradient(circle at top right,
                    rgba(230,190,114,.13), transparent 35%),
                #08111F;
            color: #F5F7FA;
            font-family: Arial, sans-serif;
        }
        .container { max-width: 1100px; margin: auto; }
        .topbar {
            display: flex; justify-content: space-between;
            align-items: center; flex-wrap: wrap;
            gap: 16px; margin-bottom: 28px;
        }
        .gold { color: #E6BE72; }
        .muted { color: #A9B5C7; }
        .glass {
            background: rgba(255,255,255,.06);
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 18px;
            padding: 24px;
            backdrop-filter: blur(18px);
            box-shadow: 0 10px 35px rgba(0,0,0,.18);
            margin-bottom: 22px;
        }
        .section-title {
            display: flex; align-items: center; gap: 12px;
            margin-top: 0; margin-bottom: 8px;
        }
        .section-icon { font-size: 23px; }
        .grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }
        .field { min-width: 0; }
        .field.full { grid-column: 1 / -1; }
        label {
            display: block; margin-bottom: 8px;
            color: #A9B5C7; font-size: 14px;
        }
        input, select, textarea {
            box-sizing: border-box;
            width: 100%; padding: 12px 13px;
            color: #F5F7FA; background: #101D30;
            border: 1px solid rgba(255,255,255,.16);
            border-radius: 10px; font: inherit;
        }
        textarea { min-height: 90px; resize: vertical; }
        input:focus, select:focus, textarea:focus {
            outline: 2px solid rgba(230,190,114,.55);
            border-color: #E6BE72;
        }
        .help { font-size: 12px; color: #A9B5C7; margin-top: 6px; }
        .btn {
            display: inline-block; border: 1px solid rgba(230,190,114,.35);
            border-radius: 10px; padding: 12px 17px;
            cursor: pointer; text-decoration: none;
            background: rgba(230,190,114,.08);
            color: #F5DDA5; font-weight: 600; font-size: 14px;
        }
        .btn.primary { background: #E6BE72; color: #08111F; }
        .actions {
            display: flex; justify-content: flex-end;
            gap: 12px; flex-wrap: wrap;
        }
        .notice {
            padding: 14px 16px; border-radius: 10px;
            margin-bottom: 20px; border: 1px solid;
        }
        .notice.success {
            color: #53D6A0;
            border-color: rgba(83,214,160,.35);
            background: rgba(83,214,160,.08);
        }
        .notice.error {
            color: #FF9999;
            border-color: rgba(255,115,115,.35);
            background: rgba(255,115,115,.08);
        }
        .check-row {
            display: flex; align-items: center;
            gap: 10px; padding-top: 10px;
        }
        .check-row input { width: auto; accent-color: #E6BE72; }
        .check-row label { margin: 0; }
        .color-row {
            display: flex; gap: 12px; align-items: center;
        }
        .color-row input[type="color"] {
            width: 60px; height: 44px; padding: 4px;
        }
        @media (max-width: 700px) {
            body { padding: 14px; }
            .grid { grid-template-columns: 1fr; }
            .field.full { grid-column: auto; }
            .glass { padding: 17px; }
        }
        @media print {
            body { background: white; color: black; padding: 0; }
            .no-print, .actions { display: none !important; }
            .glass { background: white; color: black; box-shadow: none; }
            input, select, textarea { color: black; background: white; }
            .muted, label { color: #444; }
        }
    </style>
</head>
<body>
<div class="container">

    <header class="topbar">
        <div>
            <p class="gold">S O L A · MANAGEMENT SYSTEM</p>
            <h1>System <span class="gold">Settings</span></h1>
            <p class="muted">Manage your company profile and application preferences.</p>
        </div>
        <div class="no-print">
            <a class="btn" href="../../index.php">← Dashboard</a>
        </div>
    </header>

    <?php if ($notice !== ''): ?>
        <div class="notice <?= h($noticeType) ?>" role="status">
            <?= h($notice) ?>
        </div>
    <?php endif; ?>

    <form action="save_settings.php" method="POST">
        <input type="hidden" name="csrf_token"
               value="<?= h($_SESSION['sola_settings_csrf']) ?>">

        <section class="glass">
            <h2 class="section-title">
                <span class="section-icon">🏢</span> Company Profile
            </h2>
            <p class="muted">Your business contact and identity details.</p>

            <div class="grid">
                <div class="field">
                    <label for="company_name">Company name *</label>
                    <input id="company_name" name="company_name"
                           maxlength="150" required
                           value="<?= h($settings['company_name']) ?>">
                </div>

                <div class="field">
                    <label for="company_email">Company email</label>
                    <input id="company_email" name="company_email"
                           type="email" maxlength="150"
                           value="<?= h($settings['company_email']) ?>">
                </div>

                <div class="field">
                    <label for="company_phone">Phone number</label>
                    <input id="company_phone" name="company_phone"
                           maxlength="30"
                           value="<?= h($settings['company_phone']) ?>">
                </div>

                <div class="field">
                    <label for="company_website">Website</label>
                    <input id="company_website" name="company_website"
                           type="url" maxlength="200"
                           placeholder="https://example.com"
                           value="<?= h($settings['company_website']) ?>">
                </div>

                <div class="field full">
                    <label for="company_address">Business address</label>
                    <textarea id="company_address" name="company_address"
                              maxlength="1000"><?= h($settings['company_address']) ?></textarea>
                </div>
            </div>
        </section>

        <section class="glass">
            <h2 class="section-title">
                <span class="section-icon">⚙️</span> System Preferences
            </h2>
            <p class="muted">Set the way dates, currency, and stock alerts are displayed.</p>

            <div class="grid">
                <div class="field">
                    <label for="currency">Currency</label>
                    <select id="currency" name="currency">
                        <?php foreach (['LKR', 'USD', 'GBP', 'EUR', 'INR'] as $currency): ?>
                            <option value="<?= h($currency) ?>"
                                <?= $settings['currency'] === $currency ? 'selected' : '' ?>>
                                <?= h($currency) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="help">Changing this preference does not convert existing prices.</p>
                </div>

                <div class="field">
                    <label for="date_format">Date format</label>
                    <select id="date_format" name="date_format">
                        <option value="Y-m-d" <?= $settings['date_format'] === 'Y-m-d' ? 'selected' : '' ?>>2026-10-18</option>
                        <option value="d/m/Y" <?= $settings['date_format'] === 'd/m/Y' ? 'selected' : '' ?>>18/10/2026</option>
                        <option value="m/d/Y" <?= $settings['date_format'] === 'm/d/Y' ? 'selected' : '' ?>>10/18/2026</option>
                    </select>
                </div>

                <div class="field">
                    <label for="timezone">Timezone</label>
                    <select id="timezone" name="timezone">
                        <?php foreach ($timezones as $zone => $label): ?>
                            <option value="<?= h($zone) ?>"
                                <?= $settings['timezone'] === $zone ? 'selected' : '' ?>>
                                <?= h($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="low_stock_threshold">Default low-stock threshold</label>
                    <input id="low_stock_threshold" name="low_stock_threshold"
                           type="number" min="0" max="100000" required
                           value="<?= h($settings['low_stock_threshold']) ?>">
                    <p class="help">This saves a default preference; it does not overwrite individual product thresholds.</p>
                </div>

                <div class="field full">
                    <div class="check-row">
                        <input id="notifications_enabled" name="notifications_enabled"
                               type="checkbox" value="1"
                               <?= $settings['notifications_enabled'] === '1' ? 'checked' : '' ?>>
                        <label for="notifications_enabled">Enable system notification preference</label>
                    </div>
                    <p class="help">This stores your preference. Actual notification delivery must be implemented separately.</p>
                </div>
            </div>
        </section>

        <section class="glass">
            <h2 class="section-title">
                <span class="section-icon">🎨</span> Appearance
            </h2>
            <p class="muted">Choose the theme and accent colour for future theme integration.</p>

            <div class="grid">
                <div class="field">
                    <label for="theme">Theme</label>
                    <select id="theme" name="theme">
                        <option value="dark" <?= $settings['theme'] === 'dark' ? 'selected' : '' ?>>Luxury Dark</option>
                        <option value="light" <?= $settings['theme'] === 'light' ? 'selected' : '' ?>>Light</option>
                    </select>
                    <p class="help">The selected theme is saved; the entire website will need theme integration to change globally.</p>
                </div>

                <div class="field">
                    <label for="accent_color">Accent colour</label>
                    <div class="color-row">
                        <input id="accent_color" name="accent_color" type="color"
                               value="<?= h($settings['accent_color']) ?>">
                        <span id="color_value"><?= h($settings['accent_color']) ?></span>
                    </div>
                </div>
            </div>
        </section>

        <div class="actions no-print">
            <button class="btn" type="reset">Reset Form</button>
            <button class="btn primary" type="submit">Save Settings</button>
        </div>
    </form>

    <p class="muted" style="text-align:center; margin-top:30px">
        Sola Solar Energy Management System
    </p>
</div>

<script>
const accentInput = document.getElementById('accent_color');
const colorValue = document.getElementById('color_value');

accentInput.addEventListener('input', function () {
    colorValue.textContent = this.value.toUpperCase();
});
</script>
</body>
</html>
