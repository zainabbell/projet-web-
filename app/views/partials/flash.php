<?php if (!empty($flash)): ?>
    <?php
    $type = $flash['type'] ?? 'info';
    $alertClass = match ($type) {
        'success' => 'alert-success',
        'error'   => 'alert-error',
        'warning' => 'alert-warning',
        default   => 'alert-info',
    };
    ?>
    <div class="alert <?= e($alertClass) ?>" role="status" aria-live="polite">
        <?= e($flash['message'] ?? '') ?>
    </div>
<?php endif; ?>
