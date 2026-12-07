<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($csrfToken ?? '') ?>">
    <title><?= e($pageTitle ?? 'Dashboard — HomeCare') ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/variables.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/dashboard.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/responsive.css')) ?>">
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>

<?php
$role = $currentUser['role'] ?? 'customer';
$navItems = match ($role) {
    'admin' => [
        ['route' => 'admin/dashboard',    'label' => 'Overview'],
        ['route' => 'admin/requests',     'label' => 'Requests & Matching'],
        ['route' => 'admin/appointments', 'label' => 'Appointments'],
        ['route' => 'admin/technicians',  'label' => 'Technicians'],
        ['route' => 'admin/customers',    'label' => 'Customers'],
        ['route' => 'admin/services',     'label' => 'Services'],
        ['route' => 'admin/reports',      'label' => 'Reports & Charts'],
        ['route' => 'profile',            'label' => 'My Account'],
    ],
    'technician' => [
        ['route' => 'technician/dashboard',    'label' => 'Overview'],
        ['route' => 'technician/assignments',  'label' => 'Assigned Jobs'],
        ['route' => 'technician/schedule',     'label' => 'My Schedule'],
        ['route' => 'technician/availability', 'label' => 'Availability'],
        ['route' => 'technician/profile',      'label' => 'Tech Profile'],
        ['route' => 'profile',                 'label' => 'Account Security'],
    ],
    default => [
        ['route' => 'customer/dashboard',         'label' => 'Overview'],
        ['route' => 'customer/create-request',    'label' => 'Request Service'],
        ['route' => 'customer/requests',          'label' => 'My Requests'],
        ['route' => 'customer/properties',        'label' => 'My Properties'],
        ['route' => 'customer/appointments',      'label' => 'Appointments'],
        ['route' => 'customer/history',           'label' => 'History'],
        ['route' => 'customer/maintenance-plans', 'label' => 'Preventive Plans'],
        ['route' => 'services',                   'label' => 'Service Catalog'],
        ['route' => 'profile',                    'label' => 'My Account'],
    ],
};
?>

<div class="dash-shell">
    <aside class="sidebar" id="dash-sidebar" aria-label="Dashboard Navigation">
        <div>
            <a class="brand" href="<?= e(url('home')) ?>">
                <span class="brand-mark" aria-hidden="true">HC</span>
                <span>HomeCare</span>
            </a>
            <span class="role-tag"><?= e($role) ?> portal</span>

            <nav aria-label="Sidebar links">
                <ul class="sidebar-nav">
                    <?php foreach ($navItems as $item): ?>
                        <?php
                        $isActive = ($currentRoute === $item['route'])
                            || ($item['route'] === 'customer/requests' && $currentRoute === 'customer/request-detail')
                            || ($item['route'] === 'technician/assignments' && $currentRoute === 'technician/assignment-detail')
                            || ($item['route'] === 'admin/requests' && in_array($currentRoute, ['admin/request-detail', 'admin/matching'], true));
                        ?>
                        <li>
                            <a href="<?= e(url($item['route'])) ?>" class="<?= $isActive ? 'active' : '' ?>">
                                <?= e($item['label']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        </div>

        <div class="sidebar-footer">
            <form method="post" action="<?= e(url('logout')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline btn-sm" style="width: 100%; color: #fff; border-color: rgba(255,255,255,0.35);">
                    Sign Out
                </button>
            </form>
        </div>
    </aside>

    <div class="dash-main">
        <header class="dash-topbar">
            <div style="display:flex; align-items:center; gap:0.75rem;">
                <button type="button" class="dash-menu-btn" id="dash-menu-toggle" aria-expanded="false" aria-controls="dash-sidebar">
                    ☰ Menu
                </button>
                <h1><?= e(preg_replace('/\s*—\s*HomeCare$/', '', (string) ($pageTitle ?? 'Dashboard'))) ?></h1>
            </div>

            <div class="topbar-user">
                <span>Signed in as <strong><?= e($currentUser['full_name'] ?? '') ?></strong></span>
                <a class="btn btn-outline btn-sm" href="<?= e(url('home')) ?>">Public Site</a>
            </div>
        </header>

        <main id="main-content" class="dash-content">
            <?php View::partial('flash', ['flash' => $flash]); ?>
            <?= $content ?>
        </main>
    </div>
</div>

<script src="<?= e(asset('js/main.js')) ?>" defer></script>
<?php if ($role === 'customer'): ?>
    <script src="<?= e(asset('js/customer.js')) ?>" defer></script>
<?php elseif ($role === 'technician'): ?>
    <script src="<?= e(asset('js/technician.js')) ?>" defer></script>
<?php elseif ($role === 'admin'): ?>
    <script src="<?= e(asset('js/admin.js')) ?>" defer></script>
<?php endif; ?>
</body>
</html>
