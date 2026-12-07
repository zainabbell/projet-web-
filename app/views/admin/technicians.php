<?php
$isEdit = !empty($editTech);
$formAction = $isEdit ? url('admin/technicians/update') : url('admin/technicians/store');
$val = static function (string $key, string $default = '') use ($isEdit, $editTech, $old): string {
    if (isset($old[$key])) {
        return (string) $old[$key];
    }
    if ($isEdit && isset($editTech[$key])) {
        return (string) $editTech[$key];
    }
    return $default;
};
$selectedCities = $old['service_cities'] ?? ($isEdit ? array_map('trim', explode(',', (string) $editTech['service_cities'])) : []);
?>

<div class="grid-2" style="align-items:start;">
    <section class="panel">
        <div class="panel-header">
            <h2><?= $isEdit ? 'Edit Technician: ' . e($editTech['full_name']) : 'Add New Technician' ?></h2>
            <?php if ($isEdit): ?>
                <a class="btn btn-outline btn-sm" href="<?= e(url('admin/technicians')) ?>">Cancel Edit</a>
            <?php endif; ?>
        </div>

        <form method="post" action="<?= e($formAction) ?>" novalidate>
            <?= csrf_field() ?>
            <?php if ($isEdit): ?>
                <input type="hidden" name="technician_id" value="<?= (int) $editTech['id'] ?>">
            <?php endif; ?>

            <div class="grid-2">
                <div class="form-group">
                    <label for="tech-name">Full Name</label>
                    <input id="tech-name" name="full_name" type="text" class="form-control <?= !empty($errors['full_name']) ? 'is-invalid' : '' ?>"
                           value="<?= e($val('full_name')) ?>" required>
                    <?php if (!empty($errors['full_name'])): ?><div class="field-error"><?= e($errors['full_name']) ?></div><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="tech-phone">Phone</label>
                    <input id="tech-phone" name="phone" type="tel" class="form-control <?= !empty($errors['phone']) ? 'is-invalid' : '' ?>"
                           value="<?= e($val('phone')) ?>" required>
                    <?php if (!empty($errors['phone'])): ?><div class="field-error"><?= e($errors['phone']) ?></div><?php endif; ?>
                </div>
            </div>

            <?php if (!$isEdit): ?>
                <div class="grid-2">
                    <div class="form-group">
                        <label for="tech-email">Email</label>
                        <input id="tech-email" name="email" type="email" class="form-control <?= !empty($errors['email']) ? 'is-invalid' : '' ?>"
                               value="<?= e($val('email')) ?>" required>
                        <?php if (!empty($errors['email'])): ?><div class="field-error"><?= e($errors['email']) ?></div><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="tech-pw">Initial Password (min. 8)</label>
                        <input id="tech-pw" name="password" type="password" class="form-control <?= !empty($errors['password']) ? 'is-invalid' : '' ?>" required minlength="8">
                        <?php if (!empty($errors['password'])): ?><div class="field-error"><?= e($errors['password']) ?></div><?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="grid-2">
                <div class="form-group">
                    <label for="tech-spec">Specialty Title</label>
                    <input id="tech-spec" name="specialty" type="text" class="form-control <?= !empty($errors['specialty']) ? 'is-invalid' : '' ?>"
                           value="<?= e($val('specialty')) ?>" required placeholder="e.g., Master Plumber">
                    <?php if (!empty($errors['specialty'])): ?><div class="field-error"><?= e($errors['specialty']) ?></div><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="tech-city">Primary City</label>
                    <select id="tech-city" name="primary_city" class="form-control" required>
                        <?php foreach (allowed_cities() as $city): ?>
                            <option value="<?= e($city) ?>" <?= $val('primary_city', 'Tunis') === $city ? 'selected' : '' ?>><?= e($city) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Covered Service Cities</label>
                <div style="display:flex; flex-wrap:wrap; gap:0.6rem;">
                    <?php foreach (allowed_cities() as $city): ?>
                        <label style="display:inline-flex; align-items:center; gap:0.3rem; font-weight:500;">
                            <input type="checkbox" name="service_cities[]" value="<?= e($city) ?>"
                                   <?= in_array($city, (array) $selectedCities, true) ? 'checked' : '' ?>>
                            <?= e($city) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="grid-3">
                <?php if ($isEdit): ?>
                    <div class="form-group">
                        <label for="tech-avail">Availability</label>
                        <select id="tech-avail" name="availability_status" class="form-control">
                            <?php foreach (['available' => 'Available', 'busy' => 'Busy', 'unavailable' => 'Unavailable'] as $k => $lbl): ?>
                                <option value="<?= e($k) ?>" <?= $val('availability_status', 'available') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="tech-periods">Periods</label>
                    <select id="tech-periods" name="available_periods" class="form-control">
                        <option value="both" <?= $val('available_periods', 'both') === 'both' ? 'selected' : '' ?>>Morning &amp; Afternoon</option>
                        <option value="morning" <?= $val('available_periods') === 'morning' ? 'selected' : '' ?>>Morning</option>
                        <option value="afternoon" <?= $val('available_periods') === 'afternoon' ? 'selected' : '' ?>>Afternoon</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="tech-max">Max Jobs / Day</label>
                    <input id="tech-max" name="max_daily_jobs" type="number" min="1" max="8" class="form-control" value="<?= (int) $val('max_daily_jobs', '4') ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label>Primary Services (Score S = 1.0)</label>
                <div style="max-height:150px; overflow-y:auto; border:1px solid var(--border); padding:0.6rem; border-radius:var(--radius-sm); display:grid; gap:0.3rem;">
                    <?php foreach ($services as $svc): ?>
                        <?php $checked = in_array((string) $svc['id'], (array) ($old['primary_services'] ?? []), true) || (($editServiceMap[(int) $svc['id']] ?? '') === 'primary'); ?>
                        <label style="display:flex; align-items:center; gap:0.4rem; font-weight:400; font-size:0.88rem;">
                            <input type="checkbox" name="primary_services[]" value="<?= (int) $svc['id'] ?>" <?= $checked ? 'checked' : '' ?>>
                            <span><?= e($svc['category_name']) ?> — <?= e($svc['name']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php if (!empty($errors['primary_services'])): ?><div class="field-error"><?= e($errors['primary_services']) ?></div><?php endif; ?>
            </div>

            <div class="form-group">
                <label>Secondary Services (Score S = 0.7)</label>
                <div style="max-height:120px; overflow-y:auto; border:1px solid var(--border); padding:0.6rem; border-radius:var(--radius-sm); display:grid; gap:0.3rem;">
                    <?php foreach ($services as $svc): ?>
                        <?php $checked = in_array((string) $svc['id'], (array) ($old['secondary_services'] ?? []), true) || (($editServiceMap[(int) $svc['id']] ?? '') === 'secondary'); ?>
                        <label style="display:flex; align-items:center; gap:0.4rem; font-weight:400; font-size:0.88rem;">
                            <input type="checkbox" name="secondary_services[]" value="<?= (int) $svc['id'] ?>" <?= $checked ? 'checked' : '' ?>>
                            <span><?= e($svc['category_name']) ?> — <?= e($svc['name']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="tech-bio">Professional Bio</label>
                <textarea id="tech-bio" name="bio" rows="2" class="form-control"><?= e($val('bio')) ?></textarea>
            </div>

            <button type="submit" class="btn btn-teal"><?= $isEdit ? 'Update Technician' : 'Create Technician' ?></button>
        </form>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2>Technicians Roster (<?= count($technicians) ?>)</h2>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Technician</th>
                        <th>Zones &amp; Services</th>
                        <th>Availability</th>
                        <th>Workload</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($technicians as $t): ?>
                        <tr>
                            <td>
                                <strong><?= e($t['full_name']) ?></strong><br>
                                <span class="muted text-sm"><?= e($t['specialty']) ?></span><br>
                                <span class="muted text-sm"><?= e($t['phone']) ?></span>
                            </td>
                            <td class="text-sm">
                                <strong><?= e($t['primary_city']) ?></strong><br>
                                <span class="muted"><?= count($t['services']) ?> linked service<?= count($t['services']) === 1 ? '' : 's' ?></span>
                            </td>
                            <td>
                                <span class="badge <?= e(status_badge_class($t['availability_status'])) ?>">
                                    <?= e(status_label($t['availability_status'])) ?>
                                </span><br>
                                <?php if ((int) $t['is_active'] !== 1): ?>
                                    <span class="badge badge-danger" style="margin-top:0.25rem;">Account Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-sm">
                                Active: <strong><?= (int) $t['active_jobs'] ?></strong><br>
                                Done: <?= (int) $t['completed_jobs'] ?>
                            </td>
                            <td style="display:flex; gap:0.35rem; flex-wrap:wrap;">
                                <a class="btn btn-outline btn-sm" href="<?= e(url('admin/technicians', ['edit' => $t['id']])) ?>">Edit</a>
                                <form method="post" action="<?= e(url('admin/users/toggle-active')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="user_id" value="<?= (int) $t['user_id'] ?>">
                                    <input type="hidden" name="is_active" value="<?= (int) $t['is_active'] === 1 ? 0 : 1 ?>">
                                    <input type="hidden" name="return_route" value="admin/technicians">
                                    <button type="submit" class="btn <?= (int) $t['is_active'] === 1 ? 'btn-danger' : 'btn-teal' ?> btn-sm">
                                        <?= (int) $t['is_active'] === 1 ? 'Disable' : 'Enable' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
