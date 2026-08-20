<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/subscribers.php';
require_once __DIR__ . '/../../helpers/olt.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('subscribers.view');

$canManage = auth_can('subscribers.manage');

$subscribers = db_fetch_all(
    'SELECT s.id, s.first_name, s.middle_name, s.last_name, s.suffix, s.client_type, s.phone, s.status, s.pppoe_username,
            b.name AS branch_name, p.name AS plan_name,
            so.ont_serial,
            ol.state AS link_state, ol.raw_state AS link_raw, ol.last_seen AS link_last_seen
     FROM subscribers s
     LEFT JOIN branches b ON b.id = s.branch_id AND b.deleted_at IS NULL
     LEFT JOIN internet_plans p ON p.id = s.plan_id
     LEFT JOIN subscriber_onu so ON so.subscriber_id = s.id
     LEFT JOIN (
         SELECT ls.ont_serial, ls.state, ls.raw_state, ls.last_seen
         FROM onu_link_status ls
         INNER JOIN (
             SELECT ont_serial, MAX(last_seen) AS max_seen
             FROM onu_link_status
             WHERE ont_serial IS NOT NULL AND ont_serial <> \'\'
             GROUP BY ont_serial
         ) lm ON lm.ont_serial = ls.ont_serial AND lm.max_seen = ls.last_seen
         INNER JOIN (
             SELECT ont_serial, last_seen, MAX(id) AS max_id
             FROM onu_link_status
             WHERE ont_serial IS NOT NULL AND ont_serial <> \'\'
             GROUP BY ont_serial, last_seen
         ) lt ON lt.ont_serial = ls.ont_serial AND lt.last_seen = ls.last_seen AND lt.max_id = ls.id
     ) ol ON ol.ont_serial = so.ont_serial
     WHERE s.deleted_at IS NULL
     ORDER BY s.last_name, s.first_name'
);

$pageTitle = 'Subscribers';
$activePage = 'subscribers';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscribers - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
</head>
<body>

<?php include __DIR__ . '/../../templates/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/../../templates/partials/topbar.php'; ?>

    <div class="page-content">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="text-muted-c small">Manage subscriber accounts</span>
            <?php if ($canManage): ?>
                <a class="btn btn-primary" href="add.php">
                    <i class="bi bi-plus-lg"></i> Add New Subscriber
                </a>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span>Subscribers</span>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="subscribersTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Account ID</th>
                                <th>Name</th>
                                <th>Client Type</th>
                                <th>Branch</th>
                                <th>Internet Plan</th>
                                <th>Phone</th>
                                <th>Status</th>
                                <th>Link Status</th>
                                <th style="width: 120px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subscribers as $s): ?>
                                <?php $fullName = subscriber_full_name($s); ?>
                                <tr>
                                    <td></td>
                                    <td class="text-muted-c">ACCT-<?= 100000 + (int) $s['id'] ?></td>
                                    <td class="fw-semibold">
                                        <?= htmlspecialchars($fullName) ?>
                                        <div class="text-muted-c small"><?= htmlspecialchars($s['pppoe_username']) ?></div>
                                    </td>
                                    <td><?= htmlspecialchars($s['client_type']) ?></td>
                                    <td><?= $s['branch_name'] !== null ? htmlspecialchars($s['branch_name']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td><?= $s['plan_name'] !== null ? htmlspecialchars($s['plan_name']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td><?= $s['phone'] !== '' ? htmlspecialchars($s['phone']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td>
                                        <?php
                                        $badge = match ($s['status']) {
                                            'active' => 'success',
                                            'suspended' => 'warning',
                                            'disconnected' => 'danger',
                                            default => 'secondary',
                                        };
                                        ?>
                                        <span class="badge bg-<?= $badge ?>"><?= htmlspecialchars(ucfirst($s['status'])) ?></span>
                                    </td>
                                    <td>
                                        <?php
                                        $ontSerial = trim((string) ($s['ont_serial'] ?? ''));
                                        $linkState = $s['link_state'] ?? null;
                                        $linkRaw = trim((string) ($s['link_raw'] ?? ''));

                                        $linkTitle = 'ONT Serial: ' . ($ontSerial !== '' ? $ontSerial : 'not mapped');

                                        if ($linkState !== null) {
                                            $linkTitle .= ' · ' . olt_state_label((string) $linkState);
                                            if ($linkRaw !== '') {
                                                $linkTitle .= ' · raw: ' . $linkRaw;
                                            }
                                            if ($s['link_last_seen'] !== null) {
                                                $linkTitle .= ' · last seen: ' . date('Y-m-d H:i:s', strtotime((string) $s['link_last_seen']));
                                            }
                                        }
                                        ?>

                                        <?php if ($ontSerial === ''): ?>
                                            <span class="badge bg-secondary-subtle text-secondary border" title="<?= htmlspecialchars($linkTitle) ?>">No ONT</span>
                                        <?php elseif ($linkState === null): ?>
                                            <span class="badge bg-secondary" title="<?= htmlspecialchars($linkTitle) ?>">Unknown</span>
                                        <?php else: ?>
                                            <span class="badge" title="<?= htmlspecialchars($linkTitle) ?>" style="background-color: <?= olt_state_color((string) $linkState) ?>;">
                                                <?= htmlspecialchars(olt_state_label((string) $linkState)) ?>
                                            </span>
                                        <?php endif; ?>

                                        <?php if ($ontSerial !== ''): ?>
                                            <div class="text-muted-c small mt-1" style="word-break: break-all;"><?= htmlspecialchars($ontSerial) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <a class="icon-btn btn-view" href="view.php?id=<?= (int) $s['id'] ?>" title="View">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<div id="nxToast"></div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/dashboard.js"></script>
<script src="../../assets/js/crud.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    initCrud('subscribers');
</script>
</body>
</html>