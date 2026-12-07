<section class="panel">
    <div class="panel-header">
        <h2>My Scheduled Appointments</h2>
    </div>

    <?php if (empty($appointments)): ?>
        <div class="empty-state">
            <p>You do not have any scheduled appointments yet.</p>
            <a class="btn btn-teal" href="<?= e(url('customer/create-request')) ?>">Request a Service</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date &amp; Time</th>
                        <th>Request</th>
                        <th>Property</th>
                        <th>Technician</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $appt): ?>
                        <tr>
                            <td>
                                <strong><?= e(format_date($appt['scheduled_date'])) ?></strong><br>
                                <span class="muted text-sm"><?= e(format_time($appt['start_time'])) ?>–<?= e(format_time($appt['end_time'])) ?> (<?= e(ucfirst($appt['time_period'])) ?>)</span>
                            </td>
                            <td>
                                <a href="<?= e(url('customer/request-detail', ['id' => $appt['request_id']])) ?>">
                                    <strong><?= e($appt['reference_code']) ?></strong>
                                </a><br>
                                <span class="muted text-sm"><?= e($appt['service_name']) ?></span>
                            </td>
                            <td><?= e($appt['property_label']) ?> <span class="muted text-sm">(<?= e($appt['property_city']) ?>)</span></td>
                            <td>
                                <?= e($appt['technician_name']) ?><br>
                                <span class="muted text-sm"><?= e($appt['technician_phone']) ?></span>
                            </td>
                            <td><span class="badge <?= e(status_badge_class($appt['status'])) ?>"><?= e(status_label($appt['status'])) ?></span></td>
                            <td>
                                <?php if (in_array($appt['status'], ['proposed', 'reschedule_requested'], true)): ?>
                                    <div style="display:grid; gap:0.45rem; min-width:220px;">
                                        <form method="post" action="<?= e(url('customer/appointments/confirm')) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="appointment_id" value="<?= (int) $appt['id'] ?>">
                                            <button type="submit" class="btn btn-teal btn-sm" style="width:100%;">Confirm Slot</button>
                                        </form>
                                        <form method="post" action="<?= e(url('customer/appointments/reschedule')) ?>" style="display:flex; gap:0.35rem;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="appointment_id" value="<?= (int) $appt['id'] ?>">
                                            <input type="text" name="reschedule_note" class="form-control" style="padding:0.3rem 0.5rem; font-size:0.82rem;"
                                                   placeholder="Preferred date/time..." required minlength="5" aria-label="Preferred reschedule note">
                                            <button type="submit" class="btn btn-outline btn-sm">Reschedule</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span class="muted text-sm">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
