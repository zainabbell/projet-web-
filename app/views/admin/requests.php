<section class="panel">
    <div class="panel-header">
        <h2>All Maintenance Requests (<?= count($requests) ?>)</h2>
    </div>

    <form method="get" action="index.php" class="filter-bar">
        <input type="hidden" name="route" value="admin/requests">
        <div class="form-group" style="margin-bottom:0; flex:1; min-width:200px;">
            <label for="adm-req-q">Search</label>
            <input id="adm-req-q" name="q" type="search" class="form-control" value="<?= e($searchQuery) ?>" placeholder="Reference, customer, service, city...">
        </div>
        <div class="form-group" style="margin-bottom:0; min-width:160px;">
            <label for="adm-req-status">Status</label>
            <select id="adm-req-status" name="status" class="form-control">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Statuses</option>
                <?php foreach (request_statuses() as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $statusFilter === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin-bottom:0; min-width:140px;">
            <label for="adm-req-prio">Priority</label>
            <select id="adm-req-prio" name="priority" class="form-control">
                <option value="all" <?= $priorityFilter === 'all' ? 'selected' : '' ?>>All Priorities</option>
                <?php foreach (['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'] as $k => $lbl): ?>
                    <option value="<?= e($k) ?>" <?= $priorityFilter === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>

    <?php if (empty($requests)): ?>
        <div class="empty-state"><p>No requests match these filters.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Customer &amp; Property</th>
                        <th>Service</th>
                        <th>Technician</th>
                        <th>Status</th>
                        <th>Cost</th>
                        <th>Actions</th>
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
                                <strong><?= e($r['customer_name']) ?></strong><br>
                                <span class="muted text-sm"><?= e($r['property_label']) ?> (<?= e($r['property_city']) ?>)</span>
                            </td>
                            <td>
                                <strong><?= e($r['service_name']) ?></strong><br>
                                <span class="muted text-sm">Pref: <?= e(format_date($r['preferred_date'])) ?></span>
                            </td>
                            <td><?= e($r['technician_name'] ?: 'Unassigned') ?></td>
                            <td><span class="badge <?= e(status_badge_class($r['status'])) ?>"><?= e(status_label($r['status'])) ?></span></td>
                            <td class="text-sm">
                                <?php if ($r['final_cost'] !== null): ?>
                                    <strong><?= e(format_currency($r['final_cost'])) ?></strong>
                                <?php elseif ($r['estimated_cost'] !== null): ?>
                                    Est. <?= e(format_currency($r['estimated_cost'])) ?>
                                <?php else: ?>
                                    <span class="muted">From <?= e(format_currency($r['base_price'])) ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="display:flex; gap:0.35rem; flex-wrap:wrap;">
                                <a class="btn btn-teal btn-sm" href="<?= e(url('admin/matching', ['id' => $r['id']])) ?>">Match</a>
                                <a class="btn btn-outline btn-sm" href="<?= e(url('admin/request-detail', ['id' => $r['id']])) ?>">Manage</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
