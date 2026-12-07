<div class="grid-2" style="align-items:start;">
    <section class="panel">
        <div class="panel-header">
            <h2>Create Preventive Maintenance Plan</h2>
        </div>

        <?php if (empty($properties)): ?>
            <div class="alert alert-warning">Add a property first to set up recurring maintenance reminders.</div>
        <?php else: ?>
            <form method="post" action="<?= e(url('customer/maintenance-plans/store')) ?>" novalidate>
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="mp-title">Plan Title</label>
                    <input id="mp-title" name="title" type="text" class="form-control <?= !empty($errors['title']) ? 'is-invalid' : '' ?>"
                           value="<?= e($old['title'] ?? '') ?>" required placeholder="e.g., Semi-Annual AC Filter & Gas Check">
                    <?php if (!empty($errors['title'])): ?>
                        <div class="field-error"><?= e($errors['title']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="mp-prop">Property</label>
                    <select id="mp-prop" name="property_id" class="form-control <?= !empty($errors['property_id']) ? 'is-invalid' : '' ?>" required>
                        <option value="">Select property...</option>
                        <?php foreach ($properties as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= (string) ($old['property_id'] ?? '') === (string) $p['id'] ? 'selected' : '' ?>>
                                <?= e($p['label']) ?> (<?= e($p['city']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['property_id'])): ?>
                        <div class="field-error"><?= e($errors['property_id']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="mp-service">Service Type</label>
                    <select id="mp-service" name="service_id" class="form-control <?= !empty($errors['service_id']) ? 'is-invalid' : '' ?>" required>
                        <option value="">Select service...</option>
                        <?php foreach ($services as $s): ?>
                            <option value="<?= (int) $s['id'] ?>" <?= (string) ($old['service_id'] ?? '') === (string) $s['id'] ? 'selected' : '' ?>>
                                <?= e($s['category_name']) ?> — <?= e($s['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['service_id'])): ?>
                        <div class="field-error"><?= e($errors['service_id']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="mp-interval">Interval (Months)</label>
                        <select id="mp-interval" name="interval_months" class="form-control">
                            <?php foreach ([3 => 'Every 3 months', 6 => 'Every 6 months', 12 => 'Every 12 months', 24 => 'Every 24 months'] as $m => $lbl): ?>
                                <option value="<?= $m ?>" <?= (int) ($old['interval_months'] ?? 6) === $m ? 'selected' : '' ?>><?= e($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="mp-last">Last Performed Date</label>
                        <input id="mp-last" name="last_done_date" type="date" class="form-control <?= !empty($errors['last_done_date']) ? 'is-invalid' : '' ?>"
                               value="<?= e($old['last_done_date'] ?? date('Y-m-d')) ?>" required>
                        <?php if (!empty($errors['last_done_date'])): ?>
                            <div class="field-error"><?= e($errors['last_done_date']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="mp-notes">Notes (Optional)</label>
                    <textarea id="mp-notes" name="notes" rows="2" class="form-control"><?= e($old['notes'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-teal">Save Preventive Plan</button>
            </form>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2>Scheduled Maintenance Plans</h2>
        </div>

        <?php if (empty($plans)): ?>
            <div class="empty-state">
                <p>No preventive maintenance plans yet. Create recurring reminders for AC, plumbing, or annual home inspections.</p>
            </div>
        <?php else: ?>
            <div style="display:grid; gap:0.9rem;">
                <?php $today = date('Y-m-d'); ?>
                <?php foreach ($plans as $plan): ?>
                    <?php
                    $isOverdue = $plan['status'] === 'active' && $plan['next_due_date'] < $today;
                    $isDueSoon = $plan['status'] === 'active' && !$isOverdue && $plan['next_due_date'] <= date('Y-m-d', strtotime('+30 days'));
                    ?>
                    <article class="card" style="padding:1rem;">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.5rem;">
                            <div>
                                <h3 style="margin:0 0 0.25rem;"><?= e($plan['title']) ?></h3>
                                <div class="muted text-sm"><?= e($plan['property_label']) ?> • <?= e($plan['service_name']) ?></div>
                            </div>
                            <?php if ($plan['status'] === 'paused'): ?>
                                <span class="badge badge-neutral">Paused</span>
                            <?php elseif ($isOverdue): ?>
                                <span class="badge badge-danger">Overdue</span>
                            <?php elseif ($isDueSoon): ?>
                                <span class="badge badge-warning">Due Soon</span>
                            <?php else: ?>
                                <span class="badge badge-success">On Track</span>
                            <?php endif; ?>
                        </div>

                        <div class="text-sm" style="margin:0.65rem 0;">
                            Every <strong><?= (int) $plan['interval_months'] ?> months</strong> •
                            Last done: <?= e(format_date($plan['last_done_date'])) ?> •
                            <strong>Next due: <?= e(format_date($plan['next_due_date'])) ?></strong>
                        </div>

                        <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                            <a class="btn btn-teal btn-sm" href="<?= e(url('customer/create-request', ['property_id' => $plan['property_id'], 'service_id' => $plan['service_id']])) ?>">
                                Book Service Now
                            </a>
                            <form method="post" action="<?= e(url('customer/maintenance-plans/complete')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="plan_id" value="<?= (int) $plan['id'] ?>">
                                <button type="submit" class="btn btn-outline btn-sm">Mark Cycle Done Today</button>
                            </form>
                            <form method="post" action="<?= e(url('customer/maintenance-plans/delete')) ?>" data-confirm="Remove this maintenance plan?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="plan_id" value="<?= (int) $plan['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
