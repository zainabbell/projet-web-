<section class="panel" style="max-width: 820px;">
    <div class="panel-header">
        <h2>Submit a Maintenance Request</h2>
        <a class="btn btn-outline btn-sm" href="<?= e(url('customer/properties')) ?>">Manage Properties</a>
    </div>

    <?php if (empty($properties)): ?>
        <div class="alert alert-warning" role="alert">
            You need to register at least one property before submitting a maintenance request.
            <a href="<?= e(url('customer/properties')) ?>" style="font-weight:700; margin-left:0.5rem;">Add Property Now →</a>
        </div>
    <?php else: ?>
        <form method="post" action="<?= e(url('customer/requests/store')) ?>" novalidate data-validate-form id="create-request-form">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="req-property">Select Property</label>
                <select id="req-property" name="property_id" class="form-control <?= !empty($errors['property_id']) ? 'is-invalid' : '' ?>" required>
                    <option value="">Choose a registered property...</option>
                    <?php foreach ($properties as $prop): ?>
                        <option value="<?= (int) $prop['id'] ?>" <?= (string) ($old['property_id'] ?? '') === (string) $prop['id'] ? 'selected' : '' ?>>
                            <?= e($prop['label']) ?> — <?= e($prop['city']) ?> (<?= e($prop['address']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['property_id'])): ?>
                    <div class="field-error"><?= e($errors['property_id']) ?></div>
                <?php endif; ?>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="req-category">Service Category</label>
                    <select id="req-category" name="category_id" class="form-control <?= !empty($errors['category_id']) ? 'is-invalid' : '' ?>" required>
                        <option value="">Choose category...</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>" <?= (string) ($old['category_id'] ?? '') === (string) $cat['id'] ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['category_id'])): ?>
                        <div class="field-error"><?= e($errors['category_id']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="req-service">Specific Service</label>
                    <select id="req-service" name="service_id" class="form-control <?= !empty($errors['service_id']) ? 'is-invalid' : '' ?>" required>
                        <option value="">Choose service...</option>
                        <?php foreach ($services as $svc): ?>
                            <option value="<?= (int) $svc['id'] ?>"
                                    data-category="<?= (int) $svc['category_id'] ?>"
                                    data-price="<?= e(format_currency($svc['base_price'])) ?>"
                                    data-duration="<?= (int) $svc['estimated_duration_min'] ?>"
                                    <?= (string) ($old['service_id'] ?? '') === (string) $svc['id'] ? 'selected' : '' ?>>
                                <?= e($svc['name']) ?> (from <?= e(format_currency($svc['base_price'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['service_id'])): ?>
                        <div class="field-error"><?= e($errors['service_id']) ?></div>
                    <?php endif; ?>
                    <div id="service-preview" class="muted text-sm" style="margin-top:0.35rem;"></div>
                </div>
            </div>

            <div class="form-group">
                <label for="req-desc">Describe the Problem</label>
                <textarea id="req-desc" name="description" rows="4" class="form-control <?= !empty($errors['description']) ? 'is-invalid' : '' ?>"
                          required minlength="10" placeholder="Explain the issue clearly (location in the property, symptoms, urgency)..."><?= e($old['description'] ?? '') ?></textarea>
                <?php if (!empty($errors['description'])): ?>
                    <div class="field-error"><?= e($errors['description']) ?></div>
                <?php endif; ?>
            </div>

            <div class="grid-3">
                <div class="form-group">
                    <label for="req-priority">Priority</label>
                    <select id="req-priority" name="priority" class="form-control <?= !empty($errors['priority']) ? 'is-invalid' : '' ?>" required>
                        <?php foreach (['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'] as $k => $lbl): ?>
                            <option value="<?= e($k) ?>" <?= ($old['priority'] ?? 'normal') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['priority'])): ?>
                        <div class="field-error"><?= e($errors['priority']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="req-date">Preferred Intervention Date</label>
                    <input id="req-date" name="preferred_date" type="date" min="<?= e(date('Y-m-d')) ?>"
                           class="form-control <?= !empty($errors['preferred_date']) ? 'is-invalid' : '' ?>"
                           value="<?= e($old['preferred_date'] ?? date('Y-m-d', strtotime('+1 day'))) ?>" required>
                    <?php if (!empty($errors['preferred_date'])): ?>
                        <div class="field-error"><?= e($errors['preferred_date']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="req-period">Preferred Time Period</label>
                    <select id="req-period" name="preferred_period" class="form-control <?= !empty($errors['preferred_period']) ? 'is-invalid' : '' ?>" required>
                        <option value="morning" <?= ($old['preferred_period'] ?? 'morning') === 'morning' ? 'selected' : '' ?>>Morning (08:30 – 12:30)</option>
                        <option value="afternoon" <?= ($old['preferred_period'] ?? '') === 'afternoon' ? 'selected' : '' ?>>Afternoon (13:30 – 17:30)</option>
                    </select>
                    <?php if (!empty($errors['preferred_period'])): ?>
                        <div class="field-error"><?= e($errors['preferred_period']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="req-notes">Additional Information (Optional)</label>
                <textarea id="req-notes" name="additional_notes" rows="2" class="form-control"
                          placeholder="Any access instructions, brand/model of equipment, or contact preference..."><?= e($old['additional_notes'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn-teal">Submit Maintenance Request</button>
        </form>
    <?php endif; ?>
</section>
