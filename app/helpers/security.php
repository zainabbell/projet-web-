<?php
declare(strict_types=1);

/**
 * Security, Session, CSRF, Escaping, and Navigation Helpers
 */

/**
 * Escape all HTML output (Mandatory Security Rule 1).
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_config(string $section, string $key, mixed $default = null): mixed
{
    global $config;
    return $config[$section][$key] ?? $default;
}

function url(string $route = 'home', array $params = []): string
{
    $base = rtrim((string) app_config('app', 'base_url', ''), '/');
    $query = array_merge(['route' => trim($route, '/')], $params);
    return $base . '/index.php?' . http_build_query($query);
}

function asset(string $path): string
{
    $base = rtrim((string) app_config('app', 'base_url', ''), '/');
    return $base . '/public/assets/' . ltrim($path, '/');
}

function redirect(string $route, array $params = []): never
{
    header('Location: ' . url($route, $params));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = (string) ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $expected = (string) ($_SESSION['csrf_token'] ?? '');

    if ($expected === '' || !hash_equals($expected, $submitted)) {
        http_response_code(403);
        View::render('errors/error', [
            'pageTitle' => 'Invalid Security Token',
            'code'      => 403,
            'title'     => 'Security verification failed',
            'message'   => 'Your form session expired or the security token is invalid. Please go back, refresh the page, and try again.',
        ], 'public');
        exit;
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']['id']);
}

function role_dashboard_route(string $role): string
{
    return match ($role) {
        'admin'      => 'admin/dashboard',
        'technician' => 'technician/dashboard',
        default      => 'customer/dashboard',
    };
}

function json_response(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}
