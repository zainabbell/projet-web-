<?php
declare(strict_types=1);

/**
 * View
 * Minimal template engine rendering PHP view files inside shared layouts.
 */
class View
{
    public static function render(string $template, array $data = [], string $layout = 'public'): void
    {
        $viewPath = BASE_PATH . '/app/views/' . $template . '.php';
        $layoutPath = BASE_PATH . '/app/views/layouts/' . $layout . '.php';

        if (!is_file($viewPath)) {
            throw new RuntimeException("View not found: {$template}");
        }

        // Shared template context
        $data['currentUser'] = current_user();
        $data['flash'] = get_flash();
        $data['csrfToken'] = csrf_token();
        $data['currentRoute'] = trim((string) ($_GET['route'] ?? 'home'), '/');

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewPath;
        $content = ob_get_clean();

        if ($layout !== '' && is_file($layoutPath)) {
            require $layoutPath;
        } else {
            echo $content;
        }
    }

    public static function partial(string $partial, array $data = []): void
    {
        $partialPath = BASE_PATH . '/app/views/partials/' . $partial . '.php';
        if (!is_file($partialPath)) {
            return;
        }
        extract($data, EXTR_SKIP);
        require $partialPath;
    }
}
