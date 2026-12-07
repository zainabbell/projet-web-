<section class="panel">
    <div class="panel-header">
        <h2>Assigned Interventions</h2>
    </div>

    <nav class="pill-bar" aria-label="Filter assignments by status">
        <?php foreach (['all' => 'All', 'assigned' => 'Pending Acceptance', 'confirmed' => 'Confirmed', 'in_progress' => 'In Progress', 'completed' => 'Completed'] as $k => $lbl): ?>
            <a class="pill <?= $statusFilter === $k ? 'active' : '' ?>" href="<?= e(url('technician/assignments', ['status' => $k])) ?>">
                <?= e($lbl) ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if (empty($assignments)): ?>
        <div class="empty-state">
            <p>No interventions match this status filter.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Customer</th>
                        <th>Property &amp; City</th>
                        <th>Service</th>
                        <th>Scheduled Slot</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assignments as $a): ?>
                        <tr>
                            <td>
                                <strong><?= e($a['reference_code']) ?></strong><br>
                                <span class="badge <?= e(priority_badge_class($a['priority'])) ?>"><?= e(ucfirst($a['priority'])) ?></span>
                            </td>
                            <td>
                                <?= e($a['customer_name']) ?><br>
                                <span class="muted text-sm"><?= e($a['customer_phone']) ?></span>
                            </td>
                            <td>
                                <?= e($a['property_label']) ?><br>
                                <span class="muted text-sm"><?= e($a['property_address']) ?>, <?= e($a['property_city']) ?></span>
                            </td>
                            <td><?= e($a['service_name']) ?></td>
                            <td>
                                <?= e(format_date($a['scheduled_date'] ?: $a['preferred_date'])) ?><br>
                                <span class="muted text-sm">
                                    <?= $a['start_time'] ? e(format_time($a['start_time']) . '–' . format_time($a['end_time'])) : e(ucfirst($a['preferred_period'])) ?>
                                </span>
                            </td>
                            <td><span class="badge <?= e(status_badge_class($a['status'])) ?>"><?= e(status_label($a['status'])) ?></span></td>
                            <td><a class="btn btn-primary btn-sm" href="<?= e(url('technician/assignment-detail', ['id' => $a['id']])) ?>">Manage</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
