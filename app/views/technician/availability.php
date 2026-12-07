<?php
$currentDays = array_map('trim', explode(',', (string) $technician['available_days']));
$allDays = ['Mon' => 'Monday', 'Tue' => 'Tuesday', 'Wed' => 'Wednesday', 'Thu' => 'Thursday', 'Fri' => 'Friday', 'Sat' => 'Saturday', 'Sun' => 'Sunday'];
?>

<div class="grid-2" style="align-items:start;">
    <section class="panel">
        <div class="panel-header">
            <h2>Availability &amp; Daily Capacity</h2>
            <span class="badge <?= e(status_badge_class($technician['availability_status'])) ?>">
                <?= e(status_label($technician['availability_status'])) ?>
            </span>
        </div>

        <form method="post" action="<?= e(url('technician/availability/save')) ?>" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="avail-status">Current Availability Status</label>
                <select id="avail-status" name="availability_status" class="form-control">
                    <option value="available" <?= $technician['availability_status'] === 'available' ? 'selected' : '' ?>>Available (Eligible for new assignments)</option>
                    <option value="busy" <?= $technician['availability_status'] === 'busy' ? 'selected' : '' ?>>Busy (Reduced matching priority)</option>
                    <option value="unavailable" <?= $technician['availability_status'] === 'unavailable' ? 'selected' : '' ?>>Unavailable (Excluded from matching)</option>
                </select>
            </div>

            <div class="form-group">
                <label>Working Days</label>
                <div style="display:flex; flex-wrap:wrap; gap:0.6rem;">
                    <?php foreach ($allDays as $code => $label): ?>
                        <label style="display:inline-flex; align-items:center; gap:0.35rem; font-weight:500;">
                            <input type="checkbox" name="available_days[]" value="<?= e($code) ?>"
                                   <?= in_array($code, $currentDays, true) ? 'checked' : '' ?>>
                            <?= e($label) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php if (!empty($errors['available_days'])): ?>
                    <div class="field-error"><?= e($errors['available_days']) ?></div>
                <?php endif; ?>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="avail-period">Preferred Working Periods</label>
                    <select id="avail-period" name="available_periods" class="form-control">
                        <option value="both" <?= $technician['available_periods'] === 'both' ? 'selected' : '' ?>>Morning &amp; Afternoon</option>
                        <option value="morning" <?= $technician['available_periods'] === 'morning' ? 'selected' : '' ?>>Morning Only</option>
                        <option value="afternoon" <?= $technician['available_periods'] === 'afternoon' ? 'selected' : '' ?>>Afternoon Only</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="avail-max">Max Daily Interventions</label>
                    <input id="avail-max" name="max_daily_jobs" type="number" min="1" max="8"
                           class="form-control <?= !empty($errors['max_daily_jobs']) ? 'is-invalid' : '' ?>"
                           value="<?= (int) $technician['max_daily_jobs'] ?>" required>
                    <?php if (!empty($errors['max_daily_jobs'])): ?>
                        <div class="field-error"><?= e($errors['max_daily_jobs']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <button type="submit" class="btn btn-teal">Save Availability Settings</button>
        </form>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2>Current Workload Snapshot</h2>
        </div>
        <dl style="display:grid; grid-template-columns: 180px 1fr; gap:0.65rem 1rem; margin:0;">
            <dt class="muted">Pending Acceptance</dt>
            <dd style="margin:0;"><strong><?= (int) ($stats['pending_acceptance'] ?? 0) ?></strong></dd>

            <dt class="muted">Confirmed Upcoming</dt>
            <dd style="margin:0;"><strong><?= (int) ($stats['confirmed_jobs'] ?? 0) ?></strong></dd>

            <dt class="muted">Currently In Progress</dt>
            <dd style="margin:0;"><strong><?= (int) ($stats['in_progress_jobs'] ?? 0) ?></strong></dd>

            <dt class="muted">Completed Total</dt>
            <dd style="margin:0;"><strong><?= (int) ($stats['completed_jobs'] ?? 0) ?></strong></dd>

            <dt class="muted">Primary Service Zone</dt>
            <dd style="margin:0;"><?= e($technician['primary_city']) ?></dd>

            <dt class="muted">Covered Zones</dt>
            <dd style="margin:0;"><?= e($technician['service_cities']) ?></dd>
        </dl>
    </section>
</div>
