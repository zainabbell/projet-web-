<?php
$isEdit = !empty($editProperty);
$formAction = $isEdit ? url('customer/properties/update') : url('customer/properties/store');
$val = static function (string $key, string $default = '') use ($isEdit, $editProperty, $old): string {
    if (isset($old[$key])) {
        return (string) $old[$key];
    }
    if ($isEdit && isset($editProperty[$key])) {
        return (string) $editProperty[$key];
    }
    return $default;
};
?>

<div class="grid-2" style="align-items:start;">
    <section class="panel">
        <div class="panel-header">
            <h2><?= $isEdit ? 'Edit Property' : 'Add a New Property' ?></h2>
            <?php if ($isEdit): ?>
                <a class="btn btn-outline btn-sm" href="<?= e(url('customer/properties')) ?>">Cancel Edit</a>
            <?php endif; ?>
        </div>

        <form method="post" action="<?= e($formAction) ?>" novalidate data-validate-form>
            <?= csrf_field() ?>
            <?php if ($isEdit): ?>
                <input type="hidden" name="property_id" value="<?= (int) $editProperty['id'] ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="prop-label">Property Name / Label</label>
                <input id="prop-label" name="label" type="text" class="form-control <?= !empty($errors['label']) ? 'is-invalid' : '' ?>"
                       value="<?= e($val('label')) ?>" required minlength="2" placeholder="e.g., Residence Les Jasmins Apt 4B">
                <?php if (!empty($errors['label'])): ?>
                    <div class="field-error"><?= e($errors['label']) ?></div>
                <?php endif; ?>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="prop-type">Property Type</label>
                    <select id="prop-type" name="property_type" class="form-control <?= !empty($errors['property_type']) ? 'is-invalid' : '' ?>" required>
                        <?php foreach (property_types() as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= $val('property_type', 'apartment') === $key ? 'selected' : '' ?>>
                                <?= e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['property_type'])): ?>
                        <div class="field-error"><?= e($errors['property_type']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="prop-city">City / Service Zone</label>
                    <select id="prop-city" name="city" class="form-control <?= !empty($errors['city']) ? 'is-invalid' : '' ?>" required>
                        <option value="">Select city...</option>
                        <?php foreach (allowed_cities() as $city): ?>
                            <option value="<?= e($city) ?>" <?= $val('city') === $city ? 'selected' : '' ?>>
                                <?= e($city) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['city'])): ?>
                        <div class="field-error"><?= e($errors['city']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="prop-address">Street Address</label>
                <input id="prop-address" name="address" type="text" class="form-control <?= !empty($errors['address']) ? 'is-invalid' : '' ?>"
                       value="<?= e($val('address')) ?>" required minlength="4" placeholder="14 Rue de Marseille">
                <?php if (!empty($errors['address'])): ?>
                    <div class="field-error"><?= e($errors['address']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="prop-notes">Access Notes (Optional)</label>
                <textarea id="prop-notes" name="notes" rows="3" class="form-control" placeholder="Floor, elevator, intercom code, parking, shutoff valve location..."><?= e($val('notes')) ?></textarea>
            </div>

            <button type="submit" class="btn btn-teal"><?= $isEdit ? 'Update Property' : 'Save Property' ?></button>
        </form>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2>Registered Properties (<?= count($properties) ?>)</h2>
        </div>

        <?php if (empty($properties)): ?>
            <div class="empty-state">
                <p>No properties registered yet. Add your first home, apartment, or office on the left.</p>
            </div>
        <?php else: ?>
            <div style="display:grid; gap:1rem;">
                <?php foreach ($properties as $p): ?>
                    <article class="card" style="padding:1.1rem;">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.75rem;">
                            <div>
                                <h3 style="margin:0 0 0.25rem;"><?= e($p['label']) ?></h3>
                                <span class="badge badge-info"><?= e(ucfirst($p['property_type'])) ?></span>
                                <span class="badge badge-neutral"><?= e($p['city']) ?></span>
                            </div>
                            <span class="muted text-sm"><?= (int) $p['request_count'] ?> request<?= (int) $p['request_count'] === 1 ? '' : 's' ?></span>
                        </div>
                        <p class="text-sm" style="margin:0.65rem 0 0.25rem;"><?= e($p['address']) ?></p>
                        <?php if (!empty($p['notes'])): ?>
                            <p class="muted text-sm" style="margin:0 0 0.75rem;">Note: <?= e($p['notes']) ?></p>
                        <?php endif; ?>

                        <div style="display:flex; gap:0.5rem; flex-wrap:wrap; margin-top:0.75rem;">
                            <a class="btn btn-teal btn-sm" href="<?= e(url('customer/create-request', ['property_id' => $p['id']])) ?>">Request Service</a>
                            <a class="btn btn-outline btn-sm" href="<?= e(url('customer/properties', ['edit' => $p['id']])) ?>">Edit</a>
                            <?php if ((int) $p['request_count'] === 0): ?>
                                <form method="post" action="<?= e(url('customer/properties/delete')) ?>" data-confirm="Delete this property permanently?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="property_id" value="<?= (int) $p['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
