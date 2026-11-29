<?php

declare(strict_types=1);

if (!defined('NX_CRM_MONITORING')) {
    http_response_code(404);
    exit;
}
?>
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <span><i class="bi bi-person-check me-1"></i> Authorized Subscriber ONUs</span>
        <span class="text-muted-c small">
            <span class="badge text-bg-success"><?= (int) $oltOnlineCount ?> OLT online</span>
            <span class="badge text-bg-secondary"><?= (int) ($authorizedCount - $oltOnlineCount) ?> not online</span>
            <span class="badge text-bg-info"><?= (int) $radiusOnlineCount ?> RADIUS online</span>
            <span class="badge text-bg-warning"><?= (int) $mismatchCount ?> mismatch</span>
        </span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 w-100" id="authorizedTable">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Account ID</th>
                        <th>Subscriber</th>
                        <th>MAC Address</th>
                        <th>Serial</th>
                        <th>OLT</th>
                        <th>PON / ONU</th>
                        <th>OLT Status</th>
                        <th>Offline Cause</th>
                        <th>RADIUS</th>
                        <th>Auth</th>
                        <th>Disconnected</th>
                        <th>ONU RX</th>
                        <th>OLT RX</th>
                        <th style="width: 100px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($filteredAuthorized === []): ?>
                        <tr class="no-rows">
                            <td colspan="15" class="text-center text-muted-c py-4">
                                <?= $authorizedCount > 0 ? 'No authorized ONUs match this filter.' : 'No authorized ONUs found.' ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($filteredAuthorized as $row): ?>
                        <?php
                        $hasLink = (string) ($row['link_state'] ?? '') !== '';
                        $isOltOnline = (bool) ($row['olt_online'] ?? false);
                        $mappedSerial = trim((string) ($row['mapped_serial'] ?? ''));
                        $liveSerial = trim((string) ($row['live_serial'] ?? ''));
                        $serialToShow = $mappedSerial !== '' ? $mappedSerial : $liveSerial;
                        $liveMac = trim((string) ($row['live_mac'] ?? ''));
                        $subscriberMac = trim((string) ($row['mac_address'] ?? ''));
                        $macToShow = $liveMac !== '' ? $liveMac : $subscriberMac;
                        $oltLabel = trim((string) ($row['device_code'] ?? ''));
                        if ($oltLabel === '') {
                            $oltLabel = trim((string) ($row['olt_model'] ?? ''));
                        }
                        $oltSub = trim((string) ($row['olt_ip'] ?? ''));
                        $livePon = $hasLink && (int) ($row['live_pon_port'] ?? 0) > 0 ? (int) $row['live_pon_port'] : null;
                        $liveOnu = $hasLink && (int) ($row['live_onu_index'] ?? 0) > 0 ? (int) $row['live_onu_index'] : null;
                        $mappedPon = $row['mapped_pon_port'] !== null ? (int) $row['mapped_pon_port'] : null;
                        $mappedOnu = $row['mapped_onu_index'] !== null ? (int) $row['mapped_onu_index'] : null;
                        $hasLiveSlot = $hasLink && (int) ($row['live_olt_id'] ?? 0) > 0 && $livePon !== null && $liveOnu !== null;
                        $offlineCause = (string) ($row['offline_cause'] ?? '');
                        $authResult = $row['auth_result'] ?? ['label' => 'No attempt', 'class' => 'secondary'];
                        $radiusActive = (bool) ($row['radius_active'] ?? false);
                        $mismatchLabel = trim((string) ($row['mismatch_label'] ?? ''));
                        $subscriberStatus = (string) ($row['status'] ?? '');
                        $subscriberBadge = match ($subscriberStatus) {
                            'active' => 'text-bg-success',
                            'suspended' => 'text-bg-warning',
                            'disconnected' => 'text-bg-danger',
                            default => 'text-bg-secondary',
                        };
                        ?>
                        <tr>
                            <td></td>
                            <td class="text-muted-c"><?= htmlspecialchars((string) $row['account_id']) ?></td>
                            <td class="fw-semibold">
                                <?php if ($canViewSubscriber): ?>
                                    <a href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $row['id'] ?>"><?= htmlspecialchars((string) $row['full_name']) ?></a>
                                <?php else: ?>
                                    <?= htmlspecialchars((string) $row['full_name']) ?>
                                <?php endif; ?>
                                <div class="small">
                                    <span class="badge <?= $subscriberBadge ?>"><?= htmlspecialchars(ucfirst($subscriberStatus)) ?></span>
                                    <span class="text-muted-c"><?= htmlspecialchars((string) $row['pppoe_username']) ?></span>
                                </div>
                            </td>
                            <td>
                                <?= $macToShow !== '' ? '<code>' . htmlspecialchars($macToShow) . '</code>' : '<span class="text-muted-c">&mdash;</span>' ?>
                            </td>
                            <td>
                                <?= $serialToShow !== '' ? '<code>' . htmlspecialchars($serialToShow) . '</code>' : '<span class="text-muted-c">&mdash;</span>' ?>
                            </td>
                            <td>
                                <?php if ($oltLabel !== ''): ?>
                                    <?= htmlspecialchars($oltLabel) ?>
                                    <?php if ($oltSub !== ''): ?><div class="text-muted-c small"><?= htmlspecialchars($oltSub) ?></div><?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted-c">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($livePon !== null && $liveOnu !== null): ?>
                                    <?= $livePon ?> / <?= $liveOnu ?>
                                    <?php if ($mappedPon !== null && $mappedOnu !== null && ($mappedPon !== $livePon || $mappedOnu !== $liveOnu)): ?>
                                        <div class="text-muted-c small">mapped <?= $mappedPon ?> / <?= $mappedOnu ?></div>
                                    <?php endif; ?>
                                <?php elseif ($mappedPon !== null && $mappedOnu !== null): ?>
                                    <?= $mappedPon ?> / <?= $mappedOnu ?>
                                <?php else: ?>
                                    <span class="text-muted-c">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!$hasLink): ?>
                                    <span class="badge text-bg-secondary" title="No polled link status for this ONU yet.">Unknown</span>
                                <?php else: ?>
                                    <span class="badge" style="background-color: <?= olt_state_color((string) $row['link_state']) ?>;" title="<?= htmlspecialchars(olt_state_label((string) $row['link_state'])) ?><?= ($row['link_raw'] ?? '') !== '' ? ' · raw: ' . htmlspecialchars((string) $row['link_raw']) : '' ?>">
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
                            <td>
                                <?php if ($radiusActive): ?>
                                    <span class="badge text-bg-success"><i class="bi bi-wifi me-1"></i>Online</span>
                                    <?php if (($row['radius_started_at'] ?? '') !== ''): ?>
                                        <div class="text-muted-c small">since <?= htmlspecialchars((string) $row['radius_started_at']) ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge text-bg-danger"><i class="bi bi-wifi-off me-1"></i>Offline</span>
                                <?php endif; ?>
                                <?php if ($mismatchLabel !== ''): ?>
                                    <div class="small mt-1"><span class="badge text-bg-warning"><?= htmlspecialchars($mismatchLabel) ?></span></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge text-bg-<?= htmlspecialchars((string) $authResult['class'], ENT_QUOTES) ?>"><?= htmlspecialchars((string) $authResult['label']) ?></span>
                                <?php if (($row['auth_date'] ?? '') !== ''): ?>
                                    <div class="text-muted-c small"><?= htmlspecialchars((string) $row['auth_date']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!$isOltOnline && ($row['last_deregist_at'] ?? '') !== ''): ?>
                                    <?= htmlspecialchars((string) $row['last_deregist_at']) ?>
                                <?php elseif (!$isOltOnline && ($row['link_last_seen'] ?? '') !== ''): ?>
                                    <span class="text-muted-c">last seen <?= htmlspecialchars((string) $row['link_last_seen']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted-c">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= $isOltOnline && ($row['onu_rx'] ?? '') !== '' ? '<code>' . htmlspecialchars((string) $row['onu_rx']) . ' dBm</code>' : '<span class="text-muted-c">&mdash;</span>' ?>
                            </td>
                            <td>
                                <?= $isOltOnline && ($row['olt_rx'] ?? '') !== '' ? '<code>' . htmlspecialchars((string) $row['olt_rx']) . ' dBm</code>' : '<span class="text-muted-c">&mdash;</span>' ?>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <?php if ($canViewSubscriber): ?>
                                        <a class="icon-btn btn-view" href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $row['id'] ?>" title="View subscriber profile">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($hasLiveSlot): ?>
                                        <a class="icon-btn btn-view-onu" href="<?= BASE_URL ?>/pages/networks/onu-info.php?olt_id=<?= (int) $row['live_olt_id'] ?>&amp;pon_port=<?= (int) $row['live_pon_port'] ?>&amp;onu_index=<?= (int) $row['live_onu_index'] ?><?= $serialToShow !== '' ? '&amp;ont_serial=' . rawurlencode($serialToShow) : '' ?>" title="View ONU info on the OLT">
                                            <i class="bi bi-hdd-stack"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!$canViewSubscriber && !$hasLiveSlot): ?>
                                        <span class="text-muted-c">&mdash;</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
