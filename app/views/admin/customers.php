<?php if (!empty($viewCustomer)): ?>
    <section class="panel">
        <div class="panel-header">
            <h2>Customer Profile: <?= e($viewCustomer['full_name']) ?></h2>
            <a class="btn btn-outline btn-sm" href="<?= e(url('admin/customers')) ?>">Close Profile</a>
        </div>
        <div class="grid-2">
            <div>
                <p><strong>Email:</strong> <?= e($viewCustomer['email']) ?><br>
                   <strong>Phone:</strong> <?= e($viewCustomer['phone']) ?><br>
                   <strong>Status:</strong> <span class="badge <?= (int) $viewCustomer['is_active'] === 1 ? 'badge-success' : 'badge-danger' ?>"><?= (int) $viewCustomer['is_active'] === 1 ? 'Active' : 'Inactive' ?></span>
                </p>
                <h3 style="font-size:1rem;">Properties (<?= count($customerProps) ?>)</h3>
                <ul>
                    <?php foreach ($customerProps as $cp): ?>
                        <li><strong><?= e($cp['label']) ?></strong> — <?= e($cp['address']) ?>, <?= e($cp['city']) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div>
                <h3 style="font-size:1rem; margin-top:0;">Recent Requests (<?= count($customerReqs) ?>)</h3>
                <ul>
                    <?php foreach (array_slice($customerReqs, 0, 5) as $cr): ?>
                        <li>
                            <a href="<?= e(url('admin/request-detail', ['id' => $cr['id']])) ?>"><strong><?= e($cr['reference_code']) ?></strong></a>
                            — <?= e($cr['service_name']) ?> (<?= e(status_label($cr['status'])) ?>)
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </section>
<?php endif; ?>

<section class="panel">
    <div class="panel-header">
        <h2>Customer Directory (<?= count($customers) ?>)</h2>
    </div>

    <form method="get" action="index.php" class="filter-bar">
        <input type="hidden" name="route" value="admin/customers">
        <div class="form-group" style="margin-bottom:0; flex:1; min-width:220px;">
            <label for="cust-search">Search Customer</label>
            <input id="cust-search" name="q" type="search" class="form-control" value="<?= e($searchQuery) ?>" placeholder="Name, email, or phone...">
        </div>
        <div class="form-group" style="margin-bottom:0; min-width:160px;">
            <label for="cust-status">Account Status</label>
            <select id="cust-status" name="status" class="form-control">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Accounts</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active Only</option>
                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Deactivated Only</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>

    <?php if (empty($customers)): ?>
        <div class="empty-state"><p>No customers match your filter.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Contact</th>
                        <th>Properties</th>
                        <th>Requests</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $c): ?>
                        <tr>
                            <td><strong><?= e($c['full_name']) ?></strong><br><span class="muted text-sm">Joined <?= e(format_date($c['created_at'])) ?></span></td>
                            <td><?= e($c['email']) ?><br><span class="muted text-sm"><?= e($c['phone']) ?></span></td>
                            <td><?= (int) $c['property_count'] ?></td>
                            <td><?= (int) $c['request_count'] ?></td>
                            <td>
                                <span class="badge <?= (int) $c['is_active'] === 1 ? 'badge-success' : 'badge-danger' ?>">
                                    <?= (int) $c['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td style="display:flex; gap:0.4rem; flex-wrap:wrap;">
                                <a class="btn btn-outline btn-sm" href="<?= e(url('admin/customers', ['view' => $c['id']])) ?>">Profile</a>
                                <form method="post" action="<?= e(url('admin/users/toggle-active')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="user_id" value="<?= (int) $c['id'] ?>">
                                    <input type="hidden" name="is_active" value="<?= (int) $c['is_active'] === 1 ? 0 : 1 ?>">
                                    <input type="hidden" name="return_route" value="admin/customers">
                                    <button type="submit" class="btn <?= (int) $c['is_active'] === 1 ? 'btn-danger' : 'btn-teal' ?> btn-sm">
                                        <?= (int) $c['is_active'] === 1 ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
