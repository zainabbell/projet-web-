<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Account — HomeCare') ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/variables.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/auth.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/responsive.css')) ?>">
</head>
<body class="auth-page">
<a class="skip-link" href="#main-content">Skip to main content</a>

<header class="auth-topbar">
    <a class="brand" href="<?= e(url('home')) ?>">
        <span class="brand-mark" aria-hidden="true">HC</span>
        <span>HomeCare</span>
    </a>
    <a class="back-link" href="<?= e(url('home')) ?>">← Back to Home</a>
</header>

<main id="main-content" class="auth-main">
    <div class="auth-card">
        <?php View::partial('flash', ['flash' => $flash]); ?>
        <?= $content ?>
    </div>
</main>

<script src="<?= e(asset('js/main.js')) ?>" defer></script>
</body>
</html>
