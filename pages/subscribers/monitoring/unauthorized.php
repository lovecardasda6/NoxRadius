<?php

declare(strict_types=1);

if (!defined('NX_CRM_MONITORING')) {
    http_response_code(404);
    exit;
}
?>
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <span><i class="bi bi-shield-slash me-1"></i> Unauthorized ONUs</span>
        <span class="badge text-bg-danger"><?= (int) $unauthorizedCount ?> ONU<?= $unauthorizedCount !== 1 ? 's' : '' ?></span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 w-100" id="unauthorizedTable">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>OLT</th>
                        <th>PON / ONU</th>
                        <th>MAC Address</th>
                        <th>Serial</th>
                        <th>OLT Status</th>
                        <th>Offline Cause</th>
                        <th>Last Seen</th>
                        <th style="width: 100px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($unauthorizedRows === []): ?>
                        <tr class="no-rows">
                            <td colspan="9" class="text-center text-muted-c py-4">No unauthorized ONUs detected right now.</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($unauthorizedRows as $row): ?>
                        <?php
                        $hasLink = (string) ($row['link_state'] ?? '') !== '';
                        $isOltOnline = (string) ($row['link_state'] ?? '') === 'online';
                        $offlineCause = (string) ($row['offline_cause'] ?? '');
                        $oltLabel = trim((string) ($row['device_code'] ?? ''));
                        if ($oltLabel === '') {
                            $oltLabel = trim((string) ($row['olt_model'] ?? ''));
                        }
                        $oltSub = trim((string) ($row['olt_ip'] ?? ''));
                        $serial = trim((string) ($row['ont_serial'] ?? ''));
                        $mac = trim((string) ($row['mac_address'] ?? ''));
                        ?>
                        <tr>
                            <td></td>
                            <td>
                                <?php if ($oltLabel !== ''): ?>
                                    <?= htmlspecialchars($oltLabel) ?>
                                    <?php if ($oltSub !== ''): ?><div class="text-muted-c small"><?= htmlspecialchars($oltSub) ?></div><?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted-c">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td><?= (int) $row['pon_port'] ?> / <?= (int) $row['onu_index'] ?></td>
                            <td><?= $mac !== '' ? '<code>' . htmlspecialchars($mac) . '</code>' : '<span class="text-muted-c">&mdash;</span>' ?></td>
                            <td><?= $serial !== '' ? '<code>' . htmlspecialchars($serial) . '</code>' : '<span class="text-muted-c">&mdash;</span>' ?></td>
                            <td>
                                <?php if (!$hasLink): ?>
                                    <span class="badge text-bg-secondary">Unknown</span>
                                <?php else: ?>
                                    <span class="badge" style="background-color: <?= olt_state_color((string) $row['link_state']) ?>;">
                                        <?= htmlspecialchars(olt_state_label((string) $row['link_state'])) ?>
                                    </span>
                                    <?php if (($row['link_raw'] ?? '') !== ''): ?>
                                        <div class="text-muted-c small"><?= htmlspecialchars((string) $row['link_raw']) ?></div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!$isOltOnline && $offlineCause !== ''): ?>
                                    <span class="badge <?= monitoring_offline_cause_class($offlineCause) ?>"><?= htmlspecialchars($offlineCause) ?></span>
                                <?php else: ?>
                                    <span class="text-muted-c">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td><?= ($row['last_seen'] ?? '') !== '' ? htmlspecialchars((string) $row['last_seen']) : '<span class="text-muted-c">&mdash;</span>' ?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>/pages/networks/unauthorized-onu-view.php?olt_id=<?= (int) $row['olt_id'] ?>&amp;pon_port=<?= (int) $row['pon_port'] ?>&amp;onu_index=<?= (int) $row['onu_index'] ?><?= $serial !== '' ? '&amp;ont_serial=' . rawurlencode($serial) : '' ?>">
                                    <i class="bi bi-eye me-1"></i> View
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
