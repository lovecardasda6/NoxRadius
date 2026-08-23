<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/subscriber_portal.php';
require_once __DIR__ . '/../../helpers/company.php';

if (sub_portal_check()) {
    header('Location: ' . BASE_URL . '/pages/subscriber-portal/index.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = trim_inputs($_POST);

    if (!csrf_validate()) {
        $error = 'Invalid session token. Please try again.';
    } else {
        $email = (string) ($input['email'] ?? '');
        $password = (string) ($input['password'] ?? '');

        $errors = validate_required($input, ['email', 'password']);

        if (!empty($errors)) {
            $error = 'Email and password are required.';
        } elseif (!validate_email($email)) {
            $error = 'Please enter a valid email address.';
        } else {
            $user = db_fetch_one(
                'SELECT id, email, password_hash, full_name, is_active
                 FROM subscriber_portal_users
                 WHERE email = :email
                   AND deleted_at IS NULL
                 LIMIT 1',
                ['email' => $email]
            );

            if ($user === null || !$user['is_active'] || !password_verify($password, $user['password_hash'])) {
                $error = 'Invalid email or password, or account disabled.';
            } else {
                db_update(
                    'subscriber_portal_users',
                    ['last_login_at' => date('Y-m-d H:i:s')],
                    'id = :id',
                    ['id' => $user['id']]
                );

                session_regenerate_id(true);
                sub_portal_login([
                    'id' => (int) $user['id'],
                    'email' => $user['email'],
                    'full_name' => $user['full_name'],
                ]);

                header('Location: ' . BASE_URL . '/pages/subscriber-portal/index.php');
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#2563eb">
    <link rel="manifest" href="../../assets/pwa/subscriber-manifest.json">
    <title>Subscriber Portal Sign In - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../../assets/css/auth.css" rel="stylesheet">
</head>
<body>

<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-brand">
            <span class="brand-icon"><?= htmlspecialchars(mb_substr(company_name(), 0, 1)) ?></span>
            <span><?= htmlspecialchars(company_name()) ?></span>
        </div>
        <p class="auth-sub">Subscriber Portal &middot; Billing &amp; Account Self-Service</p>

        <?php if ($error !== ''): ?>
            <div class="auth-alert" role="alert">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="login.php" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label for="email" class="form-label">Email Address</label>
                <input type="email" class="form-control" id="email" name="email"
                       value="<?= htmlspecialchars($email) ?>" autocomplete="username" autofocus required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control" id="password" name="password" required
                       autocomplete="current-password" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;">
            </div>
            <button type="submit" class="btn btn-primary w-100" id="loginBtn">
                <i class="bi bi-box-arrow-in-right"></i> Sign In
            </button>
        </form>

        <div class="auth-footer">
            <a href="<?= BASE_URL ?>/pages/subscriber-portal/register.php">Create an Account</a>
            <span class="auth-sep">&middot;</span>
            <a href="<?= BASE_URL ?>">Home</a>
        </div>
    </div>

    <button class="icon-btn theme-btn" data-theme-toggle type="button" aria-label="Toggle theme">
        <i class="bi bi-moon-stars-fill" data-theme-icon></i>
    </button>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../../assets/js/main.js"></script>
<script src="../../assets/js/subscriber-pwa.js"></script>
</body>
</html>
