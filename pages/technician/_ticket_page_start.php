<?php require_once __DIR__ . '/../../helpers/company.php'; ?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= $h($ticket['subject']) ?> - <?= htmlspecialchars(company_name()) ?> Team</title>
    <meta name="theme-color" content="#0f172a">
    <link rel="manifest" href="../../assets/pwa/manifest.json">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <link href="../../assets/css/technician.css" rel="stylesheet">
    <style>
        #techTicketMapModal .modal-dialog { width: 75vw; max-width: 75vw; height: 75vh; max-height: 75vh; margin: auto; }
        #techTicketMapModal .modal-content { display: flex; flex-direction: column; height: 100%; }
        #techTicketMapModal .modal-body { flex: 1 1 auto; padding: 0; overflow: hidden; }
        #techTicketMap { height: 100%; width: 100%; z-index: 1; }
        .gps-clickable { cursor: pointer; color: var(--bs-primary); text-decoration: none; }
        .gps-clickable:hover { text-decoration: underline; }
        .nx-map-pin { background: none; border: none; }
        #cardComplete .position-relative { overflow: visible; }
        #completeTagSubscriberList { list-style: none; background: var(--bs-body-bg); border: 1px solid var(--bs-border-color); border-radius: 0.375rem; box-shadow: 0 4px 12px rgba(0,0,0,.15); }
        #completeTagSubscriberList .list-group-item { cursor: pointer; padding: .5rem .75rem; }
        #completeTagSubscriberList .list-group-item:hover { background-color: var(--bs-primary-bg-subtle); }
        @media (max-width: 991.98px) {
            #techTicketMapModal .modal-dialog { width: 95vw; max-width: 95vw; height: 90vh; max-height: 90vh; margin: 0; }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/_sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/_topbar.php'; ?>

    <div class="page-content">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <a href="tickets.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back to Tickets</a>
            <span class="text-muted-c small">#<?= (int) $ticket['id'] ?></span>
        </div>

        <div class="row g-3">
            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <span class="fw-semibold text-truncate me-2"><i class="bi bi-life-preserver me-1"></i> <?= $h($ticket['subject']) ?></span>
                        <div class="d-flex gap-2 flex-shrink-0">
                            <span class="badge bg-<?= $statusBadge ?>"><?= htmlspecialchars(str_replace('_', ' ', (string) $ticket['status'])) ?></span>
                            <span class="badge bg-<?= $priBadge ?>"><?= htmlspecialchars((string) $ticket['priority']) ?></span>
                        </div>
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-sm-5 col-xl-4"><?= $isGroupRepair ? 'Affected Group' : 'Subscriber' ?></dt>
                            <dd class="col-sm-7 col-xl-8">
                                <?php if ($isGroupRepair): ?>
                                    <span class="badge bg-primary"><i class="bi bi-people me-1"></i>Group Repair</span>
                                    <div class="text-muted-c small mt-1"><?= (int) count($affectedRows) ?> affected subscribers</div>
                                <?php elseif ($ticket['subscriber_id'] !== null): ?>
                                    <?= $h($ticket['subscriber_name']) ?>
                                    <div class="text-muted-c small"><?= subscriber_account_id((int) $ticket['subscriber_id']) ?></div>
                                <?php else: ?>
                                    <span class="text-muted-c">—</span>
                                <?php endif; ?>
                            </dd>

                            <?php
                                [$gpsLat, $gpsLng] = $gpsPair(
                                    $ticket['latitude'] === null ? null : (string) $ticket['latitude'],
                                    $ticket['longitude'] === null ? null : (string) $ticket['longitude'],
                                    $ticket['node_latitude'] === null ? null : (string) $ticket['node_latitude'],
                                    $ticket['node_longitude'] === null ? null : (string) $ticket['node_longitude']
                                );
                                $hasSubGps = $ticket['latitude'] !== null && $ticket['longitude'] !== null;
                                $hasNapGps = $ticket['node_latitude'] !== null && $ticket['node_longitude'] !== null;
                            ?>
                            <?php if ($gpsLat !== null && $gpsLng !== null): ?>
                                <dt class="col-sm-5 col-xl-4">Location</dt>
                                <dd class="col-sm-7 col-xl-8">
                                    <?php if ($hasSubGps && $hasNapGps): ?>
                                        <a href="#" class="gps-clickable" onclick="event.preventDefault(); NXTicketMap.openLine('<?= $h((string) $ticket['latitude']) ?>', '<?= $h((string) $ticket['longitude']) ?>', '<?= $h((string) ($ticket['subscriber_name'] ?? '')) ?>', '<?= $h((string) $ticket['node_latitude']) ?>', '<?= $h((string) $ticket['node_longitude']) ?>', '<?= $h((string) ($ticket['nap_name'] ?? '')) ?>');">
                                    <?php else: ?>
                                        <a href="#" class="gps-clickable" onclick="event.preventDefault(); NXTicketMap.openPin('<?= $h((string) $gpsLat) ?>', '<?= $h((string) $gpsLng) ?>', '<?= $h((string) ($ticket['subscriber_name'] ?? $ticket['subject'])) ?>');">
                                    <?php endif; ?>
                                        <i class="bi bi-geo-alt me-1"></i><code class="small"><?= $h((string) $gpsLat) ?>, <?= $h((string) $gpsLng) ?></code>
                                    </a>
                                </dd>
                            <?php endif; ?>

                            <?php if (($ticket['nap_name'] ?? '') !== ''): ?>
                                <dt class="col-sm-5 col-xl-4">NAP Name</dt>
                                <dd class="col-sm-7 col-xl-8"><?= $h($ticket['nap_name']) ?></dd>
                            <?php endif; ?>

                            <?php if ($hasNapGps): ?>
                                <dt class="col-sm-5 col-xl-4">NAP Location</dt>
                                <dd class="col-sm-7 col-xl-8">
                                    <a href="#" class="gps-clickable" onclick="event.preventDefault(); NXTicketMap.openPin('<?= $h((string) $ticket['node_latitude']) ?>', '<?= $h((string) $ticket['node_longitude']) ?>', '<?= $h((string) ($ticket['nap_name'] ?? 'NAP')) ?>');">
                                        <i class="bi bi-geo-alt me-1"></i><code class="small"><?= $h((string) $ticket['node_latitude']) ?>, <?= $h((string) $ticket['node_longitude']) ?></code>
                                    </a>
                                </dd>
                            <?php endif; ?>

                            <?php if (($ticket['nap_port'] ?? '') !== ''): ?>
                                <dt class="col-sm-5 col-xl-4">NAP Port</dt>
                                <dd class="col-sm-7 col-xl-8"><?= $h($ticket['nap_port']) ?></dd>
                            <?php endif; ?>

                            <dt class="col-sm-5 col-xl-4">Category</dt>
                            <dd class="col-sm-7 col-xl-8"><?= $h($ticket['category']) ?></dd>

                            <dt class="col-sm-5 col-xl-4">Type</dt>
                            <dd class="col-sm-7 col-xl-8">
                                <span class="badge bg-<?= ($ticket['type'] ?? 'repair') === 'install' ? 'info' : 'secondary' ?>">
                                    <?= htmlspecialchars((string) ($ticket['type'] ?? 'repair')) ?>
                                </span>
                            </dd>

                            <?php if (($ticket['type'] ?? 'repair') === 'install'): ?>
                                <?php if (($ticket['contact_person'] ?? '') !== ''): ?>
                                    <dt class="col-sm-5 col-xl-4">Contact</dt>
                                    <dd class="col-sm-7 col-xl-8"><?= $h($ticket['contact_person']) ?><?= ($ticket['contact_number'] ?? '') !== '' ? ' · ' . $h($ticket['contact_number']) : '' ?></dd>
                                <?php endif; ?>
                                <?php if (($ticket['address'] ?? '') !== ''): ?>
                                    <dt class="col-sm-5 col-xl-4">Address</dt>
                                    <dd class="col-sm-7 col-xl-8"><?= $h($ticket['address']) ?></dd>
                                <?php endif; ?>
                                <?php if (($ticket['agent_name'] ?? '') !== ''): ?>
                                    <dt class="col-sm-5 col-xl-4">Agent</dt>
                                    <dd class="col-sm-7 col-xl-8"><?= $h($ticket['agent_name']) ?></dd>
                                <?php endif; ?>
                                <?php if (($ticket['remarks'] ?? '') !== ''): ?>
                                    <dt class="col-sm-5 col-xl-4">Remarks</dt>
                                    <dd class="col-sm-7 col-xl-8"><p class="mb-0 text-pre-wrap"><?= nl2br($h((string) $ticket['remarks'])) ?></p></dd>
                                <?php endif; ?>
                            <?php else: ?>
                                <dt class="col-sm-5 col-xl-4">Scheduled</dt>
                                <dd class="col-sm-7 col-xl-8"><?= $ticket['scheduled_at'] !== null ? htmlspecialchars(date('d/m/Y H:i', strtotime((string) $ticket['scheduled_at']))) : '<span class="text-muted-c">—</span>' ?></dd>
                            <?php endif; ?>

                            <dt class="col-sm-5 col-xl-4">Assigned To</dt>
                            <dd class="col-sm-7 col-xl-8">
                                <?php if ($ticket['assigned_to'] !== null): ?>
                                    <?= $h($ticket['assigned_name']) ?>
                                <?php elseif ($ticket['team_id'] !== null): ?>
                                    <span class="badge bg-primary"><?= $h($ticket['team_name']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted-c">Unassigned</span>
                                <?php endif; ?>
                            </dd>

                            <dt class="col-sm-5 col-xl-4">Created</dt>
                            <dd class="col-sm-7 col-xl-8"><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $ticket['created_at']))) ?></dd>

                            <?php if (($ticket['description'] ?? '') !== ''): ?>
                                <dt class="col-sm-5 col-xl-4">Description</dt>
                                <dd class="col-sm-7 col-xl-8"><p class="mb-0 text-pre-wrap"><?= nl2br($h((string) $ticket['description'])) ?></p></dd>
                            <?php endif; ?>

                            <?php
                            $teamCompJson = json_decode((string) ($ticket['team_composition'] ?? ''), true);
                            if (is_array($teamCompJson) && count($teamCompJson) > 0):
                            ?>
                                <dt class="col-sm-5 col-xl-4">Team Composition</dt>
                                <dd class="col-sm-7 col-xl-8">
                                    <?php foreach ($teamCompJson as $m):
                                        $empId = (int) ($m['employee_id'] ?? 0);
                                        $empName = $employeeMap[$empId] ?? ($m['name'] ?? 'Employee #' . $empId);
                                    ?>
                                        <div class="small"><span class="fw-semibold"><?= $h($empName) ?></span> <span class="text-muted-c">· <?= $h($m['role'] ?? '') ?></span></div>
                                    <?php endforeach; ?>
                                </dd>
                            <?php endif; ?>
                        </dl>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header">
                        <span class="fw-semibold"><i class="bi bi-clipboard2-pulse me-1"></i> Ticket Status</span>
                    </div>
                    <div class="card-body">
                        <label for="ticketStatus" class="form-label">Set Status</label>
                        <select class="form-select" id="ticketStatus">
                            <option value="">— Select —</option>
                            <?php
                            $ticketStatuses = [
                                'on_going'    => 'On-Going',
                                'delayed'     => 'Delayed',
                                'rescheduled' => 'Rescheduled',
                                'cancelled'   => 'Cancelled',
                                'escalate'    => 'Escalate',
                                'complete'    => 'Complete',
                            ];
                            foreach ($ticketStatuses as $val => $label):
                            ?>
                                <option value="<?= $val ?>" <?= ($ticket['ticket_status'] ?? '') === $val ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div id="ticketStatusFeedback" class="form-text"></div>
                    </div>
                </div>

            </div>
