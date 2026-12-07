<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'HomeCare') ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/variables.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/responsive.css')) ?>">
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>

<header class="site-header">
    <div class="container nav-bar" id="public-nav-bar">
        <a class="brand" href="<?= e(url('home')) ?>">
            <span class="brand-mark" aria-hidden="true">HC</span>
            <span>HomeCare</span>
        </a>

        <button type="button" class="nav-toggle" id="public-nav-toggle" aria-expanded="false" aria-controls="public-nav-links" aria-label="Toggle navigation menu">
            ☰
        </button>

        <ul class="nav-links" id="public-nav-links">
            <li><a href="<?= e(url('home')) ?>" class="<?= $currentRoute === 'home' ? 'active' : '' ?>">Home</a></li>
            <li><a href="<?= e(url('services')) ?>" class="<?= $currentRoute === 'services' ? 'active' : '' ?>">Services</a></li>
            <li><a href="<?= e(url('about')) ?>" class="<?= $currentRoute === 'about' ? 'active' : '' ?>">About</a></li>
            <li><a href="<?= e(url('contact')) ?>" class="<?= $currentRoute === 'contact' ? 'active' : '' ?>">Contact</a></li>
        </ul>

        <div class="nav-actions">
            <?php if ($currentUser): ?>
                <a class="btn btn-primary btn-sm" href="<?= e(url(role_dashboard_route($currentUser['role']))) ?>">
                    Go to Dashboard
                </a>
            <?php else: ?>
                <a class="btn btn-outline btn-sm" href="<?= e(url('login')) ?>">Sign In</a>
                <a class="btn btn-teal btn-sm" href="<?= e(url('register')) ?>">Get Started</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main id="main-content">
    <?php if (!empty($flash)): ?>
        <div class="container" style="padding-top: 1.25rem;">
            <?php View::partial('flash', ['flash' => $flash]); ?>
        </div>
    <?php endif; ?>

    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <h3>HomeCare</h3>
                <p>One trusted partner for every home maintenance need. Verified specialists, intelligent technician matching, transparent pricing, and conflict-free scheduling.</p>
            </div>
            <div>
                <h3>Platform</h3>
                <ul>
                    <li><a href="<?= e(url('services')) ?>">Service Catalog</a></li>
                    <li><a href="<?= e(url('about')) ?>">How HomeCare Works</a></li>
                    <li><a href="<?= e(url('register')) ?>">Customer Registration</a></li>
                    <li><a href="<?= e(url('login')) ?>">Client &amp; Staff Login</a></li>
                </ul>
            </div>
            <div>
                <h3>Contact Desk</h3>
                <ul>
                    <li>18 Avenue Habib Bourguiba, Tunis</li>
                    <li>support@homecare.tn</li>
                    <li>+216 71 200 100</li>
                    <li><a href="<?= e(url('contact')) ?>">Send an Inquiry</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> HomeCare. All rights reserved.</span>
            <span>Built with HTML5, CSS3, Vanilla JS, PHP 8 &amp; MySQL PDO</span>
        </div>
    </div>
</footer>

<script src="<?= e(asset('js/main.js')) ?>" defer></script>
</body>
</html>
