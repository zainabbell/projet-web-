<section class="panel">
    <div class="panel-header">
        <h2>My Intervention Schedule</h2>
    </div>

    <?php if (empty($appointments)): ?>
        <div class="empty-state"><p>No scheduled appointments yet.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time Window</th>
                        <th>Request</th>
                        <th>Customer</th>
                        <th>Property Location</th>
                        <th>Appointment Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $appt): ?>
                        <tr>
                            <td><strong><?= e(format_date($appt['scheduled_date'])) ?></strong></td>
                            <td><?= e(format_time($appt['start_time'])) ?>–<?= e(format_time($appt['end_time'])) ?> (<?= e(ucfirst($appt['time_period'])) ?>)</td>
                            <td>
                                <strong><?= e($appt['reference_code']) ?></strong><br>
                                <span class="muted text-sm"><?= e($appt['service_name']) ?></span>
                            </td>
                            <td><?= e($appt['customer_name']) ?><br><span class="muted text-sm"><?= e($appt['customer_phone']) ?></span></td>
                            <td><?= e($appt['property_address']) ?>, <strong><?= e($appt['property_city']) ?></strong></td>
                            <td><span class="badge <?= e(status_badge_class($appt['status'])) ?>"><?= e(status_label($appt['status'])) ?></span></td>
                            <td><a class="btn btn-outline btn-sm" href="<?= e(url('technician/assignment-detail', ['id' => $appt['request_id']])) ?>">Details</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
