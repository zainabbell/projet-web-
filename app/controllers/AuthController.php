<?php
declare(strict_types=1);

class AuthController
{
    public function showLogin(): void
    {
        View::render('auth/login', [
            'pageTitle' => 'Sign In — HomeCare',
            'errors'    => [],
            'old'       => [],
        ], 'auth');
    }

    public function login(): void
    {
        $v = new Validator($_POST);
        $v->required('email', 'Email')->email('email')
          ->required('password', 'Password');

        if (!$v->passes()) {
            View::render('auth/login', [
                'pageTitle' => 'Sign In — HomeCare',
                'errors'    => $v->errors(),
                'old'       => $_POST,
            ], 'auth');
            return;
        }

        $email = $v->value('email');
        $password = (string) ($_POST['password'] ?? '');
        $user = User::findByEmail($email);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            View::render('auth/login', [
                'pageTitle' => 'Sign In — HomeCare',
                'errors'    => ['general' => 'Invalid email address or password.'],
                'old'       => ['email' => $email],
            ], 'auth');
            return;
        }

        if ((int) $user['is_active'] !== 1) {
            View::render('auth/login', [
                'pageTitle' => 'Sign In — HomeCare',
                'errors'    => ['general' => 'This account is currently deactivated. Please contact an administrator.'],
                'old'       => ['email' => $email],
            ], 'auth');
            return;
        }

        // Prevent session fixation
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'        => (int) $user['id'],
            'full_name' => $user['full_name'],
            'email'     => $user['email'],
            'phone'     => $user['phone'],
            'role'      => $user['role'],
        ];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
        redirect(role_dashboard_route($user['role']));
    }

    public function showRegister(): void
    {
        View::render('auth/register', [
            'pageTitle' => 'Create Customer Account — HomeCare',
            'errors'    => [],
            'old'       => [],
        ], 'auth');
    }

    public function register(): void
    {
        $v = new Validator($_POST);
        $v->required('full_name', 'Full name')->minLength('full_name', 3, 'Full name')->maxLength('full_name', 120, 'Full name')
          ->required('email', 'Email')->email('email')->maxLength('email', 180, 'Email')
          ->required('phone', 'Phone number')->phone('phone', 'Phone number')
          ->required('password', 'Password')->minLength('password', 8, 'Password')
          ->required('password_confirm', 'Confirm password')
          ->matches('password_confirm', 'password', 'Passwords do not match.');

        $email = $v->value('email');
        if ($email !== '' && User::findByEmail($email)) {
            $v->addError('email', 'An account with this email already exists.');
        }

        if (!$v->passes()) {
            View::render('auth/register', [
                'pageTitle' => 'Create Customer Account — HomeCare',
                'errors'    => $v->errors(),
                'old'       => $_POST,
            ], 'auth');
            return;
        }

        $userId = User::createCustomer(
            $v->value('full_name'),
            $email,
            (string) ($_POST['password'] ?? ''),
            $v->value('phone')
        );

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'        => $userId,
            'full_name' => $v->value('full_name'),
            'email'     => strtolower($email),
            'phone'     => $v->value('phone'),
            'role'      => 'customer',
        ];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        set_flash('success', 'Your HomeCare account has been created. Add your first property to get started!');
        redirect('customer/dashboard');
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        session_start();
        set_flash('success', 'You have been signed out safely.');
        redirect('home');
    }

    public function showProfile(): void
    {
        $user = User::findById((int) current_user()['id']);
        View::render('auth/profile', [
            'pageTitle' => 'My Account & Security — HomeCare',
            'user'      => $user,
            'errors'    => [],
            'pwErrors'  => [],
        ], 'dashboard');
    }

    public function updateProfile(): void
    {
        $userId = (int) current_user()['id'];
        $v = new Validator($_POST);
        $v->required('full_name', 'Full name')->minLength('full_name', 3, 'Full name')->maxLength('full_name', 120, 'Full name')
          ->required('phone', 'Phone number')->phone('phone', 'Phone number');

        if (!$v->passes()) {
            $user = User::findById($userId);
            $user['full_name'] = $v->value('full_name');
            $user['phone'] = $v->value('phone');
            View::render('auth/profile', [
                'pageTitle' => 'My Account & Security — HomeCare',
                'user'      => $user,
                'errors'    => $v->errors(),
                'pwErrors'  => [],
            ], 'dashboard');
            return;
        }

        User::updateProfile($userId, $v->value('full_name'), $v->value('phone'));
        $_SESSION['user']['full_name'] = $v->value('full_name');
        $_SESSION['user']['phone'] = $v->value('phone');

        set_flash('success', 'Profile information updated.');
        redirect('profile');
    }

    public function changePassword(): void
    {
        $userId = (int) current_user()['id'];
        $user = User::findById($userId);

        $v = new Validator($_POST);
        $v->required('current_password', 'Current password')
          ->required('new_password', 'New password')->minLength('new_password', 8, 'New password')
          ->required('confirm_password', 'Confirm password')
          ->matches('confirm_password', 'new_password', 'New passwords do not match.');

        $currentPw = (string) ($_POST['current_password'] ?? '');
        if ($currentPw !== '' && !password_verify($currentPw, $user['password_hash'])) {
            $v->addError('current_password', 'Your current password is incorrect.');
        }

        if (!$v->passes()) {
            View::render('auth/profile', [
                'pageTitle' => 'My Account & Security — HomeCare',
                'user'      => $user,
                'errors'    => [],
                'pwErrors'  => $v->errors(),
            ], 'dashboard');
            return;
        }

        User::updatePassword($userId, (string) ($_POST['new_password'] ?? ''));
        session_regenerate_id(true);
        set_flash('success', 'Password changed successfully.');
        redirect('profile');
    }
}
