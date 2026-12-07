<section class="section">
    <div class="container">
        <div class="section-head">
            <h1>Maintenance Service Catalog</h1>
            <p>Browse all available residential and office services with transparent starting prices and estimated intervention durations.</p>
        </div>

        <nav class="pill-bar" aria-label="Filter services by category">
            <a href="<?= e(url('services')) ?>" class="pill <?= $selectedCategory === null ? 'active' : '' ?>">All Categories</a>
            <?php foreach ($categories as $cat): ?>
                <a href="<?= e(url('services', ['category' => $cat['id']])) ?>"
                   class="pill <?= $selectedCategory === (int) $cat['id'] ? 'active' : '' ?>">
                    <?= e($cat['name']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if (empty($services)): ?>
            <div class="empty-state">
                <p>No active services found in this category.</p>
                <a class="btn btn-primary" href="<?= e(url('services')) ?>">View All Services</a>
            </div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($services as $svc): ?>
                    <article class="card" style="display:flex; flex-direction:column; justify-content:space-between; gap:1rem;">
                        <div>
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; margin-bottom:0.65rem;">
                                <span class="badge badge-info"><?= e($svc['category_name']) ?></span>
                                <span class="badge badge-success">Available</span>
                            </div>
                            <h2 style="font-size:1.15rem; margin:0 0 0.5rem; color:var(--navy-900);"><?= e($svc['name']) ?></h2>
                            <p class="muted text-sm" style="margin:0;"><?= e($svc['description']) ?></p>
                        </div>

                        <div>
                            <div style="display:flex; justify-content:space-between; padding:0.75rem 0; border-top:1px solid var(--border); font-size:0.9rem;">
                                <span>Starting from <strong><?= e(format_currency($svc['base_price'])) ?></strong></span>
                                <span class="muted">~<?= (int) $svc['estimated_duration_min'] ?> min</span>
                            </div>
                            <?php if ($currentUser && $currentUser['role'] === 'customer'): ?>
                                <a class="btn btn-teal btn-sm" style="width:100%;" href="<?= e(url('customer/create-request', ['service_id' => $svc['id']])) ?>">
                                    Request This Service
                                </a>
                            <?php elseif (!$currentUser): ?>
                                <a class="btn btn-primary btn-sm" style="width:100%;" href="<?= e(url('login')) ?>">
                                    Sign In to Request
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
