<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/technician.php';
require_once __DIR__ . '/../../helpers/company.php';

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
        $password = (string) ($input['password'] ?? '');

        $errors = validate_required($input, ['username', 'password']);

        if (!empty($errors)) {
            $error = 'Username and password are required.';
        } else {
            // The Team Portal is signed into with a team account (teams table),
            // not a user/PIN account. Each team has its own username + password.
            $team = db_fetch_one(
                'SELECT id, branch_id, name, username, password_hash, is_active
                 FROM teams
                 WHERE username = :username
                   AND deleted_at IS NULL
                 LIMIT 1',
                ['username' => $username]
            );

            if (
                $team === null
                || !$team['is_active']
                || $team['password_hash'] === null
                || !password_verify($password, $team['password_hash'])
            ) {
                $error = 'Invalid team credentials, no password set, or inactive team account.';
            } else {
                session_regenerate_id(true);
                tech_login([
                    'id' => (int) $team['id'],
                    'username' => $team['username'],
                    'full_name' => $team['name'],
                    'email' => '',
                    'role' => 'field_leader',
                    'team_id' => (int) $team['id'],
                    'branch_id' => $team['branch_id'] !== null ? (int) $team['branch_id'] : null,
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
    <title>Team Portal Sign In - <?= htmlspecialchars(company_name()) ?></title>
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
            <span>NoxRadius Team</span>
        </div>
        <p class="auth-sub">Team Portal &middot; Ticket Operations</p>

        <?php if ($error !== ''): ?>
            <div class="auth-alert" role="alert">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="login.php" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label for="username" class="form-label">Team Username</label>
                <input type="text" class="form-control" id="username" name="username"
                       value="<?= htmlspecialchars($username) ?>" autocomplete="username" autofocus required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control" id="password" name="password" required
                       autocomplete="current-password" placeholder="••••••••">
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
