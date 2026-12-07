<section class="kpi-grid" aria-label="Platform Overview Statistics">
    <div class="kpi-card">
        <div class="kpi-label">Customers</div>
        <div class="kpi-value"><?= (int) $stats['total_customers'] ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Technicians</div>
        <div class="kpi-value"><?= (int) $stats['total_technicians'] ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Properties</div>
        <div class="kpi-value"><?= (int) $stats['total_properties'] ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Total Requests</div>
        <div class="kpi-value"><?= (int) $stats['total_requests'] ?></div>
    </div>
    <div class="kpi-card kpi-amber">
        <div class="kpi-label">Pending Queue</div>
        <div class="kpi-value"><?= (int) $stats['pending_requests'] ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Ongoing Jobs</div>
        <div class="kpi-value"><?= (int) $stats['ongoing_interventions'] ?></div>
    </div>
    <div class="kpi-card kpi-teal">
        <div class="kpi-label">Completed Jobs</div>
        <div class="kpi-value"><?= (int) $stats['completed_interventions'] ?></div>
    </div>
    <div class="kpi-card kpi-teal">
        <div class="kpi-label">Total Revenue</div>
        <div class="kpi-value" style="font-size:1.4rem;"><?= e(format_currency($stats['total_revenue'])) ?></div>
    </div>
</section>

<div class="grid-2">
    <section class="panel">
        <div class="panel-header">
            <h2>Monthly Activity Overview (SVG)</h2>
            <a class="btn btn-outline btn-sm" href="<?= e(url('admin/reports')) ?>">Full Reports</a>
        </div>
        <div id="admin-monthly-chart"
             data-monthly='<?= e(json_encode($monthly)) ?>'
             aria-label="Bar chart of monthly maintenance requests">
        </div>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2>Top Requested Services</h2>
            <a class="btn btn-outline btn-sm" href="<?= e(url('admin/services')) ?>">Manage Catalog</a>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Category</th>
                        <th>Requests</th>
                        <th>Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topServices as $ts): ?>
                        <tr>
                            <td><strong><?= e($ts['service_name']) ?></strong></td>
                            <td class="muted text-sm"><?= e($ts['category_name']) ?></td>
                            <td><strong><?= (int) $ts['request_count'] ?></strong></td>
                            <td><?= e(format_currency($ts['revenue'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<section class="panel">
    <div class="panel-header">
        <h2>Requests Awaiting Triage or Technician Matching</h2>
        <a class="btn btn-primary btn-sm" href="<?= e(url('admin/requests')) ?>">View All Requests</a>
    </div>

    <?php if (empty($queue)): ?>
        <div class="empty-state"><p>All incoming requests have been assigned or processed.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Customer</th>
                        <th>Service &amp; City</th>
                        <th>Priority</th>
                        <th>Preferred Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($queue as $q): ?>
                        <tr>
                            <td><strong><?= e($q['reference_code']) ?></strong></td>
                            <td><?= e($q['customer_name']) ?></td>
                            <td>
                                <strong><?= e($q['service_name']) ?></strong><br>
                                <span class="muted text-sm"><?= e($q['property_label']) ?> (<?= e($q['property_city']) ?>)</span>
                            </td>
                            <td><span class="badge <?= e(priority_badge_class($q['priority'])) ?>"><?= e(ucfirst($q['priority'])) ?></span></td>
                            <td><?= e(format_date($q['preferred_date'])) ?> (<?= e(ucfirst($q['preferred_period'])) ?>)</td>
                            <td><span class="badge <?= e(status_badge_class($q['status'])) ?>"><?= e(status_label($q['status'])) ?></span></td>
                            <td style="display:flex; gap:0.4rem; flex-wrap:wrap;">
                                <a class="btn btn-teal btn-sm" href="<?= e(url('admin/matching', ['id' => $q['id']])) ?>">Match Technician</a>
                                <a class="btn btn-outline btn-sm" href="<?= e(url('admin/request-detail', ['id' => $q['id']])) ?>">Review</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
