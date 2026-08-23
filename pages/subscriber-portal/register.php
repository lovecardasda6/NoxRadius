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
$fullName = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = trim_inputs($_POST);

    if (!csrf_validate()) {
        $error = 'Invalid session token. Please try again.';
    } else {
        $fullName = (string) ($input['full_name'] ?? '');
        $email = (string) ($input['email'] ?? '');
        $password = (string) ($input['password'] ?? '');
        $confirmPassword = (string) ($input['confirm_password'] ?? '');

        $errors = validate_required($input, ['full_name', 'email', 'password', 'confirm_password']);

        if (!empty($errors)) {
            $error = 'All fields are required.';
        } elseif (!validate_email($email)) {
            $error = 'Please enter a valid email address.';
        } elseif (!validate_length($fullName, 2, 150)) {
            $error = 'Full name must be between 2 and 150 characters.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Password confirmation does not match.';
        } else {
            $existing = db_fetch_one(
                'SELECT id FROM subscriber_portal_users
                 WHERE email = :email AND deleted_at IS NULL
                 LIMIT 1',
                ['email' => $email]
            );

            if ($existing !== null) {
                $error = 'An account with that email already exists. Try signing in instead.';
            } else {
                try {
                    $userId = db_insert('subscriber_portal_users', [
                        'email' => $email,
                        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                        'full_name' => mb_substr($fullName, 0, 150),
                    ]);

                    session_regenerate_id(true);
                    sub_portal_login([
                        'id' => $userId,
                        'email' => $email,
                        'full_name' => mb_substr($fullName, 0, 150),
                    ]);

                    header('Location: ' . BASE_URL . '/pages/subscriber-portal/index.php');
                    exit;
                } catch (Throwable $e) {
                    error_log('subscriber portal register failed: ' . $e->getMessage());
                    $error = 'Unable to create the account right now. Please try again.';
                }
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
    <title>Create Subscriber Account - <?= htmlspecialchars(company_name()) ?></title>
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
        <p class="auth-sub">Subscriber Portal &middot; Create your login to manage your accounts online</p>

        <?php if ($error !== ''): ?>
            <div class="auth-alert" role="alert">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="register.php" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="full_name" name="full_name"
                       value="<?= htmlspecialchars($fullName) ?>" maxlength="150" autofocus required>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                <input type="email" class="form-control" id="email" name="email"
                       value="<?= htmlspecialchars($email) ?>" autocomplete="username" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                <input type="password" class="form-control" id="password" name="password" minlength="8"
                       autocomplete="new-password" required placeholder="At least 8 characters">
            </div>
            <div class="mb-3">
                <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                       minlength="8" autocomplete="new-password" required>
            </div>
            <button type="submit" class="btn btn-primary w-100" id="registerBtn">
                <i class="bi bi-person-plus-fill"></i> Create Account
            </button>
        </form>

        <div class="auth-footer">
            <a href="<?= BASE_URL ?>/pages/subscriber-portal/login.php"><i class="bi bi-arrow-left me-1"></i>Back to Sign In</a>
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
