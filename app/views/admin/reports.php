<section class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">Total Requests</div>
        <div class="kpi-value"><?= (int) $stats['total_requests'] ?></div>
    </div>
    <div class="kpi-card kpi-amber">
        <div class="kpi-label">Pending Queue</div>
        <div class="kpi-value"><?= (int) $stats['pending_requests'] ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Ongoing</div>
        <div class="kpi-value"><?= (int) $stats['ongoing_interventions'] ?></div>
    </div>
    <div class="kpi-card kpi-teal">
        <div class="kpi-label">Completed</div>
        <div class="kpi-value"><?= (int) $stats['completed_interventions'] ?></div>
    </div>
    <div class="kpi-card kpi-teal">
        <div class="kpi-label">Completed Revenue</div>
        <div class="kpi-value" style="font-size:1.35rem;"><?= e(format_currency($stats['total_revenue'])) ?></div>
    </div>
</section>

<div class="grid-2">
    <section class="panel">
        <div class="panel-header">
            <h2>Monthly Maintenance Requests (Hand-Written SVG)</h2>
        </div>
        <div id="admin-monthly-chart"
             data-monthly='<?= e(json_encode($monthly)) ?>'
             aria-label="Monthly total versus completed maintenance requests chart">
        </div>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2>Most Requested Services (Hand-Written SVG)</h2>
        </div>
        <div id="admin-services-chart"
             data-services='<?= e(json_encode($topServices)) ?>'
             aria-label="Horizontal bar chart of most requested services">
        </div>
    </section>
</div>

<section class="panel">
    <div class="panel-header">
        <h2>Technician Workload &amp; Performance</h2>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Technician</th>
                    <th>Primary City</th>
                    <th>Availability</th>
                    <th>Active Jobs</th>
                    <th>Completed Jobs</th>
                    <th>Avg. Rating</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($techWorkload as $t): ?>
                    <tr>
                        <td><strong><?= e($t['full_name']) ?></strong><br><span class="muted text-sm"><?= e($t['specialty']) ?></span></td>
                        <td><?= e($t['primary_city']) ?></td>
                        <td><span class="badge <?= e(status_badge_class($t['availability_status'])) ?>"><?= e(status_label($t['availability_status'])) ?></span></td>
                        <td><strong><?= (int) $t['active_jobs'] ?></strong> / <?= (int) $t['max_daily_jobs'] ?> daily cap</td>
                        <td><?= (int) $t['completed_jobs'] ?></td>
                        <td><?= !empty($t['avg_rating']) ? e($t['avg_rating']) . ' ★' : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
