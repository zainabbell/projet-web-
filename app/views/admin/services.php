<?php
$isEdit = !empty($editService);
$formAction = $isEdit ? url('admin/services/update') : url('admin/services/store');
$val = static function (string $key, string $default = '') use ($isEdit, $editService, $old): string {
    if (isset($old[$key])) {
        return (string) $old[$key];
    }
    if ($isEdit && isset($editService[$key])) {
        return (string) $editService[$key];
    }
    return $default;
};
?>

<div class="grid-2" style="align-items:start;">
    <section class="panel">
        <div class="panel-header">
            <h2><?= $isEdit ? 'Edit Service' : 'Add New Service' ?></h2>
            <?php if ($isEdit): ?>
                <a class="btn btn-outline btn-sm" href="<?= e(url('admin/services')) ?>">Cancel Edit</a>
            <?php endif; ?>
        </div>

        <form method="post" action="<?= e($formAction) ?>" novalidate>
            <?= csrf_field() ?>
            <?php if ($isEdit): ?>
                <input type="hidden" name="service_id" value="<?= (int) $editService['id'] ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="svc-cat">Category</label>
                <select id="svc-cat" name="category_id" class="form-control" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= (string) $val('category_id') === (string) $cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="svc-name">Service Name</label>
                <input id="svc-name" name="name" type="text" class="form-control <?= !empty($errors['name']) ? 'is-invalid' : '' ?>"
                       value="<?= e($val('name')) ?>" required minlength="3">
                <?php if (!empty($errors['name'])): ?><div class="field-error"><?= e($errors['name']) ?></div><?php endif; ?>
            </div>

            <div class="form-group">
                <label for="svc-desc">Description</label>
                <textarea id="svc-desc" name="description" rows="3" class="form-control <?= !empty($errors['description']) ? 'is-invalid' : '' ?>" required minlength="10"><?= e($val('description')) ?></textarea>
                <?php if (!empty($errors['description'])): ?><div class="field-error"><?= e($errors['description']) ?></div><?php endif; ?>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="svc-price">Starting Price (TND)</label>
                    <input id="svc-price" name="base_price" type="number" step="0.01" min="0"
                           class="form-control <?= !empty($errors['base_price']) ? 'is-invalid' : '' ?>"
                           value="<?= e($val('base_price', '80.00')) ?>" required>
                    <?php if (!empty($errors['base_price'])): ?><div class="field-error"><?= e($errors['base_price']) ?></div><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="svc-dur">Estimated Duration (min)</label>
                    <input id="svc-dur" name="estimated_duration_min" type="number" min="15" max="480"
                           class="form-control <?= !empty($errors['estimated_duration_min']) ? 'is-invalid' : '' ?>"
                           value="<?= e($val('estimated_duration_min', '90')) ?>" required>
                    <?php if (!empty($errors['estimated_duration_min'])): ?><div class="field-error"><?= e($errors['estimated_duration_min']) ?></div><?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label style="display:inline-flex; align-items:center; gap:0.5rem;">
                    <input type="checkbox" name="is_available" value="1" <?= ((int) $val('is_available', '1')) === 1 ? 'checked' : '' ?>>
                    Available in Public Service Catalog
                </label>
            </div>

            <button type="submit" class="btn btn-teal"><?= $isEdit ? 'Update Service' : 'Create Service' ?></button>
        </form>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2>All Services (<?= count($services) ?>)</h2>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Service &amp; Category</th>
                        <th>Price / Duration</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($services as $s): ?>
                        <tr>
                            <td>
                                <strong><?= e($s['name']) ?></strong><br>
                                <span class="badge badge-info"><?= e($s['category_name']) ?></span>
                            </td>
                            <td class="text-sm">
                                <strong><?= e(format_currency($s['base_price'])) ?></strong><br>
                                <span class="muted">~<?= (int) $s['estimated_duration_min'] ?> min</span>
                            </td>
                            <td>
                                <span class="badge <?= (int) $s['is_available'] === 1 ? 'badge-success' : 'badge-danger' ?>">
                                    <?= (int) $s['is_available'] === 1 ? 'Active' : 'Unavailable' ?>
                                </span>
                            </td>
                            <td style="display:flex; gap:0.35rem; flex-wrap:wrap;">
                                <a class="btn btn-outline btn-sm" href="<?= e(url('admin/services', ['edit' => $s['id']])) ?>">Edit</a>
                                <form method="post" action="<?= e(url('admin/services/delete')) ?>" data-confirm="Delete or deactivate this service?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="service_id" value="<?= (int) $s['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
