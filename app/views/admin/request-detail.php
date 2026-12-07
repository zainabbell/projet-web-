<div style="margin-bottom: 1rem; display:flex; justify-content:space-between; flex-wrap:wrap; gap:0.5rem;">
    <a class="btn btn-outline btn-sm" href="<?= e(url('admin/requests')) ?>">← Back to Requests</a>
    <a class="btn btn-teal btn-sm" href="<?= e(url('admin/matching', ['id' => $req['id']])) ?>">Open Technician Matching &amp; Scheduling</a>
</div>

<div class="grid-2" style="align-items:start;">
    <section class="panel">
        <div class="panel-header">
            <h2>Request <?= e($req['reference_code']) ?></h2>
            <span class="badge <?= e(status_badge_class($req['status'])) ?>"><?= e(status_label($req['status'])) ?></span>
        </div>

        <dl style="display:grid; grid-template-columns: 150px 1fr; gap:0.5rem 1rem; margin:0 0 1rem;">
            <dt class="muted">Customer</dt>
            <dd style="margin:0;"><strong><?= e($req['customer_name']) ?></strong> (<?= e($req['customer_phone']) ?>)</dd>

            <dt class="muted">Property</dt>
            <dd style="margin:0;"><?= e($req['property_label']) ?> — <?= e($req['property_address']) ?>, <strong><?= e($req['property_city']) ?></strong></dd>

            <dt class="muted">Service</dt>
            <dd style="margin:0;"><strong><?= e($req['service_name']) ?></strong> (<?= e($req['category_name']) ?>, ~<?= (int) $req['estimated_duration_min'] ?> min)</dd>

            <dt class="muted">Priority</dt>
            <dd style="margin:0;"><span class="badge <?= e(priority_badge_class($req['priority'])) ?>"><?= e(ucfirst($req['priority'])) ?></span></dd>

            <dt class="muted">Preferred Slot</dt>
            <dd style="margin:0;"><?= e(format_date($req['preferred_date'])) ?> (<?= e(ucfirst($req['preferred_period'])) ?>)</dd>

            <dt class="muted">Assigned Tech</dt>
            <dd style="margin:0;"><?= e($req['technician_name'] ?: 'Not yet assigned') ?></dd>
        </dl>

        <div style="border-top:1px solid var(--border); padding-top:0.85rem;">
            <h3 style="font-size:0.95rem; margin:0 0 0.35rem;">Customer Problem Description</h3>
            <p style="margin:0;"><?= nl2br(e($req['description'])) ?></p>
            <?php if (!empty($req['additional_notes'])): ?>
                <p class="muted text-sm" style="margin:0.5rem 0 0;"><strong>Notes:</strong> <?= e($req['additional_notes']) ?></p>
            <?php endif; ?>
        </div>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2>Triage, Status &amp; Quotation</h2>
        </div>

        <form method="post" action="<?= e(url('admin/requests/update')) ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="request_id" value="<?= (int) $req['id'] ?>">

            <div class="form-group">
                <label for="adm-status">Request Status</label>
                <select id="adm-status" name="status" class="form-control">
                    <?php foreach (request_statuses() as $k => $lbl): ?>
                        <option value="<?= e($k) ?>" <?= $req['status'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="adm-est">Estimated Quotation (TND)</label>
                    <input id="adm-est" name="estimated_cost" type="number" step="0.01" min="0"
                           class="form-control <?= !empty($errors['estimated_cost']) ? 'is-invalid' : '' ?>"
                           value="<?= e($req['estimated_cost'] ?? $req['base_price']) ?>">
                    <?php if (!empty($errors['estimated_cost'])): ?><div class="field-error"><?= e($errors['estimated_cost']) ?></div><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="adm-fin">Final Cost (TND)</label>
                    <input id="adm-fin" name="final_cost" type="number" step="0.01" min="0"
                           class="form-control <?= !empty($errors['final_cost']) ? 'is-invalid' : '' ?>"
                           value="<?= e($req['final_cost'] ?? '') ?>">
                    <?php if (!empty($errors['final_cost'])): ?><div class="field-error"><?= e($errors['final_cost']) ?></div><?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="adm-notes">Internal Admin Notes</label>
                <textarea id="adm-notes" name="admin_notes" rows="3" class="form-control"><?= e($req['admin_notes'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Save Status &amp; Quotation</button>
        </form>
    </section>
</div>

<div class="grid-2">
    <section class="panel">
        <div class="panel-header">
            <h2>Scheduled Appointments (<?= count($appointments) ?>)</h2>
        </div>
        <?php if (empty($appointments)): ?>
            <p class="muted">No appointments yet. Use Technician Matching to book a conflict-free slot.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Date &amp; Time</th><th>Technician</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $a): ?>
                            <tr>
                                <td><?= e(format_date($a['scheduled_date'])) ?> (<?= e(format_time($a['start_time'])) ?>–<?= e(format_time($a['end_time'])) ?>)</td>
                                <td><?= e($a['technician_name']) ?></td>
                                <td><span class="badge <?= e(status_badge_class($a['status'])) ?>"><?= e(status_label($a['status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2>Intervention Report &amp; Customer Review</h2>
        </div>
        <?php if (!empty($req['work_performed'])): ?>
            <p><strong>Work Performed:</strong> <?= nl2br(e($req['work_performed'])) ?></p>
            <p class="text-sm"><strong>Materials:</strong> <?= e($req['materials_used'] ?: 'None') ?></p>
            <p class="text-sm"><strong>Final Cost:</strong> <?= e(format_currency($req['report_final_cost'])) ?> (<?= e(format_date($req['completion_date'])) ?>)</p>
        <?php else: ?>
            <p class="muted">No intervention report submitted yet.</p>
        <?php endif; ?>

        <?php if (!empty($req['review_rating'])): ?>
            <div style="border-top:1px solid var(--border); padding-top:0.75rem; margin-top:0.75rem;">
                <strong>Customer Review:</strong> <?= str_repeat('★', (int) $req['review_rating']) ?> — "<?= e($req['review_comment']) ?>"
            </div>
        <?php endif; ?>
    </section>
</div>
