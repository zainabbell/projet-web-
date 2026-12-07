<?php
declare(strict_types=1);

/**
 * AuthMiddleware
 * Server-side authentication and role-based authorization checks
 * (Mandatory Security Rule 3).
 */
class AuthMiddleware
{
    public static function requireGuest(string $route = ''): void
    {
        if (is_logged_in()) {
            $user = current_user();
            redirect(role_dashboard_route($user['role']));
        }
    }

    public static function requireAuth(string $route = ''): void
    {
        if (!is_logged_in()) {
            if (str_starts_with($route, 'api/')) {
                json_response(['success' => false, 'error' => 'Authentication required.'], 401);
            }
            set_flash('warning', 'Please sign in to access that page.');
            redirect('login');
        }

        // Re-verify active status in DB so deactivated accounts lose access immediately
        $sessionUser = current_user();
        $dbUser = User::findById((int) $sessionUser['id']);
        if (!$dbUser || (int) $dbUser['is_active'] !== 1) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }
            session_destroy();
            session_start();

            if (str_starts_with($route, 'api/')) {
                json_response(['success' => false, 'error' => 'Account is inactive.'], 403);
            }
            set_flash('error', 'Your account has been deactivated. Please contact an administrator.');
            redirect('login');
        }

        // Keep session info synced
        $_SESSION['user'] = [
            'id'        => (int) $dbUser['id'],
            'full_name' => $dbUser['full_name'],
            'email'     => $dbUser['email'],
            'phone'     => $dbUser['phone'],
            'role'      => $dbUser['role'],
        ];
    }

    public static function requireRole(array $roles, string $route = ''): void
    {
        self::requireAuth($route);
        $user = current_user();

        if (!in_array($user['role'], $roles, true)) {
            if (str_starts_with($route, 'api/')) {
                json_response(['success' => false, 'error' => 'Access forbidden for your role.'], 403);
            }
            http_response_code(403);
            View::render('errors/error', [
                'pageTitle' => 'Access Denied',
                'code'      => 403,
                'title'     => 'Access Denied',
                'message'   => 'You do not have permission to view or modify this resource.',
            ], 'dashboard');
            exit;
        }
    }
}
