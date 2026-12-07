<div class="grid-2" style="align-items:start;">
    <section class="panel">
        <div class="panel-header">
            <h2>Professional Profile</h2>
            <span class="badge <?= e(status_badge_class($technician['availability_status'])) ?>">
                <?= e(status_label($technician['availability_status'])) ?>
            </span>
        </div>

        <dl style="display:grid; grid-template-columns: 150px 1fr; gap:0.6rem 1rem; margin:0;">
            <dt class="muted">Full Name</dt>
            <dd style="margin:0;"><strong><?= e($technician['full_name']) ?></strong></dd>

            <dt class="muted">Specialty</dt>
            <dd style="margin:0;"><?= e($technician['specialty']) ?></dd>

            <dt class="muted">Email</dt>
            <dd style="margin:0;"><?= e($technician['email']) ?></dd>

            <dt class="muted">Phone</dt>
            <dd style="margin:0;"><?= e($technician['phone']) ?></dd>

            <dt class="muted">Primary City</dt>
            <dd style="margin:0;"><?= e($technician['primary_city']) ?></dd>

            <dt class="muted">Service Areas</dt>
            <dd style="margin:0;"><?= e($technician['service_cities']) ?></dd>

            <dt class="muted">Customer Rating</dt>
            <dd style="margin:0;">
                <?= !empty($rating['avg_rating']) ? e($rating['avg_rating']) . ' / 5 (' . (int) $rating['cnt'] . ' reviews)' : 'No reviews yet' ?>
            </dd>
        </dl>

        <?php if (!empty($technician['bio'])): ?>
            <div style="margin-top:1rem; padding-top:0.85rem; border-top:1px solid var(--border);">
                <h3 style="font-size:0.95rem; margin:0 0 0.35rem;">Bio</h3>
                <p class="muted" style="margin:0;"><?= e($technician['bio']) ?></p>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2>Qualified Services</h2>
        </div>

        <?php if (empty($services)): ?>
            <p class="muted">No services assigned to your profile yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Service</th>
                            <th>Skill Level</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($services as $s): ?>
                            <tr>
                                <td><?= e($s['category_name']) ?></td>
                                <td><strong><?= e($s['name']) ?></strong></td>
                                <td>
                                    <span class="badge <?= $s['skill_level'] === 'primary' ? 'badge-success' : 'badge-info' ?>">
                                        <?= e(ucfirst($s['skill_level'])) ?>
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
