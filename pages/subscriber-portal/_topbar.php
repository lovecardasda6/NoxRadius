<?php

$pageTitle = $pageTitle ?? 'My Accounts';
$user = sub_portal_user();
$userName = ($user['full_name'] ?? '') !== '' ? $user['full_name'] : ($user['email'] ?? '');
?>
<header class="topbar">
    <button class="icon-btn d-lg-none" id="sidebarToggle" type="button" aria-label="Toggle sidebar">
        <i class="bi bi-list"></i>
    </button>
    <h1 class="page-title"><?= htmlspecialchars($pageTitle) ?></h1>
    <div class="ms-auto d-flex align-items-center gap-2">
        <span class="text-muted-c small d-none d-md-inline" id="topbarClock"></span>
        <button class="btn btn-sm btn-outline-primary d-none" id="installAppBtn" type="button">
            <i class="bi bi-download me-1"></i>Install App
        </button>
        <button class="btn btn-sm btn-primary" id="btnAddAccount" type="button" data-bs-toggle="modal" data-bs-target="#addAccountModal">
            <i class="bi bi-plus-lg me-1"></i> Account
        </button>
        <span class="user-chip"><i class="bi bi-person-circle"></i> <?= htmlspecialchars($userName) ?></span>
        <button class="icon-btn" id="themeToggle" type="button" aria-label="Toggle theme">
            <i class="bi bi-moon-stars-fill"></i>
        </button>
        <a href="<?= BASE_URL ?>/pages/subscriber-portal/logout.php" class="icon-btn" title="Sign Out" aria-label="Sign Out">
            <i class="bi bi-box-arrow-right"></i>
        </a>
    </div>
</header>

<div class="modal fade" id="addAccountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="addAccountForm">
                <div class="modal-header">
                    <span class="modal-title"><i class="bi bi-plus-square me-1"></i> Add an Internet Account</span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted-c mb-3">
                        Enter the Account ID number printed on your billing statement
                        (e.g. <code>ACCT-100001</code>) to link it to your portal.
                    </p>
                    <div class="mb-1">
                        <label for="account_id_input" class="form-label">Account ID Number <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="account_id_input" name="account_id"
                               placeholder="ACCT-100001" autocomplete="off" maxlength="20" required>
                        <div class="form-text mt-2" id="addAccountFeedback"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="addAccountSubmitBtn">
                        <i class="bi bi-link-45deg"></i> Add Account
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
