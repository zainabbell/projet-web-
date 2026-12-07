<h1>Sign In to HomeCare</h1>
<p class="auth-sub">Access your customer, technician, or administrator workspace.</p>

<?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['general']) ?></div>
<?php endif; ?>

<form method="post" action="<?= e(url('login')) ?>" novalidate data-validate-form>
    <?= csrf_field() ?>

    <div class="form-group">
        <label for="login-email">Email Address</label>
        <input id="login-email" name="email" type="email" class="form-control <?= !empty($errors['email']) ? 'is-invalid' : '' ?>"
               value="<?= e($old['email'] ?? '') ?>" required autocomplete="email" placeholder="you@example.com">
        <?php if (!empty($errors['email'])): ?>
            <div class="field-error"><?= e($errors['email']) ?></div>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label for="login-password">Password</label>
        <input id="login-password" name="password" type="password" class="form-control <?= !empty($errors['password']) ? 'is-invalid' : '' ?>"
               required autocomplete="current-password" placeholder="Enter your password">
        <?php if (!empty($errors['password'])): ?>
            <div class="field-error"><?= e($errors['password']) ?></div>
        <?php endif; ?>
    </div>

    <button type="submit" class="btn btn-primary" style="width:100%;">Sign In</button>
</form>

<div class="auth-footer">
    New homeowner or tenant? <a href="<?= e(url('register')) ?>">Create a Customer Account</a>
</div>

<div class="demo-box">
    <h2>Quick Demonstration Accounts (Password: <code>HomeCare2026!</code>)</h2>
    <p class="muted" style="margin:0;">Click a role below to pre-fill credentials for testing:</p>
    <div class="demo-btn-row">
        <button type="button" class="btn btn-outline btn-sm" data-demo-email="nadia@homecare.tn">Customer</button>
        <button type="button" class="btn btn-outline btn-sm" data-demo-email="ahmed.tech@homecare.tn">Technician</button>
        <button type="button" class="btn btn-outline btn-sm" data-demo-email="admin@homecare.tn">Administrator</button>
    </div>
</div>
