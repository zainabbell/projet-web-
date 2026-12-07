<section class="kpi-grid" aria-label="Technician Summary Statistics">
    <div class="kpi-card">
        <div class="kpi-label">Total Assigned</div>
        <div class="kpi-value"><?= (int) ($stats['total_assigned'] ?? 0) ?></div>
    </div>
    <div class="kpi-card kpi-amber">
        <div class="kpi-label">Pending Acceptance</div>
        <div class="kpi-value"><?= (int) ($stats['pending_acceptance'] ?? 0) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Confirmed</div>
        <div class="kpi-value"><?= (int) ($stats['confirmed_jobs'] ?? 0) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">In Progress</div>
        <div class="kpi-value"><?= (int) ($stats['in_progress_jobs'] ?? 0) ?></div>
    </div>
    <div class="kpi-card kpi-teal">
        <div class="kpi-label">Completed</div>
        <div class="kpi-value"><?= (int) ($stats['completed_jobs'] ?? 0) ?></div>
    </div>
</section>

<div class="panel" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>
        <strong>Availability Status:</strong>
        <span class="badge <?= e(status_badge_class($technician['availability_status'])) ?>" style="margin-left:0.4rem;">
            <?= e(status_label($technician['availability_status'])) ?>
        </span>
        <span class="muted text-sm" style="margin-left:0.75rem;">
            Primary City: <strong><?= e($technician['primary_city']) ?></strong> • Max <?= (int) $technician['max_daily_jobs'] ?> jobs/day
        </span>
    </div>
    <a class="btn btn-outline btn-sm" href="<?= e(url('technician/availability')) ?>">Update Availability</a>
</div>

<div class="grid-2">
    <section class="panel">
        <div class="panel-header">
            <h2>Upcoming Scheduled Visits</h2>
            <a class="btn btn-outline btn-sm" href="<?= e(url('technician/schedule')) ?>">Full Schedule</a>
        </div>

        <?php if (empty($upcoming)): ?>
            <div class="empty-state"><p>No upcoming appointments scheduled.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date &amp; Time</th>
                            <th>Client &amp; City</th>
                            <th>Service</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($upcoming as $appt): ?>
                            <tr>
                                <td>
                                    <strong><?= e(format_date($appt['scheduled_date'])) ?></strong><br>
                                    <span class="muted text-sm"><?= e(format_time($appt['start_time'])) ?>–<?= e(format_time($appt['end_time'])) ?></span>
                                </td>
                                <td>
                                    <strong><?= e($appt['customer_name']) ?></strong><br>
                                    <span class="muted text-sm"><?= e($appt['property_city']) ?></span>
                                </td>
                                <td><?= e($appt['service_name']) ?></td>
                                <td><span class="badge <?= e(status_badge_class($appt['status'])) ?>"><?= e(status_label($appt['status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2>Active Assignments</h2>
            <a class="btn btn-outline btn-sm" href="<?= e(url('technician/assignments')) ?>">All Assignments</a>
        </div>

        <?php if (empty($assignments)): ?>
            <div class="empty-state"><p>No interventions assigned to you yet.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Service &amp; Property</th>
                            <th>Status</th>
                            <th>Quick Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($assignments as $job): ?>
                            <tr>
                                <td>
                                    <a href="<?= e(url('technician/assignment-detail', ['id' => $job['id']])) ?>">
                                        <strong><?= e($job['reference_code']) ?></strong>
                                    </a><br>
                                    <span class="badge <?= e(priority_badge_class($job['priority'])) ?>"><?= e(ucfirst($job['priority'])) ?></span>
                                </td>
                                <td>
                                    <strong><?= e($job['service_name']) ?></strong><br>
                                    <span class="muted text-sm"><?= e($job['property_city']) ?> • <?= e(format_date($job['scheduled_date'] ?: $job['preferred_date'])) ?></span>
                                </td>
                                <td>
                                    <span class="badge <?= e(status_badge_class($job['status'])) ?>" id="job-badge-<?= (int) $job['id'] ?>">
                                        <?= e(status_label($job['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($job['status'] === 'assigned'): ?>
                                        <button type="button" class="btn btn-teal btn-sm" data-tech-status-btn
                                                data-request-id="<?= (int) $job['id'] ?>" data-next-status="confirmed">
                                            Accept
                                        </button>
                                    <?php elseif ($job['status'] === 'confirmed'): ?>
                                        <button type="button" class="btn btn-primary btn-sm" data-tech-status-btn
                                                data-request-id="<?= (int) $job['id'] ?>" data-next-status="in_progress">
                                            Start Work
                                        </button>
                                    <?php else: ?>
                                        <a class="btn btn-outline btn-sm" href="<?= e(url('technician/assignment-detail', ['id' => $job['id']])) ?>">Open</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
