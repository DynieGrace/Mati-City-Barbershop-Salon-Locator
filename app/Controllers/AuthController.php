<?php
declare(strict_types=1);

namespace App\Controllers;

final class AuthController
{
    public static function showLogin(): void
    {
        if (is_logged_in()) {
            redirect(dashboard_url());
        }
        view('auth/login', [
            'pageTitle' => 'Sign in — ' . config('name'),
            'bodyClass' => 'page-auth',
            'errors'    => [],
            'values'    => ['email' => '', 'next' => safe_next((string) query('next'))],
        ], 'auth');
    }

    public static function login(): void
    {
        if (is_logged_in()) {
            redirect(dashboard_url());
        }
        require_csrf();

        $email = strtolower((string) post('email'));
        $password = (string) post('password');
        $next = safe_next((string) post('next'));

        $errors = validate(['email' => $email, 'password' => $password], [
            'email'    => 'required|email|max:150',
            'password' => 'required',
        ]);

        // Lightweight brute-force throttle (per session).
        $attempts = $_SESSION['_login_attempts'] ?? ['count' => 0, 'time' => 0];
        if ($attempts['count'] >= 5 && (time() - (int) $attempts['time']) < 60) {
            $wait = 60 - (time() - (int) $attempts['time']);
            $errors['email'] = 'Too many attempts. Please wait ' . $wait . ' seconds and try again.';
        }

        if ($errors === []) {
            $stmt = db()->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $_SESSION['_login_attempts'] = ['count' => (int) $attempts['count'] + 1, 'time' => time()];
                $errors['email'] = 'The email or password is incorrect.';
            } elseif ($user['status'] !== 'active') {
                $errors['email'] = 'This account has been suspended. Please contact the administrator.';
            }
        }

        if ($errors !== []) {
            view('auth/login', [
                'pageTitle' => 'Sign in — ' . config('name'),
                'bodyClass' => 'page-auth',
                'errors'    => $errors,
                'values'    => ['email' => $email, 'next' => $next],
            ], 'auth');
            return;
        }

