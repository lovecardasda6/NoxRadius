<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/technician.php';

if (tech_check()) {
    header('Location: ' . BASE_URL . '/pages/technician/dashboard.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = trim_inputs($_POST);

    if (!csrf_validate()) {
        $error = 'Invalid session token. Please try again.';
    } else {
        $username = $input['username'] ?? '';
        $pin = (string) ($input['pin'] ?? '');

        $errors = validate_required($input, ['username', 'pin']);

        if (!empty($errors)) {
            $error = 'Username and PIN are required.';
        } else {
            $user = db_fetch_one(
                'SELECT id, username, password_hash, pin_hash, full_name, email, role, is_active
                 FROM users
                 WHERE (username = :username OR email = :username)
                   AND deleted_at IS NULL
                 LIMIT 1',
                ['username' => $username]
            );

            // The technician portal is dedicated to field leaders. Technicians
            // are not allowed through this door.
            $allowedRole = ($user['role'] ?? '') === 'field_leader';

            if (
                $user === null
                || !$allowedRole
                || !$user['is_active']
                || $user['pin_hash'] === null
                || !tech_pin_verify($pin, $user['pin_hash'])
            ) {
                $error = 'Invalid credentials, no PIN configured, or not a field leader account.';
            } else {
                db_update(
                    'users',
                    ['last_login_at' => date('Y-m-d H:i:s')],
                    'id = :id',
                    ['id' => $user['id']]
                );

                session_regenerate_id(true);
                tech_login([
                    'id' => (int) $user['id'],
                    'username' => $user['username'],
                    'full_name' => $user['full_name'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                ]);

                header('Location: ' . BASE_URL . '/pages/technician/dashboard.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Field Leader Sign In - NoxRadius</title>
    <meta name="theme-color" content="#0f172a">
    <link rel="manifest" href="../../assets/pwa/manifest.json">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../../assets/css/auth.css" rel="stylesheet">
    <link href="../../assets/css/technician.css" rel="stylesheet">
</head>
<body>

<div class="auth-wrap tech-auth-wrap">
    <div class="auth-card tech-auth-card">
        <div class="auth-brand">
            <span class="brand-icon tech-brand-icon">N</span>
            <span>NoxRadius Field</span>
        </div>
        <p class="auth-sub">Field Leader Portal &middot; Ticket Operations</p>

        <?php if ($error !== ''): ?>
            <div class="auth-alert" role="alert">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="login.php" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <input type="text" class="form-control" id="username" name="username"
                       value="<?= htmlspecialchars($username) ?>" autocomplete="username" autofocus required>
            </div>
            <div class="mb-3">
                <label for="pin" class="form-label">PIN</label>
                <input type="password" class="form-control" id="pin" name="pin" required
                       inputmode="numeric" pattern="[0-9]*" autocomplete="current-password"
                       maxlength="6" placeholder="• • • •">
            </div>
            <button type="submit" class="btn btn-primary w-100" id="loginBtn">
                <i class="bi bi-box-arrow-in-right"></i> Sign In
            </button>
        </form>

        <div class="auth-footer">
            <a href="<?= BASE_URL ?>/login.php"><i class="bi bi-arrow-left me-1"></i>Back to Admin Login</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../../assets/js/pwa-register.js"></script>
</body>
</html>
