<div class="grid-2">
    <section class="panel">
        <div class="panel-header">
            <h2>Personal Information</h2>
            <span class="badge badge-info"><?= e(ucfirst($user['role'])) ?></span>
        </div>

        <form method="post" action="<?= e(url('profile/update')) ?>" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="prof-email">Email Address</label>
                <input id="prof-email" type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
            </div>

            <div class="form-group">
                <label for="prof-name">Full Name</label>
                <input id="prof-name" name="full_name" type="text" class="form-control <?= !empty($errors['full_name']) ? 'is-invalid' : '' ?>"
                       value="<?= e($user['full_name']) ?>" required minlength="3">
                <?php if (!empty($errors['full_name'])): ?>
                    <div class="field-error"><?= e($errors['full_name']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="prof-phone">Phone Number</label>
                <input id="prof-phone" name="phone" type="tel" class="form-control <?= !empty($errors['phone']) ? 'is-invalid' : '' ?>"
                       value="<?= e($user['phone']) ?>" required>
                <?php if (!empty($errors['phone'])): ?>
                    <div class="field-error"><?= e($errors['phone']) ?></div>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary">Save Changes</button>
        </form>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2>Change Password</h2>
        </div>

        <form method="post" action="<?= e(url('profile/password')) ?>" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="cur-pw">Current Password</label>
                <input id="cur-pw" name="current_password" type="password" class="form-control <?= !empty($pwErrors['current_password']) ? 'is-invalid' : '' ?>" required>
                <?php if (!empty($pwErrors['current_password'])): ?>
                    <div class="field-error"><?= e($pwErrors['current_password']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="new-pw">New Password (min. 8 characters)</label>
                <input id="new-pw" name="new_password" type="password" class="form-control <?= !empty($pwErrors['new_password']) ? 'is-invalid' : '' ?>" required minlength="8">
                <?php if (!empty($pwErrors['new_password'])): ?>
                    <div class="field-error"><?= e($pwErrors['new_password']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="conf-pw">Confirm New Password</label>
                <input id="conf-pw" name="confirm_password" type="password" class="form-control <?= !empty($pwErrors['confirm_password']) ? 'is-invalid' : '' ?>" required minlength="8">
                <?php if (!empty($pwErrors['confirm_password'])): ?>
                    <div class="field-error"><?= e($pwErrors['confirm_password']) ?></div>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-teal">Update Password</button>
        </form>
    </section>
</div>