        unset($_SESSION['_login_attempts']);
        login_user($user);

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $stmt = db()->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
            $stmt->execute([':hash' => password_hash($password, PASSWORD_DEFAULT), ':id' => (int) $user['id']]);
        }

        flash('success', 'Welcome back, ' . $user['name'] . '!');

        if ($next !== '') {
            redirect($next);
        }
        redirect(dashboard_url($user));
    }

    public static function showRegister(): void
    {
        if (is_logged_in()) {
            redirect(dashboard_url());
        }
        view('auth/register', [
            'pageTitle' => 'Create an account — ' . config('name'),
            'bodyClass' => 'page-auth',
            'errors'    => [],
            'values'    => ['name' => '', 'email' => '', 'phone' => ''],
        ], 'auth');
    }

    public static function register(): void
    {
        if (is_logged_in()) {
            redirect(dashboard_url());
        }
        require_csrf();

        $values = [
            'name'     => (string) post('name'),
            'email'    => strtolower((string) post('email')),
            'phone'    => (string) post('phone'),
            'password' => (string) post('password'),
            'password_confirmation' => (string) post('password_confirmation'),
            'terms'    => (string) post('terms'),
        ];

        $errors = validate($values, [
            'name'     => 'required|max:100',
            'email'    => 'required|email|max:150',
            'phone'    => 'nullable|max:30',
            'password' => 'required|max:200',
            'password_confirmation' => 'required|same:password',
            'terms'    => 'accepted',
        ]);

        if (isset($errors['password_confirmation']) && $values['password'] === $values['password_confirmation']) {
            unset($errors['password_confirmation']);
        }
        if (mb_strlen($values['password']) < 8) {
            $errors['password'] = 'Your password must be at least 8 characters.';
        }
        if (!isset($errors['email']) && self::emailExists($values['email'])) {
            $errors['email'] = 'An account with this email already exists.';
        }

        if ($errors !== []) {
            view('auth/register', [
                'pageTitle' => 'Create an account — ' . config('name'),
                'bodyClass' => 'page-auth',
                'errors'    => $errors,
                'values'    => $values,
            ], 'auth');
            return;
        }

        $stmt = db()->prepare(
            'INSERT INTO users (name, email, password_hash, role, phone, status, created_at)
             VALUES (:name, :email, :hash, :role, :phone, :status, :created)'
        );

        try {
            $stmt->execute([
                ':name'    => $values['name'],
                ':email'   => $values['email'],
                ':hash'    => password_hash($values['password'], PASSWORD_DEFAULT),
                ':role'    => 'customer',
                ':phone'   => $values['phone'] !== '' ? $values['phone'] : null,
                ':status'  => 'active',
                ':created' => now_utc(),
            ]);
        } catch (\Throwable $e) {
            error_log('Customer registration failed: ' . $e->getMessage());
            flash('error', 'We could not create your account. Please try again.');
            redirect('/register');
        }

        $userId = (int) db()->lastInsertId();
        $stmt = db()->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();
        login_user($user);

        flash('success', 'Welcome to Mati City Barbershop & Salon Locator! Your account is ready.');
        redirect('/shops');
    }

    public static function showOwnerRegister(): void
    {
        if (is_logged_in()) {
            redirect(dashboard_url());
        }
        view('auth/owner-register', [
            'pageTitle' => 'List your shop — ' . config('name'),
            'bodyClass' => 'page-auth',
            'errors'    => [],
            'values'    => ['owner_name' => '', 'email' => '', 'contact_number' => '', 'business_permit' => ''],
        ], 'auth');
    }

    public static function ownerRegister(): void
    {
        if (is_logged_in()) {
            redirect(dashboard_url());
        }
        require_csrf();

        $values = [
            'owner_name'      => (string) post('owner_name'),
            'email'           => strtolower((string) post('email')),
            'contact_number'  => (string) post('contact_number'),
            'business_permit' => (string) post('business_permit'),
            'password'        => (string) post('password'),
            'password_confirmation' => (string) post('password_confirmation'),
            'terms'           => (string) post('terms'),
        ];

        $errors = validate($values, [
            'owner_name'     => 'required|max:100',
            'email'          => 'required|email|max:150',
            'contact_number' => 'required|max:30',
            'business_permit'=> 'nullable|max:80',
            'password'       => 'required|max:200',
            'password_confirmation' => 'required|same:password',
            'terms'          => 'accepted',
        ]);

        if (mb_strlen($values['password']) < 8) {
            $errors['password'] = 'Your password must be at least 8 characters.';
        }
        if (!isset($errors['email']) && self::emailExists($values['email'])) {
            $errors['email'] = 'An account with this email already exists.';
        }

        if ($errors !== []) {
            view('auth/owner-register', [
                'pageTitle' => 'List your shop — ' . config('name'),
                'bodyClass' => 'page-auth',
                'errors'    => $errors,
                'values'    => $values,
            ], 'auth');
            return;
        }

        $pdo = db();
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash, role, phone, status, created_at)
                 VALUES (:name, :email, :hash, :role, :phone, :status, :created)'
            );
            $stmt->execute([
                ':name'    => $values['owner_name'],
                ':email'   => $values['email'],
                ':hash'    => password_hash($values['password'], PASSWORD_DEFAULT),
                ':role'    => 'owner',
                ':phone'   => $values['contact_number'],
                ':status'  => 'active',
                ':created' => now_utc(),
            ]);
            $userId = (int) $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                'INSERT INTO shop_owners
                    (user_id, owner_name, contact_number, business_permit, approval_status, created_at, updated_at)
                 VALUES (:user_id, :owner_name, :contact, :permit, :status, :created, :updated)'
            );
            $stmt->execute([
                ':user_id'    => $userId,
                ':owner_name' => $values['owner_name'],
                ':contact'    => $values['contact_number'],
                ':permit'     => $values['business_permit'] !== '' ? $values['business_permit'] : null,
                ':status'     => 'pending',
                ':created'    => now_utc(),
                ':updated'    => now_utc(),
            ]);

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Owner registration failed: ' . $e->getMessage());
            flash('error', 'We could not create your owner account. Please try again.');
            redirect('/list-your-shop');
        }

        $stmt = db()->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();
        login_user($user);

        flash('info', 'Your owner account is pending admin verification. You can prepare your shop details in the meantime.');
        redirect('/owner');
    }

    public static function logout(): void
    {
        require_csrf();
        logout_user();
        flash('success', 'You have been signed out.');
        redirect('/');
    }

    private static function emailExists(string $email): bool
    {
        $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);
        return (int) $stmt->fetchColumn() > 0;
    }
}
