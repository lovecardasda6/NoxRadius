<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/technician.php';
require_once __DIR__ . '/../../helpers/company.php';

tech_require();

$tickets = db_fetch_all(
    'SELECT t.*, CONCAT(s.first_name, " ", s.last_name) AS subscriber_name,
            s.latitude, s.longitude,
            n.name AS nap_name, n.latitude AS nap_latitude, n.longitude AS nap_longitude,
            s.port_number AS nap_port,
            (SELECT COUNT(*) FROM ticket_subscribers ts
             WHERE ts.ticket_id = t.id AND ts.deleted_at IS NULL) AS affected_count
     FROM tickets t
     LEFT JOIN subscribers s ON s.id = t.subscriber_id AND s.deleted_at IS NULL
     LEFT JOIN nodes n ON n.id = s.node_id
     WHERE t.deleted_at IS NULL
     ORDER BY t.created_at DESC'
);

$pageTitle = 'Tickets';
$activePage = 'tech-tickets';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Tickets - <?= htmlspecialchars(company_name()) ?> Team</title>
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
        #techTicketMapModal .modal-dialog { width: 80vw; max-width: 80vw; height: 80vh; max-height: 80vh; margin: auto; }
        #techTicketMapModal .modal-content { display: flex; flex-direction: column; height: 100%; }
        #techTicketMapModal .modal-body { flex: 1 1 auto; padding: 0; overflow: hidden; }
        #techTicketMap { height: 100%; width: 100%; z-index: 1; }
        .gps-clickable { cursor: pointer; color: var(--bs-primary); text-decoration: none; }
        .gps-clickable:hover { text-decoration: underline; }
        .nx-map-pin { background: none; border: none; }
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
            <span class="text-muted-c small">All support tickets</span>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-life-preserver me-1"></i> Tickets</span>
                <button class="btn btn-sm btn-outline-primary" id="btnTicketLocationMap" title="Show all ticket locations on map">
                    <i class="bi bi-map me-1"></i> Ticket Location Map
                </button>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="techTicketsTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Type</th>
                                <th>Subject</th>
                                <th>Subscriber</th>
                                <th>NAP Name</th>
                                <th>NAP Location</th>
                                <th>NAP Port</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th>Priority</th>
                                <th>Category</th>
                                <th>Install Date</th>
                                <th>Created</th>
                                <th style="width: 80px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tickets as $t): ?>
                                <?php
                                $sLat = $t['latitude'] !== null ? (string) $t['latitude'] : '';
                                $sLng = $t['longitude'] !== null ? (string) $t['longitude'] : '';
                                $nLat = $t['nap_latitude'] !== null ? (string) $t['nap_latitude'] : '';
                                $nLng = $t['nap_longitude'] !== null ? (string) $t['nap_longitude'] : '';
                                $hasBoth = ($sLat !== '' && $sLng !== '' && $nLat !== '' && $nLng !== '');
                                $hasSub = ($sLat !== '' && $sLng !== '');
                                $hasNap = ($nLat !== '' && $nLng !== '');
                                ?>
                                <tr data-slat="<?= htmlspecialchars($sLat) ?>" data-slng="<?= htmlspecialchars($sLng) ?>"
                                    data-nlat="<?= htmlspecialchars($nLat) ?>" data-nlng="<?= htmlspecialchars($nLng) ?>"
                                    data-sname="<?= htmlspecialchars($t['subscriber_name'] ?? '') ?>"
                                    data-nname="<?= htmlspecialchars($t['nap_name'] ?? '') ?>">
                                    <td></td>
                                    <td>
                                        <span class="badge bg-<?= ($t['type'] ?? 'repair') === 'install' ? 'info' : 'secondary' ?>">
                                            <?= htmlspecialchars($t['type'] ?? 'repair') ?>
                                        </span>
                                    </td>
                                    <td class="fw-semibold"><?= htmlspecialchars($t['subject']) ?></td>
                                    <td>
                                        <?php if ((int) $t['affected_count'] > 1): ?>
                                            <span class="badge bg-primary"><i class="bi bi-people me-1"></i>Group Repair</span>
                                            <div class="text-muted-c small mt-1"><?= (int) $t['affected_count'] ?> affected</div>
                                        <?php elseif ($t['subscriber_id'] !== null): ?>
                                            <?= htmlspecialchars($t['subscriber_name']) ?>
                                        <?php else: ?>
                                            <span class="text-muted-c">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $t['nap_name'] !== null ? htmlspecialchars($t['nap_name']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td>
                                        <?php if ($hasNap): ?>
                                            <?php if ($hasBoth): ?>
                                                <a href="#" class="gps-clickable" onclick="event.preventDefault(); NXTicketMap.openLine('<?= htmlspecialchars($sLat) ?>', '<?= htmlspecialchars($sLng) ?>', '<?= htmlspecialchars($t['subscriber_name'] ?? '') ?>', '<?= htmlspecialchars($nLat) ?>', '<?= htmlspecialchars($nLng) ?>', '<?= htmlspecialchars($t['nap_name'] ?? '') ?>');">
                                            <?php else: ?>
                                                <a href="#" class="gps-clickable" onclick="event.preventDefault(); NXTicketMap.openPin('<?= htmlspecialchars($nLat) ?>', '<?= htmlspecialchars($nLng) ?>', '<?= htmlspecialchars($t['nap_name'] ?? 'NAP') ?>');">
                                            <?php endif; ?>
                                                <code class="small"><?= htmlspecialchars($nLng) ?>, <?= htmlspecialchars($nLat) ?></code>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted-c">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $t['nap_port'] !== null ? htmlspecialchars($t['nap_port']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td>
                                        <?php if ($hasSub): ?>
                                            <?php if ($hasBoth): ?>
                                                <a href="#" class="gps-clickable" onclick="event.preventDefault(); NXTicketMap.openLine('<?= htmlspecialchars($sLat) ?>', '<?= htmlspecialchars($sLng) ?>', '<?= htmlspecialchars($t['subscriber_name'] ?? '') ?>', '<?= htmlspecialchars($nLat) ?>', '<?= htmlspecialchars($nLng) ?>', '<?= htmlspecialchars($t['nap_name'] ?? '') ?>');">
                                            <?php else: ?>
                                                <a href="#" class="gps-clickable" onclick="event.preventDefault(); NXTicketMap.openPin('<?= htmlspecialchars($sLat) ?>', '<?= htmlspecialchars($sLng) ?>', '<?= htmlspecialchars($t['subject']) ?>');">
                                            <?php endif; ?>
                                                <code class="small"><?= htmlspecialchars($sLng) ?>, <?= htmlspecialchars($sLat) ?></code>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted-c">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                        $statusBadge = match ($t['status']) {
                                            'open' => 'primary',
                                            'in_progress' => 'warning',
                                            'resolved' => 'success',
                                            'closed' => 'secondary',
                                            default => 'secondary',
                                        };
                                        ?>
                                        <span class="badge bg-<?= $statusBadge ?>"><?= htmlspecialchars(str_replace('_', ' ', $t['status'])) ?></span>
                                    </td>
                                    <td>
                                        <?php
                                        $priBadge = match ($t['priority']) {
                                            'low' => 'secondary',
                                            'medium' => 'info',
                                            'high' => 'warning',
                                            'urgent' => 'danger',
                                            default => 'secondary',
                                        };
                                        ?>
                                        <span class="badge bg-<?= $priBadge ?>"><?= htmlspecialchars($t['priority']) ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($t['category']) ?></td>
                                    <td><?= $t['scheduled_at'] !== null ? htmlspecialchars(date('d/m/Y H:i', strtotime((string) $t['scheduled_at']))) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $t['created_at']))) ?></td>
                                    <td>
                                        <?php
                                            $tType = $t['type'] ?? 'repair';
                                            $tCategory = $t['category'] ?? '';
                                            $ticketPage = $tCategory === 'internal' ? 'ticket-internal.php' : ($tType === 'install' ? 'ticket-install.php' : 'ticket-repair.php');
                                        ?>
                                        <a href="<?= $ticketPage ?>?id=<?= (int) $t['id'] ?>" class="btn btn-sm btn-outline-primary" title="Execute">
                                            <i class="bi bi-box-arrow-up-right"></i>
                                        </a>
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

