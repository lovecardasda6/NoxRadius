                <div class="card mb-3 status-card d-none" id="cardOnGoing">
                    <div class="card-header">
                        <span class="fw-semibold"><i class="bi bi-tools me-1"></i> Work In Progress</span>
                    </div>
                    <div class="card-body">
                        <p class="text-muted-c small mb-2">Ticket is currently being worked on.</p>
                        <dl class="row mb-0">
                            <dt class="col-sm-5">Started</dt>
                            <dd class="col-sm-7"><?= htmlspecialchars(date('d/m/Y H:i')) ?></dd>
                        </dl>
                    </div>
                </div>

                <div class="card mb-3 status-card d-none" id="cardDelayed">
                    <div class="card-header">
                        <span class="fw-semibold"><i class="bi bi-clock-history me-1"></i> Delayed</span>
                    </div>
                    <div class="card-body">
                        <div class="mb-2">
                            <label for="delayReason" class="form-label">Reason for Delay <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="delayReason" name="delay_reason" rows="2" placeholder="e.g. Waiting for parts, weather conditions..."></textarea>
                        </div>
                        <div>
                            <label for="delayEstimate" class="form-label">Estimated Resume</label>
                            <input type="datetime-local" class="form-control" id="delayEstimate" name="delay_estimate">
                        </div>
                    </div>
                </div>

                <div class="card mb-3 status-card d-none" id="cardRescheduled">
                    <div class="card-header">
                        <span class="fw-semibold"><i class="bi bi-calendar-event me-1"></i> Rescheduled</span>
                    </div>
                    <div class="card-body">
                        <div class="mb-2">
                            <label for="rescheduleDate" class="form-label">New Schedule <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" id="rescheduleDate" name="reschedule_date">
                        </div>
                        <div>
                            <label for="rescheduleReason" class="form-label">Reason</label>
                            <textarea class="form-control" id="rescheduleReason" name="reschedule_reason" rows="2" placeholder="Why is this being rescheduled?"></textarea>
                        </div>
                    </div>
                </div>

                <div class="card mb-3 status-card d-none" id="cardCancelled">
                    <div class="card-header">
                        <span class="fw-semibold"><i class="bi bi-x-circle me-1"></i> Cancel Ticket</span>
                    </div>
                    <div class="card-body">
                        <div class="mb-2">
                            <label for="cancelReason" class="form-label">Reason for Cancellation <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="cancelReason" name="cancel_reason" rows="2" placeholder="Why is this ticket being cancelled?"></textarea>
                        </div>
                    </div>
                </div>

                <div class="card mb-3 status-card d-none" id="cardEscalate">
                    <div class="card-header">
                        <span class="fw-semibold"><i class="bi bi-arrow-up-right me-1"></i> Escalate Ticket</span>
                    </div>
                    <div class="card-body">
                        <div class="mb-2">
                            <label for="escalateTo" class="form-label">Escalate To <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="escalateTo" name="escalate_to" placeholder="e.g. Network Engineer, Supervisor...">
                        </div>
                        <div>
                            <label for="escalateReason" class="form-label">Reason for Escalation <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="escalateReason" name="escalate_reason" rows="2" placeholder="Why is this being escalated?"></textarea>
                        </div>
                    </div>
                </div>
