<div style="margin-bottom: 1rem;">
    <a class="btn btn-outline btn-sm" href="<?= e(url('technician/assignments')) ?>">← Back to Assignments</a>
</div>

<div class="grid-2" style="align-items:start;">
    <section class="panel">
        <div class="panel-header">
            <h2>Intervention <?= e($req['reference_code']) ?></h2>
            <span class="badge <?= e(status_badge_class($req['status'])) ?>"><?= e(status_label($req['status'])) ?></span>
        </div>

        <dl style="display:grid; grid-template-columns:140px 1fr; gap:0.5rem 1rem; margin:0 0 1rem;">
            <dt class="muted">Service</dt>
            <dd style="margin:0;"><strong><?= e($req['service_name']) ?></strong> (~<?= (int) $req['estimated_duration_min'] ?> min)</dd>

            <dt class="muted">Customer</dt>
            <dd style="margin:0;"><strong><?= e($req['customer_name']) ?></strong> • <?= e($req['customer_phone']) ?></dd>

            <dt class="muted">Property</dt>
            <dd style="margin:0;">
                <?= e($req['property_label']) ?> (<?= e(ucfirst($req['property_type'])) ?>)<br>
                <?= e($req['property_address']) ?>, <strong><?= e($req['property_city']) ?></strong>
            </dd>

            <?php if (!empty($req['property_notes'])): ?>
                <dt class="muted">Access Notes</dt>
                <dd style="margin:0;"><?= e($req['property_notes']) ?></dd>
            <?php endif; ?>

            <dt class="muted">Priority</dt>
            <dd style="margin:0;"><span class="badge <?= e(priority_badge_class($req['priority'])) ?>"><?= e(ucfirst($req['priority'])) ?></span></dd>

            <dt class="muted">Quoted Price</dt>
            <dd style="margin:0;"><?= e(format_currency($req['estimated_cost'] ?? $req['base_price'])) ?></dd>
        </dl>

        <div style="border-top:1px solid var(--border); padding-top:0.85rem; margin-bottom:1rem;">
            <h3 style="font-size:0.95rem; margin:0 0 0.35rem;">Reported Problem</h3>
            <p style="margin:0;"><?= nl2br(e($req['description'])) ?></p>
            <?php if (!empty($req['additional_notes'])): ?>
                <p class="muted text-sm" style="margin:0.5rem 0 0;"><strong>Customer Notes:</strong> <?= e($req['additional_notes']) ?></p>
            <?php endif; ?>
        </div>

        <?php if (!empty($appointments)): ?>
            <div style="border-top:1px solid var(--border); padding-top:0.85rem; margin-bottom:1rem;">
                <h3 style="font-size:0.95rem; margin:0 0 0.5rem;">Appointment Schedule</h3>
                <?php foreach ($appointments as $appt): ?>
                    <div class="text-sm" style="margin-bottom:0.35rem;">
                        <strong><?= e(format_date($appt['scheduled_date'])) ?></strong>
                        (<?= e(format_time($appt['start_time'])) ?>–<?= e(format_time($appt['end_time'])) ?>)
                        — <span class="badge <?= e(status_badge_class($appt['status'])) ?>"><?= e(status_label($appt['status'])) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div style="display:flex; gap:0.65rem; flex-wrap:wrap; border-top:1px solid var(--border); padding-top:1rem;">
            <?php if ($req['status'] === 'assigned'): ?>
                <form method="post" action="<?= e(url('technician/assignments/status')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="request_id" value="<?= (int) $req['id'] ?>">
                    <input type="hidden" name="action" value="accept">
                    <button type="submit" class="btn btn-teal">Accept Assignment</button>
                </form>
                <form method="post" action="<?= e(url('technician/assignments/status')) ?>" data-confirm="Decline this assignment and return it to admin?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="request_id" value="<?= (int) $req['id'] ?>">
                    <input type="hidden" name="action" value="reject">
                    <button type="submit" class="btn btn-danger">Decline Assignment</button>
                </form>
            <?php elseif ($req['status'] === 'confirmed'): ?>
                <form method="post" action="<?= e(url('technician/assignments/status')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="request_id" value="<?= (int) $req['id'] ?>">
                    <input type="hidden" name="action" value="start">
                    <button type="submit" class="btn btn-primary">Mark In Progress</button>
                </form>
            <?php endif; ?>
        </div>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2>Intervention Completion Report</h2>
            <?php if ($req['status'] === 'completed'): ?>
                <span class="badge badge-success">Submitted</span>
            <?php endif; ?>
        </div>

        <?php if (!in_array($req['status'], ['confirmed', 'in_progress', 'completed'], true)): ?>
            <div class="alert alert-info">Accept this assignment first to unlock the completion report form.</div>
        <?php else: ?>
            <form method="post" action="<?= e(url('technician/assignments/report')) ?>" novalidate data-validate-form>
                <?= csrf_field() ?>
                <input type="hidden" name="request_id" value="<?= (int) $req['id'] ?>">

                <div class="form-group">
                    <label for="rep-work">Description of Work Performed</label>
                    <textarea id="rep-work" name="work_performed" rows="4" class="form-control <?= !empty($errors['work_performed']) ? 'is-invalid' : '' ?>"
                              required minlength="10" placeholder="Detail the repair, diagnostics, and verification tests..."><?= e($_POST['work_performed'] ?? $req['work_performed'] ?? '') ?></textarea>
                    <?php if (!empty($errors['work_performed'])): ?>
                        <div class="field-error"><?= e($errors['work_performed']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="rep-materials">Materials / Parts Used (Optional)</label>
                    <textarea id="rep-materials" name="materials_used" rows="2" class="form-control"
                              placeholder="List replacement parts, consumables, or additional services..."><?= e($_POST['materials_used'] ?? $req['materials_used'] ?? '') ?></textarea>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="rep-cost">Final Cost (TND)</label>
                        <input id="rep-cost" name="final_cost" type="number" step="0.01" min="0"
                               class="form-control <?= !empty($errors['final_cost']) ? 'is-invalid' : '' ?>"
                               value="<?= e($_POST['final_cost'] ?? $req['report_final_cost'] ?? $req['estimated_cost'] ?? $req['base_price']) ?>" required>
                        <?php if (!empty($errors['final_cost'])): ?>
                            <div class="field-error"><?= e($errors['final_cost']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="rep-date">Completion Date</label>
                        <input id="rep-date" name="completion_date" type="date"
                               class="form-control <?= !empty($errors['completion_date']) ? 'is-invalid' : '' ?>"
                               value="<?= e($_POST['completion_date'] ?? $req['completion_date'] ?? date('Y-m-d')) ?>" required>
                        <?php if (!empty($errors['completion_date'])): ?>
                            <div class="field-error"><?= e($errors['completion_date']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="rep-obs">Additional Observations / Preventive Advice</label>
                    <textarea id="rep-obs" name="observations" rows="2" class="form-control"
                              placeholder="Follow-up recommendations for the homeowner..."><?= e($_POST['observations'] ?? $req['observations'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-teal">
                    <?= $req['status'] === 'completed' ? 'Update Intervention Report' : 'Submit Report & Complete Job' ?>
                </button>
            </form>
        <?php endif; ?>
    </section>
</div>
