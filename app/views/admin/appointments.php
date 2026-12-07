<section class="panel">
    <div class="panel-header">
        <h2>Check Technician Schedule Availability (Fetch)</h2>
    </div>
    <div class="filter-bar" style="margin-bottom:0.5rem;">
        <div class="form-group" style="margin-bottom:0; min-width:220px;">
            <label for="sched-check-tech">Technician</label>
            <select id="sched-check-tech" class="form-control">
                <?php foreach ($technicians as $t): ?>
                    <option value="<?= (int) $t['id'] ?>"><?= e($t['full_name']) ?> (<?= e($t['primary_city']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin-bottom:0;">
            <label for="sched-check-date">Date</label>
            <input id="sched-check-date" type="date" class="form-control" value="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>">
        </div>
        <button type="button" class="btn btn-primary" id="sched-check-btn">Inspect Slots</button>
    </div>
    <div id="sched-check-output" class="slot-grid"></div>
</section>

<section class="panel">
    <div class="panel-header">
        <h2>All Scheduled Appointments (<?= count($appointments) ?>)</h2>
    </div>

    <?php if (empty($appointments)): ?>
        <div class="empty-state"><p>No appointments scheduled yet.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date &amp; Window</th>
                        <th>Request</th>
                        <th>Customer &amp; City</th>
                        <th>Technician</th>
                        <th>Status</th>
                        <th>Manage (Conflict-Checked)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $a): ?>
                        <tr>
                            <td>
                                <strong><?= e(format_date($a['scheduled_date'])) ?></strong><br>
                                <span class="muted text-sm"><?= e(format_time($a['start_time'])) ?>–<?= e(format_time($a['end_time'])) ?></span>
                            </td>
                            <td>
                                <a href="<?= e(url('admin/request-detail', ['id' => $a['request_id']])) ?>"><strong><?= e($a['reference_code']) ?></strong></a><br>
                                <span class="muted text-sm"><?= e($a['service_name']) ?></span>
                            </td>
                            <td>
                                <?= e($a['customer_name']) ?><br>
                                <span class="muted text-sm"><?= e($a['property_city']) ?></span>
                            </td>
                            <td><?= e($a['technician_name']) ?></td>
                            <td><span class="badge <?= e(status_badge_class($a['status'])) ?>"><?= e(status_label($a['status'])) ?></span></td>
                            <td>
                                <?php if (!in_array($a['status'], ['completed', 'cancelled'], true)): ?>
                                    <div style="display:grid; gap:0.4rem;">
                                        <div style="display:flex; gap:0.35rem; flex-wrap:wrap;">
                                            <?php if ($a['status'] !== 'confirmed'): ?>
                                                <form method="post" action="<?= e(url('admin/appointments/update')) ?>">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="appointment_id" value="<?= (int) $a['id'] ?>">
                                                    <input type="hidden" name="action" value="confirm">
                                                    <button type="submit" class="btn btn-teal btn-sm">Confirm</button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="post" action="<?= e(url('admin/appointments/update')) ?>" data-confirm="Cancel this appointment?">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="appointment_id" value="<?= (int) $a['id'] ?>">
                                                <input type="hidden" name="action" value="cancel">
                                                <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                                            </form>
                                        </div>
                                        <form method="post" action="<?= e(url('admin/appointments/update')) ?>" style="display:flex; gap:0.3rem; flex-wrap:wrap;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="appointment_id" value="<?= (int) $a['id'] ?>">
                                            <input type="hidden" name="action" value="reschedule">
                                            <input type="date" name="scheduled_date" min="<?= e(date('Y-m-d')) ?>" value="<?= e($a['scheduled_date']) ?>"
                                                   class="form-control" style="padding:0.25rem 0.4rem; font-size:0.8rem; width:auto;" aria-label="New date">
                                            <select name="time_period" class="form-control" style="padding:0.25rem 0.4rem; font-size:0.8rem; width:auto;" aria-label="New period">
                                                <option value="morning" <?= $a['time_period'] === 'morning' ? 'selected' : '' ?>>Morning</option>
                                                <option value="afternoon" <?= $a['time_period'] === 'afternoon' ? 'selected' : '' ?>>Afternoon</option>
                                            </select>
                                            <button type="submit" class="btn btn-outline btn-sm">Move</button>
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
