<section class="kpi-grid" aria-label="Customer Summary Statistics">
    <div class="kpi-card">
        <div class="kpi-label">Total Requests</div>
        <div class="kpi-value"><?= (int) ($stats['total_requests'] ?? 0) ?></div>
    </div>
    <div class="kpi-card kpi-amber">
        <div class="kpi-label">Pending Review</div>
        <div class="kpi-value"><?= (int) ($stats['pending_requests'] ?? 0) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Active / Confirmed</div>
        <div class="kpi-value"><?= (int) ($stats['active_requests'] ?? 0) ?></div>
    </div>
    <div class="kpi-card kpi-teal">
        <div class="kpi-label">Completed</div>
        <div class="kpi-value"><?= (int) ($stats['completed_requests'] ?? 0) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Properties</div>
        <div class="kpi-value"><?= (int) $propertyCount ?></div>
    </div>
</section>

<?php if (!empty($overduePlans)): ?>
    <div class="alert alert-warning" role="alert">
        <strong>Preventive Maintenance Alert:</strong> You have <?= count($overduePlans) ?> overdue maintenance plan<?= count($overduePlans) > 1 ? 's' : '' ?>.
        <a href="<?= e(url('customer/maintenance-plans')) ?>" style="font-weight:700; margin-left:0.5rem;">Review Plans →</a>
    </div>
<?php endif; ?>

<div class="grid-2">
    <section class="panel">
        <div class="panel-header">
            <h2>Upcoming Appointments</h2>
            <a class="btn btn-outline btn-sm" href="<?= e(url('customer/appointments')) ?>">View All</a>
        </div>

        <?php if (empty($upcomingAppointments)): ?>
            <div class="empty-state">
                <p>No upcoming appointments scheduled yet.</p>
                <a class="btn btn-teal btn-sm" href="<?= e(url('customer/create-request')) ?>">Request a Service</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date &amp; Slot</th>
                            <th>Service / Property</th>
                            <th>Technician</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($upcomingAppointments as $appt): ?>
                            <tr>
                                <td>
                                    <strong><?= e(format_date($appt['scheduled_date'])) ?></strong><br>
                                    <span class="muted text-sm"><?= e(format_time($appt['start_time'])) ?>–<?= e(format_time($appt['end_time'])) ?></span>
                                </td>
                                <td>
                                    <strong><?= e($appt['service_name']) ?></strong><br>
                                    <span class="muted text-sm"><?= e($appt['property_label']) ?></span>
                                </td>
                                <td><?= e($appt['technician_name']) ?></td>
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
            <h2>Preventive Maintenance Upcoming</h2>
            <a class="btn btn-outline btn-sm" href="<?= e(url('customer/maintenance-plans')) ?>">Manage Plans</a>
        </div>

        <?php if (empty($upcomingPlans) && empty($overduePlans)): ?>
            <div class="empty-state">
                <p>No preventive maintenance plans configured.</p>
                <a class="btn btn-primary btn-sm" href="<?= e(url('customer/maintenance-plans')) ?>">Create a Plan</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Plan</th>
                            <th>Property</th>
                            <th>Next Due</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_merge($overduePlans, $upcomingPlans) as $plan): ?>
                            <?php $isOverdue = $plan['next_due_date'] < date('Y-m-d'); ?>
                            <tr>
                                <td>
                                    <strong><?= e($plan['title']) ?></strong><br>
                                    <span class="muted text-sm"><?= e($plan['service_name']) ?></span>
                                </td>
                                <td><?= e($plan['property_label']) ?></td>
                                <td>
                                    <span class="badge <?= $isOverdue ? 'badge-danger' : 'badge-info' ?>">
                                        <?= $isOverdue ? 'Overdue: ' : '' ?><?= e(format_date($plan['next_due_date'])) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<section class="panel">
    <div class="panel-header">
        <h2>Recent Maintenance Requests</h2>
        <div style="display:flex; gap:0.5rem;">
            <a class="btn btn-teal btn-sm" href="<?= e(url('customer/create-request')) ?>">+ New Request</a>
            <a class="btn btn-outline btn-sm" href="<?= e(url('customer/requests')) ?>">View All</a>
        </div>
    </div>

    <?php if (empty($recentRequests)): ?>
        <div class="empty-state">
            <p>You have not submitted any maintenance requests yet.</p>
            <a class="btn btn-teal" href="<?= e(url('customer/create-request')) ?>">Submit First Request</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Property</th>
                        <th>Service</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Cost</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentRequests as $req): ?>
                        <tr>
                            <td><strong><?= e($req['reference_code']) ?></strong></td>
                            <td><?= e($req['property_label']) ?> <span class="muted text-sm">(<?= e($req['property_city']) ?>)</span></td>
                            <td><?= e($req['service_name']) ?></td>
                            <td><span class="badge <?= e(priority_badge_class($req['priority'])) ?>"><?= e(ucfirst($req['priority'])) ?></span></td>
                            <td><span class="badge <?= e(status_badge_class($req['status'])) ?>"><?= e(status_label($req['status'])) ?></span></td>
                            <td><?= e(format_currency($req['final_cost'] ?? $req['estimated_cost'])) ?></td>
                            <td><a class="btn btn-outline btn-sm" href="<?= e(url('customer/request-detail', ['id' => $req['id']])) ?>">Details</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
