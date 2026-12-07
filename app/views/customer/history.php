<section class="panel">
    <div class="panel-header">
        <h2>Completed Maintenance History</h2>
    </div>

    <?php if (empty($history)): ?>
        <div class="empty-state">
            <p>No completed maintenance interventions recorded yet.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Property</th>
                        <th>Service</th>
                        <th>Technician</th>
                        <th>Work Summary</th>
                        <th>Final Cost</th>
                        <th>Status / Rating</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $item): ?>
                        <tr>
                            <td><?= e(format_date($item['completion_date'])) ?></td>
                            <td><strong><?= e($item['property_label']) ?></strong><br><span class="muted text-sm"><?= e($item['property_city']) ?></span></td>
                            <td>
                                <a href="<?= e(url('customer/request-detail', ['id' => $item['id']])) ?>">
                                    <strong><?= e($item['service_name']) ?></strong>
                                </a><br>
                                <span class="muted text-sm"><?= e($item['reference_code']) ?></span>
                            </td>
                            <td><?= e($item['technician_name'] ?: '—') ?></td>
                            <td class="text-sm"><?= e($item['work_performed'] ?: $item['description']) ?></td>
                            <td><strong><?= e(format_currency($item['final_cost'])) ?></strong></td>
                            <td>
                                <span class="badge badge-success">Completed</span><br>
                                <?php if (!empty($item['rating'])): ?>
                                    <span class="text-sm"><?= str_repeat('★', (int) $item['rating']) ?></span>
                                <?php else: ?>
                                    <a class="text-sm" href="<?= e(url('customer/request-detail', ['id' => $item['id']])) ?>">Leave review</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
