<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="hero-eyebrow">Centralized Home Maintenance Platform</span>
            <h1>Your Home, Our Responsibility.</h1>
            <p class="hero-lead">
                One trusted partner for every home maintenance need. From unexpected repairs to preventive maintenance, we make property care simple, reliable and stress-free.
            </p>
            <div class="hero-cta">
                <?php if ($currentUser && $currentUser['role'] === 'customer'): ?>
                    <a class="btn btn-teal" href="<?= e(url('customer/create-request')) ?>">Request a Service</a>
                <?php elseif ($currentUser): ?>
                    <a class="btn btn-teal" href="<?= e(url(role_dashboard_route($currentUser['role']))) ?>">Open My Dashboard</a>
                <?php else: ?>
                    <a class="btn btn-teal" href="<?= e(url('register')) ?>">Request a Service</a>
                <?php endif; ?>
                <a class="btn btn-light" href="<?= e(url('services')) ?>">Explore Our Services</a>
            </div>
            <div class="hero-trust">
                <span>✓ Vetted Technicians</span>
                <span>✓ Transparent Quotations</span>
                <span>✓ Conflict-Free Scheduling</span>
                <span>✓ Full Maintenance History</span>
            </div>
        </div>

        <aside class="hero-card" aria-label="How HomeCare coordinates your request">
            <h2>One Point of Contact for Every Property</h2>
            <p class="text-sm" style="color:#dbe6f3; margin-top:0;">
                Instead of chasing separate technicians across WhatsApp or spreadsheets, HomeCare centralizes every step:
            </p>
            <ol class="hero-steps">
                <li>
                    <span class="step-num" aria-hidden="true">1</span>
                    <div><strong>Register your properties</strong> — apartments, houses, villas, or offices with access notes.</div>
                </li>
                <li>
                    <span class="step-num" aria-hidden="true">2</span>
                    <div><strong>Submit a request in 60 seconds</strong> — select category, urgency, and preferred time window.</div>
                </li>
                <li>
                    <span class="step-num" aria-hidden="true">3</span>
                    <div><strong>Intelligent technician matching</strong> — ranked by specialty, availability, city proximity, and workload.</div>
                </li>
                <li>
                    <span class="step-num" aria-hidden="true">4</span>
                    <div><strong>Verified report &amp; history</strong> — inspect completed work, final cost, and leave a rating.</div>
                </li>
            </ol>
        </aside>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>Maintenance Service Categories</h2>
            <p>Eight specialized trades coordinated under one roof with transparent starting prices and estimated durations.</p>
        </div>

        <div class="grid-4">
            <?php foreach ($categories as $cat): ?>
                <a class="card category-card" href="<?= e(url('services', ['category' => $cat['id']])) ?>">
                    <div>
                        <span class="cat-icon" aria-hidden="true"><?= e(strtoupper(substr($cat['name'], 0, 2))) ?></span>
                        <h3><?= e($cat['name']) ?></h3>
                        <p class="muted text-sm" style="margin:0 0 1rem;"><?= e($cat['description']) ?></p>
                    </div>
                    <span class="badge badge-info"><?= (int) $cat['service_count'] ?> available service<?= (int) $cat['service_count'] === 1 ? '' : 's' ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <div class="section-head">
            <h2>How HomeCare Works</h2>
            <p>A structured workflow connecting property owners, qualified technicians, and operations coordinators.</p>
        </div>

        <div class="grid-3">
            <article class="card">
                <span class="badge badge-info" style="margin-bottom:0.65rem;">Step 1 • Submit</span>
                <h3>Describe Your Problem</h3>
                <p class="muted">Pick your registered property, choose the service category, set priority (low to urgent), and select morning or afternoon availability.</p>
            </article>
            <article class="card">
                <span class="badge badge-warning" style="margin-bottom:0.65rem;">Step 2 • Match &amp; Schedule</span>
                <h3>Smart Technician Dispatch</h3>
                <p class="muted">HomeCare scores eligible technicians by specialty (40%), availability (30%), city proximity (20%), and workload (10%) while preventing double-bookings.</p>
            </article>
            <article class="card">
                <span class="badge badge-success" style="margin-bottom:0.65rem;">Step 3 • Complete &amp; Track</span>
                <h3>Intervention Report &amp; Archive</h3>
                <p class="muted">Confirm your appointment, track progress live, review the technician’s final work report, and maintain a permanent history per property.</p>
            </article>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>Why Choose HomeCare</h2>
            <p>Built to solve the real coordination, pricing, and reliability headaches of managing home repairs.</p>
        </div>

        <div class="grid-4">
            <article class="card">
                <h3>Multi-Property Ready</h3>
                <p class="muted text-sm">Manage your residence, rental studio, and office from one dashboard with property-specific repair logs.</p>
            </article>
            <article class="card">
                <h3>Clear Quotations</h3>
                <p class="muted text-sm">View catalog starting prices, admin-approved estimates before work starts, and itemized final intervention costs.</p>
            </article>
            <article class="card">
                <h3>Conflict-Free Slots</h3>
                <p class="muted text-sm">Server-side interval checks verify technician schedules so two customers are never double-booked.</p>
            </article>
            <article class="card">
                <h3>Preventive Care</h3>
                <p class="muted text-sm">Plan recurring 6-month AC or annual home inspections and spot overdue tasks before emergencies occur.</p>
            </article>
        </div>
    </div>
</section>

<?php if (!empty($reviews)): ?>
<section class="section section-alt">
    <div class="container">
        <div class="section-head">
            <h2>Trusted by Homeowners &amp; Property Managers</h2>
            <p>Verified reviews submitted by customers after completed interventions.</p>
        </div>

        <div class="grid-3">
            <?php foreach ($reviews as $rv): ?>
                <article class="card">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.6rem;">
                        <strong><?= e($rv['customer_name']) ?></strong>
                        <span class="badge badge-success" aria-label="Rated <?= (int) $rv['rating'] ?> out of 5">
                            <?= str_repeat('★', (int) $rv['rating']) ?><?= str_repeat('☆', 5 - (int) $rv['rating']) ?>
                        </span>
                    </div>
                    <p style="margin:0 0 0.75rem;">"<?= e($rv['comment']) ?>"</p>
                    <div class="muted text-sm"><?= e($rv['service_name']) ?> • <?= e($rv['property_city']) ?></div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section">
    <div class="container">
        <div class="card" style="background: var(--navy-900); color:#fff; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1.5rem; padding:2.25rem;">
            <div style="max-width:620px;">
                <h2 style="margin:0 0 0.5rem; color:#fff;">Ready to Simplify Your Property Maintenance?</h2>
                <p style="margin:0; color:#dbe6f3;">Create your free customer account in seconds or reach out to our coordination team for tailored multi-property support.</p>
            </div>
            <div style="display:flex; gap:0.75rem; flex-wrap:wrap;">
                <a class="btn btn-teal" href="<?= e(url('register')) ?>">Create Customer Account</a>
                <a class="btn btn-light" href="<?= e(url('contact')) ?>">Contact Support</a>
            </div>
        </div>
    </div>
</section>
