<?php

declare(strict_types=1);

require_once __DIR__ . '/../../helpers/subscribers.php';

$formS = $formSubscriber ?? [];
$f = function (string $key, string $default = '') use ($formS) {
    return htmlspecialchars((string) ($formS[$key] ?? $default), ENT_QUOTES, 'UTF-8');
};
?>
<form id="subscriberForm" method="post" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $isEdit ? (int) ($formS['id'] ?? 0) : '' ?>">

    <div class="card mb-4">
        <div class="card-header"><i class="bi bi-person-lines-fill"></i> Primary Details</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="first_name" name="first_name" value="<?= $f('first_name') ?>" required>
                </div>
                <div class="col-md-4">
                    <label for="middle_name" class="form-label">Middle Name</label>
                    <input type="text" class="form-control" id="middle_name" name="middle_name" value="<?= $f('middle_name') ?>">
                </div>
                <div class="col-md-4">
                    <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="last_name" name="last_name" value="<?= $f('last_name') ?>" required>
                </div>
                <div class="col-md-4">
                    <label for="suffix" class="form-label">Extension</label>
                    <input type="text" class="form-control" id="suffix" name="suffix" value="<?= $f('suffix') ?>" placeholder="e.g. Jr, Sr">
                </div>
                <div class="col-md-4">
                    <label for="gender" class="form-label">Gender</label>
                    <select class="form-select" id="gender" name="gender">
                        <option value="">Select Gender...</option>
                        <?php foreach (subscriber_genders() as $g): ?>
                            <option value="<?= htmlspecialchars($g) ?>" <?= $f('gender') === $g ? 'selected' : '' ?>><?= htmlspecialchars($g) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="country" class="form-label">Country</label>
                    <input type="text" class="form-control" id="country" name="country" value="<?= $f('country', 'Philippines') ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><i class="bi bi-envelope"></i> Contact Information</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= $f('email') ?>">
                </div>
                <div class="col-md-6">
                    <label for="phone" class="form-label">Phone</label>
                    <input type="text" class="form-control" id="phone" name="phone" value="<?= $f('phone') ?>" placeholder="e.g. 0917 123 4567">
                </div>
                <div class="col-md-6">
                    <label for="mobile_number" class="form-label">Mobile Number</label>
                    <input type="text" class="form-control" id="mobile_number" name="mobile_number" value="<?= $f('mobile_number') ?>" placeholder="e.g. 0917 123 4567">
                </div>
                <div class="col-md-6">
                    <label for="secondary_mobile_number" class="form-label">Secondary Mobile Number</label>
                    <input type="text" class="form-control" id="secondary_mobile_number" name="secondary_mobile_number" value="<?= $f('secondary_mobile_number') ?>" placeholder="e.g. 0917 123 4567">
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><i class="bi bi-geo-alt"></i> Installation Address</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12">
                    <label for="general_address" class="form-label">General Address</label>
                    <input type="text" class="form-control" id="general_address" name="general_address" value="<?= $f('general_address') ?>">
                </div>
                <div class="col-md-4">
                    <label for="house_no" class="form-label">House/Block/Lot No.</label>
                    <input type="text" class="form-control" id="house_no" name="house_no" value="<?= $f('house_no') ?>">
                </div>
                <div class="col-md-4">
                    <label for="street" class="form-label">Street</label>
                    <input type="text" class="form-control" id="street" name="street" value="<?= $f('street') ?>">
                </div>
                <div class="col-md-4">
                    <label for="subdivision" class="form-label">Subdivision/Village</label>
                    <input type="text" class="form-control" id="subdivision" name="subdivision" value="<?= $f('subdivision') ?>">
                </div>
                <div class="col-md-4">
                    <label for="barangay" class="form-label">Barangay <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="barangay" name="barangay" value="<?= $f('barangay') ?>" required>
                </div>
                <div class="col-md-4">
                    <label for="city" class="form-label">City/Municipality <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="city" name="city" value="<?= $f('city') ?>" required>
                </div>
                <div class="col-md-4">
                    <label for="province" class="form-label">Province <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="province" name="province" value="<?= $f('province') ?>" required>
                </div>
                <div class="col-12">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea class="form-control" id="notes" name="notes" rows="3"><?= $f('notes') ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><i class="bi bi-info-circle"></i> Additional Information &amp; Location</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="date_of_birth" class="form-label">Date of Birth</label>
                    <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" value="<?= $f('date_of_birth') ?>">
                </div>
                <div class="col-md-8">
                    <label for="place_of_birth" class="form-label">Place of Birth</label>
                    <input type="text" class="form-control" id="place_of_birth" name="place_of_birth" value="<?= $f('place_of_birth') ?>">
                </div>
                <div class="col-12">
                    <label for="additional_notes" class="form-label">Additional Notes</label>
                    <textarea class="form-control" id="additional_notes" name="additional_notes" rows="3" placeholder="Any additional notes about this subscriber..."><?= $f('additional_notes') ?></textarea>
                </div>
                <div class="col-md-6">
                    <label for="latitude" class="form-label">GPS Latitude</label>
                    <input type="text" class="form-control" id="latitude" name="latitude" value="<?= $f('latitude') ?>" placeholder="e.g. 14.5995124">
                </div>
                <div class="col-md-6">
                    <label for="longitude" class="form-label">GPS Longitude</label>
                    <input type="text" class="form-control" id="longitude" name="longitude" value="<?= $f('longitude') ?>" placeholder="e.g. 120.9842224">
                </div>
                <div class="col-12">
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnAutoLocateSub">
                        <i class="bi bi-geo-alt"></i> Auto populate coordinates
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><i class="bi bi-cash-coin"></i> Account Details</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="client_type" class="form-label">Client Type <span class="text-danger">*</span></label>
                    <select class="form-select" id="client_type" name="client_type" required>
                        <?php foreach (subscriber_client_types() as $ct): ?>
                            <option value="<?= htmlspecialchars($ct) ?>" <?= $f('client_type', 'Residential') === $ct ? 'selected' : '' ?>><?= htmlspecialchars($ct) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="branch_id" class="form-label">Branch <span class="text-danger">*</span></label>
                    <select class="form-select" id="branch_id" name="branch_id" required>
                        <option value="">Select Branch...</option>
                        <?php foreach ($branches as $branch): ?>
                            <option value="<?= (int) $branch['id'] ?>" <?= (int) ($formS['branch_id'] ?? 0) === (int) $branch['id'] ? 'selected' : '' ?>><?= htmlspecialchars($branch['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="plan_id" class="form-label">Internet Plan <span class="text-danger">*</span></label>
                    <select class="form-select" id="plan_id" name="plan_id" required>
                        <option value="">Select Plan...</option>
                        <?php foreach ($plans as $plan): ?>
                            <option value="<?= (int) $plan['id'] ?>" <?= (int) ($formS['plan_id'] ?? 0) === (int) $plan['id'] ? 'selected' : '' ?>><?= htmlspecialchars($plan['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="status" class="form-label">Initial Status <span class="text-danger">*</span></label>
                    <?php if ($isEdit): ?>
                        <select class="form-select" id="status" name="status">
                            <?php foreach (subscriber_statuses() as $st): ?>
                                <option value="<?= htmlspecialchars($st) ?>" <?= $f('status', 'pending') === $st ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($st)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <select class="form-select" id="status" name="status" disabled>
                            <option value="pending" selected>Pending</option>
                        </select>
                        <input type="hidden" name="status" value="pending">
                        <div class="form-text">Status is restricted to Pending.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($isEdit): ?>
    <div class="card mb-4">
        <div class="card-header"><i class="bi bi-shield-lock"></i> Network/Radius Credentials</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-5">
                    <label for="pppoe_username" class="form-label">PPPoE/Hotspot Username <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="pppoe_username" name="pppoe_username" value="<?= $f('pppoe_username') ?>" required>
                        <button type="button" class="btn btn-outline-secondary" id="btnRegenUsername" title="Regenerate username">
                            <i class="bi bi-arrow-repeat"></i>
                        </button>
                    </div>
                    <div class="form-text">Auto-generated base on Name</div>
                </div>
                <div class="col-md-5">
                    <label for="radius_password" class="form-label">Radius Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="radius_password" name="radius_password" value="<?= $f('radius_password') ?>" required>
                        <button type="button" class="btn btn-outline-secondary" id="btnRegenPin" title="Regenerate password">
                            <i class="bi bi-arrow-repeat"></i>
                        </button>
                    </div>
                    <div class="form-text">Auto-generated 10-digit PIN</div>
                </div>
                <div class="col-md-2">
                    <label for="simultaneous_use" class="form-label">Simultaneous Use</label>
                    <input type="number" class="form-control" id="simultaneous_use" name="simultaneous_use" min="0" step="1" value="<?= $f('simultaneous_use', '1') ?>">
                    <div class="form-text">Allowed concurrent sessions</div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="d-flex justify-content-end gap-2 mb-4">
        <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary" id="subscriberSaveBtn">
            <?= $isEdit ? 'Save Changes' : 'Add Subscriber' ?>
        </button>
    </div>
</form>
