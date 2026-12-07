<section class="panel">
    <div class="panel-header">
        <h2>My Maintenance Requests</h2>
        <a class="btn btn-teal btn-sm" href="<?= e(url('customer/create-request')) ?>">+ New Request</a>
    </div>

    <form method="get" action="index.php" class="filter-bar">
        <input type="hidden" name="route" value="customer/requests">
        <div class="form-group" style="margin-bottom:0; flex:1; min-width:200px;">
            <label for="cust-req-q">Search</label>
            <input id="cust-req-q" name="q" type="search" class="form-control" value="<?= e($searchQuery) ?>" placeholder="Reference, service, property...">
        </div>
        <div class="form-group" style="margin-bottom:0; min-width:180px;">
            <label for="cust-req-status">Status</label>
            <select id="cust-req-status" name="status" class="form-control">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Statuses</option>
                <?php foreach (request_statuses() as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $statusFilter === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Filter</button>
        <?php if ($statusFilter !== 'all' || $searchQuery !== ''): ?>
            <a class="btn btn-outline" href="<?= e(url('customer/requests')) ?>">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (empty($requests)): ?>
        <div class="empty-state">
            <p>No maintenance requests match your current filter.</p>
            <a class="btn btn-teal" href="<?= e(url('customer/create-request')) ?>">Submit a Request</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Service &amp; Property</th>
                        <th>Preferred Date</th>
                        <th>Technician</th>
                        <th>Status</th>
                        <th>Estimated / Final</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $r): ?>
                        <tr>
                            <td>
                                <strong><?= e($r['reference_code']) ?></strong><br>
                                <span class="badge <?= e(priority_badge_class($r['priority'])) ?>"><?= e(ucfirst($r['priority'])) ?></span>
                            </td>
                            <td>
                                <strong><?= e($r['service_name']) ?></strong><br>
                                <span class="muted text-sm"><?= e($r['property_label']) ?> (<?= e($r['property_city']) ?>)</span>
                            </td>
                            <td>
                                <?= e(format_date($r['scheduled_date'] ?: $r['preferred_date'])) ?><br>
                                <span class="muted text-sm"><?= e(ucfirst($r['time_period'] ?: $r['preferred_period'])) ?></span>
                            </td>
                            <td><?= e($r['technician_name'] ?: 'Pending assignment') ?></td>
                            <td><span class="badge <?= e(status_badge_class($r['status'])) ?>"><?= e(status_label($r['status'])) ?></span></td>
                            <td>
                                <?php if ($r['final_cost'] !== null): ?>
                                    <strong><?= e(format_currency($r['final_cost'])) ?></strong>
                                <?php elseif ($r['estimated_cost'] !== null): ?>
                                    <span>Est. <?= e(format_currency($r['estimated_cost'])) ?></span>
                                <?php else: ?>
                                    <span class="muted">From <?= e(format_currency($r['base_price'])) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a class="btn btn-outline btn-sm" href="<?= e(url('customer/request-detail', ['id' => $r['id']])) ?>">Track</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
