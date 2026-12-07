<div style="margin-bottom: 1rem;">
    <a class="btn btn-outline btn-sm" href="<?= e(url('customer/requests')) ?>">← Back to My Requests</a>
</div>

<div class="grid-2" style="align-items:start;">
    <section class="panel">
        <div class="panel-header">
            <h2>Request <?= e($req['reference_code']) ?></h2>
            <span class="badge <?= e(status_badge_class($req['status'])) ?>"><?= e(status_label($req['status'])) ?></span>
        </div>

        <dl style="display:grid; grid-template-columns: 150px 1fr; gap:0.5rem 1rem; margin:0 0 1rem;">
            <dt class="muted">Service</dt>
            <dd style="margin:0;"><strong><?= e($req['service_name']) ?></strong> (<?= e($req['category_name']) ?>)</dd>

            <dt class="muted">Property</dt>
            <dd style="margin:0;"><?= e($req['property_label']) ?> — <?= e($req['property_address']) ?>, <?= e($req['property_city']) ?></dd>

            <dt class="muted">Priority</dt>
            <dd style="margin:0;"><span class="badge <?= e(priority_badge_class($req['priority'])) ?>"><?= e(ucfirst($req['priority'])) ?></span></dd>

            <dt class="muted">Preferred Slot</dt>
            <dd style="margin:0;"><?= e(format_date($req['preferred_date'])) ?> (<?= e(ucfirst($req['preferred_period'])) ?>)</dd>

            <dt class="muted">Estimated Cost</dt>
            <dd style="margin:0;"><?= $req['estimated_cost'] !== null ? e(format_currency($req['estimated_cost'])) : 'Pending quotation (catalog starts at ' . e(format_currency($req['base_price'])) . ')' ?></dd>

            <dt class="muted">Final Cost</dt>
            <dd style="margin:0;"><strong><?= e(format_currency($req['final_cost'])) ?></strong></dd>
        </dl>

        <div style="border-top:1px solid var(--border); padding-top:0.85rem;">
            <h3 style="font-size:0.95rem; margin:0 0 0.35rem;">Problem Description</h3>
            <p style="margin:0 0 0.75rem;"><?= nl2br(e($req['description'])) ?></p>
            <?php if (!empty($req['additional_notes'])): ?>
                <p class="muted text-sm" style="margin:0;"><strong>Additional Notes:</strong> <?= e($req['additional_notes']) ?></p>
            <?php endif; ?>
        </div>

        <?php if (in_array($req['status'], ['pending', 'under_review', 'assigned'], true)): ?>
            <div style="margin-top:1.25rem; padding-top:1rem; border-top:1px solid var(--border);">
                <form method="post" action="<?= e(url('customer/requests/cancel')) ?>" data-confirm="Are you sure you want to cancel this maintenance request?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="request_id" value="<?= (int) $req['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Cancel Request</button>
                </form>
            </div>
        <?php endif; ?>
    </section>

    <div>
        <section class="panel">
            <div class="panel-header">
                <h2>Assigned Technician &amp; Appointments</h2>
            </div>

            <?php if (empty($req['technician_name'])): ?>
                <p class="muted">A qualified technician has not been assigned yet. Our coordinator is reviewing your request.</p>
            <?php else: ?>
                <div style="margin-bottom:1rem;">
                    <strong><?= e($req['technician_name']) ?></strong>
                    <span class="badge badge-info" style="margin-left:0.4rem;"><?= e($req['technician_specialty']) ?></span>
                    <div class="muted text-sm" style="margin-top:0.25rem;">Phone: <?= e($req['technician_phone']) ?></div>
                </div>
            <?php endif; ?>

            <?php if (!empty($appointments)): ?>
                <?php foreach ($appointments as $appt): ?>
                    <div class="card" style="padding:0.95rem; margin-bottom:0.75rem;">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <strong><?= e(format_date($appt['scheduled_date'])) ?> • <?= e(format_time($appt['start_time'])) ?>–<?= e(format_time($appt['end_time'])) ?></strong>
                            <span class="badge <?= e(status_badge_class($appt['status'])) ?>"><?= e(status_label($appt['status'])) ?></span>
                        </div>
                        <?php if (!empty($appt['notes'])): ?>
                            <p class="muted text-sm" style="margin:0.45rem 0 0;"><?= e($appt['notes']) ?></p>
                        <?php endif; ?>
                        <?php if (in_array($appt['status'], ['proposed', 'reschedule_requested'], true)): ?>
                            <div style="margin-top:0.75rem; display:flex; gap:0.5rem; flex-wrap:wrap;">
                                <form method="post" action="<?= e(url('customer/appointments/confirm')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="appointment_id" value="<?= (int) $appt['id'] ?>">
                                    <button type="submit" class="btn btn-teal btn-sm">Confirm Appointment</button>
                                </form>
                                <a class="btn btn-outline btn-sm" href="<?= e(url('customer/appointments')) ?>">Request Another Date</a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <?php if (!empty($req['work_performed'])): ?>
            <section class="panel">
                <div class="panel-header">
                    <h2>Intervention Report</h2>
                    <span class="badge badge-success">Completed <?= e(format_date($req['completion_date'])) ?></span>
                </div>
                <p style="margin:0 0 0.65rem;"><strong>Work Performed:</strong><br><?= nl2br(e($req['work_performed'])) ?></p>
                <?php if (!empty($req['materials_used'])): ?>
                    <p style="margin:0 0 0.65rem;"><strong>Materials Used:</strong> <?= e($req['materials_used']) ?></p>
                <?php endif; ?>
                <?php if (!empty($req['observations'])): ?>
                    <p class="muted text-sm" style="margin:0 0 0.65rem;"><strong>Observations:</strong> <?= e($req['observations']) ?></p>
                <?php endif; ?>
                <p style="margin:0;"><strong>Final Cost:</strong> <?= e(format_currency($req['report_final_cost'])) ?></p>
            </section>
        <?php endif; ?>

        <?php if ($req['status'] === 'completed' && !empty($req['assigned_technician_id'])): ?>
            <section class="panel">
                <div class="panel-header">
                    <h2>Customer Review</h2>
                </div>
                <?php if (!empty($req['review_rating'])): ?>
                    <p style="margin:0 0 0.4rem;">
                        <strong>Your Rating:</strong>
                        <span class="badge badge-success"><?= str_repeat('★', (int) $req['review_rating']) ?><?= str_repeat('☆', 5 - (int) $req['review_rating']) ?></span>
                    </p>
                    <p style="margin:0;">"<?= e($req['review_comment']) ?>"</p>
                <?php else: ?>
                    <form method="post" action="<?= e(url('customer/reviews/store')) ?>" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="request_id" value="<?= (int) $req['id'] ?>">

                        <div class="form-group">
                            <label for="rev-rating">Rating (1 to 5 Stars)</label>
                            <select id="rev-rating" name="rating" class="form-control <?= !empty($errors['rating']) ? 'is-invalid' : '' ?>" required>
                                <option value="5">5 — Excellent</option>
                                <option value="4">4 — Very Good</option>
                                <option value="3">3 — Satisfactory</option>
                                <option value="2">2 — Needs Improvement</option>
                                <option value="1">1 — Poor</option>
                            </select>
                            <?php if (!empty($errors['rating'])): ?>
                                <div class="field-error"><?= e($errors['rating']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="rev-comment">Your Feedback</label>
                            <textarea id="rev-comment" name="comment" rows="3" class="form-control <?= !empty($errors['comment']) ? 'is-invalid' : '' ?>"
                                      required minlength="5" placeholder="Share your experience with the technician and work quality..."></textarea>
                            <?php if (!empty($errors['comment'])): ?>
                                <div class="field-error"><?= e($errors['comment']) ?></div>
                            <?php endif; ?>
                        </div>

                        <button type="submit" class="btn btn-teal">Submit Review</button>
                    </form>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
</div>