<div class="modal fade" id="techTicketMapModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title" id="techTicketMapModalLabel">Ticket Location</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="techTicketMap"></div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="../../assets/js/dashboard.js"></script>
<script src="../../assets/js/crud.js"></script>
<script src="../../assets/js/technician.js"></script>
<script src="../../assets/js/tech-ticket-map.js"></script>
<script src="../../assets/js/pwa-register.js"></script>
<script>
    $(function () {
        CRUD.initTable("#techTicketsTable", { order: [[12, "desc"]], columnDefs: [{ orderable: false, targets: [0, 5, 7, 13] }] });

        $("#btnTicketLocationMap").on("click", function () {
            var tickets = [];
            $("#techTicketsTable tbody tr").each(function () {
                var row = $(this);
                var cells = row.find("td");
                var subject = cells.eq(2).text().trim();
                var subscriber = cells.eq(3).text().trim();
                var locText = cells.eq(7).text().trim();
                var status = cells.eq(8).text().trim();
                var priority = cells.eq(9).text().trim();
                var sLat = parseFloat(row.data("slat"));
                var sLng = parseFloat(row.data("slng"));
                var nLat = parseFloat(row.data("nlat"));
                var nLng = parseFloat(row.data("nlng"));
                var subName = row.data("sname") || "";
                var napName = row.data("nname") || "";
                var entry = { subject: subject, subscriber_name: subscriber, status: status, priority: priority };
                if (!isNaN(sLat) && !isNaN(sLng)) {
                    entry.latitude = sLat;
                    entry.longitude = sLng;
                    entry.sub_lat = sLat;
                    entry.sub_lng = sLng;
                    entry.sub_name = subName;
                }
                if (!isNaN(nLat) && !isNaN(nLng)) {
                    entry.nap_lat = nLat;
                    entry.nap_lng = nLng;
                    entry.nap_name = napName;
                }
                if (entry.latitude !== undefined) {
                    tickets.push(entry);
                }
            });
            if (tickets.length === 0) {
                CRUD.toast("info", "No ticket locations available to display on the map.");
                return;
            }
            NXTicketMap.openAllTickets(tickets);
        });
    });
</script>
</body>
</html>