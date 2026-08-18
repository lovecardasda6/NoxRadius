                <div class="card mb-3">
                    <div class="card-header">
                        <span><i class="bi bi-tools me-1"></i> Process Ticket</span>
                    </div>
                    <div class="card-body p-4">
                        <form id="processForm" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $ticket['id'] ?>">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <?php foreach (['open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $val => $label): ?>
                                            <option value="<?= $val ?>" <?= $ticket['status'] === $val ? 'selected' : '' ?>><?= $label ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="priority" class="form-label">Priority</label>
                                    <select class="form-select" id="priority" name="priority">
                                        <?php foreach (['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'urgent' => 'Urgent'] as $val => $label): ?>
                                            <option value="<?= $val ?>" <?= $ticket['priority'] === $val ? 'selected' : '' ?>><?= $label ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label for="description" class="form-label">Work / Resolution Notes</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"><?= $h((string) $ticket['description']) ?></textarea>
                                    <div class="form-text" id="descriptionCounter">0 / 1000</div>
                                </div>
                            </div>
                            <div class="d-flex gap-2 mt-3">
                                <button type="submit" class="btn btn-primary" id="processSaveBtn"><i class="bi bi-check2"></i> Save</button>
                            </div>
                        </form>
                    </div>
                </div>
