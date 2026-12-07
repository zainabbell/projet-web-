<section class="section">
    <div class="container">
        <div class="card" style="max-width: 640px; margin: 2rem auto; text-align: center; padding: 2.5rem;">
            <span class="badge badge-danger" style="margin-bottom: 1rem;">HTTP <?= (int) ($code ?? 500) ?></span>
            <h1 style="margin: 0 0 0.75rem; color: var(--navy-900);"><?= e($title ?? 'Error') ?></h1>
            <p class="muted" style="margin-bottom: 1.5rem;"><?= e($message ?? 'An unexpected error occurred.') ?></p>
            <div style="display:flex; gap:0.75rem; justify-content:center; flex-wrap:wrap;">
                <a class="btn btn-primary" href="<?= e(url('home')) ?>">Return Home</a>
                <?php if ($currentUser): ?>
                    <a class="btn btn-outline" href="<?= e(url(role_dashboard_route($currentUser['role']))) ?>">My Dashboard</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
