<h1>Create Customer Account</h1>
<p class="auth-sub">Register your properties, request qualified repairs, and track interventions.</p>

<form method="post" action="<?= e(url('register')) ?>" novalidate data-validate-form>
    <?= csrf_field() ?>

    <div class="form-group">
        <label for="reg-name">Full Name</label>
        <input id="reg-name" name="full_name" type="text" class="form-control <?= !empty($errors['full_name']) ? 'is-invalid' : '' ?>"
               value="<?= e($old['full_name'] ?? '') ?>" required minlength="3" placeholder="e.g., Nadia Mansour">
        <?php if (!empty($errors['full_name'])): ?>
            <div class="field-error"><?= e($errors['full_name']) ?></div>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="reg-email">Email Address</label>
        <input id="reg-email" name="email" type="email" class="form-control <?= !empty($errors['email']) ? 'is-invalid' : '' ?>"
               value="<?= e($old['email'] ?? '') ?>" required placeholder="you@example.com">
        <?php if (!empty($errors['email'])): ?>
            <div class="field-error"><?= e($errors['email']) ?></div>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="reg-phone">Phone Number</label>
        <input id="reg-phone" name="phone" type="tel" class="form-control <?= !empty($errors['phone']) ? 'is-invalid' : '' ?>"
               value="<?= e($old['phone'] ?? '') ?>" required placeholder="+216 22 000 000">
        <?php if (!empty($errors['phone'])): ?>
            <div class="field-error"><?= e($errors['phone']) ?></div>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="reg-password">Password (min. 8 characters)</label>
        <input id="reg-password" name="password" type="password" class="form-control <?= !empty($errors['password']) ? 'is-invalid' : '' ?>"
               required minlength="8" autocomplete="new-password">
        <?php if (!empty($errors['password'])): ?>
            <div class="field-error"><?= e($errors['password']) ?></div>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="reg-password-confirm">Confirm Password</label>
        <input id="reg-password-confirm" name="password_confirm" type="password" class="form-control <?= !empty($errors['password_confirm']) ? 'is-invalid' : '' ?>"
               required minlength="8" autocomplete="new-password">
        <?php if (!empty($errors['password_confirm'])): ?>
            <div class="field-error"><?= e($errors['password_confirm']) ?></div>
        <?php endif; ?>
    </div>

    <button type="submit" class="btn btn-teal" style="width:100%;">Create Account</button>
</form>

<div class="auth-footer">
    Already registered? <a href="<?= e(url('login')) ?>">Sign In</a>
</div>
