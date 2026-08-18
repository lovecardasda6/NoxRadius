                <?php if (count($affectedRows) > 0): ?>
                    <div class="card mb-3">
                        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <span>
                                <i class="bi bi-people me-1"></i> Affected Subscribers
                                <span class="badge text-bg-secondary ms-1"><?= (int) count($affectedRows) ?></span>
                            </span>
                            <span class="d-flex align-items-center gap-2">
                                <span class="text-muted-c small">
                                    <span class="badge bg-success"><?= (int) $healthCounts['online'] ?> online</span>
                                    <span class="badge bg-warning text-dark"><?= (int) $healthCounts['offline'] ?> offline</span>
                                    <span class="badge bg-secondary"><?= (int) $healthCounts['no_data'] ?> no data</span>
                                </span>
                                <button class="btn btn-sm btn-primary" id="checkHealthBtn">
                                    <i class="bi bi-activity me-1"></i> Check Health
                                </button>
                            </span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table id="affectedSubscribersTable" class="table table-hover align-middle mb-0 w-100">
                                    <thead>
                                        <tr>
                                            <th style="width: 50px;">#</th>
                                            <th>Subscriber</th>
                                            <th>NAP Name</th>
                                            <th>NAP Port #</th>
                                            <th>NAP Location</th>
                                            <th>GPS Coordinate</th>
                                            <th>Status</th>
                                            <th>Last Seen</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($affectedRows as $ar): ?>
                                            <tr>
                                                <td></td>
                                                <td class="fw-semibold">
                                                    <?= $h($ar['subscriber_name']) ?>
                                                    <div class="text-muted-c small"><?= $h($ar['account_id']) ?></div>
                                                </td>
                                                <td>
                                                    <?php if (($ar['node_name'] ?? '') !== ''): ?>
                                                        <?= $h($ar['node_name']) ?>
                                                    <?php else: ?>
                                                        <span class="text-muted-c">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if (($ar['port_number'] ?? '') !== ''): ?>
                                                        <?= $h($ar['port_number']) ?>
                                                    <?php else: ?>
                                                        <span class="text-muted-c">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($ar['node_latitude'] !== null && $ar['node_longitude'] !== null): ?>
                                                        <a href="#" class="gps-clickable" onclick="event.preventDefault(); NXTicketMap.openPin('<?= $h((string) $ar['node_latitude']) ?>', '<?= $h((string) $ar['node_longitude']) ?>', '<?= $h($ar['node_name'] ?? 'NAP') ?>');">
                                                            <code class="small"><?= $h((string) $ar['node_latitude']) ?>, <?= $h((string) $ar['node_longitude']) ?></code>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted-c">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php
                                                        [$subLat, $subLng] = $gpsPair(
                                                            $ar['latitude'] === null ? null : (string) $ar['latitude'],
                                                            $ar['longitude'] === null ? null : (string) $ar['longitude'],
                                                            $ar['node_latitude'] === null ? null : (string) $ar['node_latitude'],
                                                            $ar['node_longitude'] === null ? null : (string) $ar['node_longitude']
                                                        );
                                                        $hasSub = $ar['latitude'] !== null && $ar['longitude'] !== null;
                                                        $hasNap = $ar['node_latitude'] !== null && $ar['node_longitude'] !== null;
                                                    ?>
                                                    <?php if ($subLat !== null && $subLng !== null): ?>
                                                        <?php if ($hasSub && $hasNap): ?>
                                                            <a href="#" class="gps-clickable" onclick="event.preventDefault(); NXTicketMap.openLine('<?= $h((string) $ar['latitude']) ?>', '<?= $h((string) $ar['longitude']) ?>', '<?= $h($ar['subscriber_name']) ?>', '<?= $h((string) $ar['node_latitude']) ?>', '<?= $h((string) $ar['node_longitude']) ?>', '<?= $h($ar['node_name'] ?? '') ?>');">
                                                        <?php else: ?>
                                                            <a href="#" class="gps-clickable" onclick="event.preventDefault(); NXTicketMap.openPin('<?= $h((string) $subLat) ?>', '<?= $h((string) $subLng) ?>', '<?= $h($ar['subscriber_name']) ?>');">
                                                        <?php endif; ?>
                                                            <code class="small"><?= $h((string) $subLat) ?>, <?= $h((string) $subLng) ?></code>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted-c">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($ar['live_state'] === ''): ?>
                                                        <span class="badge bg-secondary">No data</span>
                                                    <?php else: ?>
                                                        <span class="badge" style="background-color: <?= olt_state_color($ar['live_state']) ?>;"><?= $h(olt_state_label($ar['live_state'])) ?></span>
                                                        <?php if ($ar['live_state'] !== 'online' && ($ar['live_deregist_reason'] ?? '') !== ''): ?>
                                                            <div class="small mt-1"><?= olt_deregist_badge($ar['live_deregist_reason'] ?? null) ?></div>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?= ($ar['live_last_seen'] ?? '') !== '' ? $h(date('d/m/Y H:i', strtotime($ar['live_last_seen']))) : '<span class="text-muted-c">—</span>' ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
