<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;
use App\Services\AuthService;
use PDO;
use RuntimeException;

final class AuthController
{
    public function __construct(private PDO $pdo, private AuthService $auth)
    {
    }

    public function showRegister(): void
    {
        View::render('auth/register', ['csrf' => Session::csrfToken(), 'errors' => [], 'old' => []]);
    }

    public function register(): void
    {
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            exit('Invalid or expired form. Please reload and try again.');
        }

        $old = [
            'full_name' => trim((string) ($_POST['full_name'] ?? '')),
            'email'     => trim((string) ($_POST['email'] ?? '')),
            'phone'     => trim((string) ($_POST['phone'] ?? '')),
            'country'   => trim((string) ($_POST['country'] ?? '')),
        ];
        $password = (string) ($_POST['password'] ?? '');
        $confirm  = (string) ($_POST['password_confirmation'] ?? '');

        $errors = [];
        if ($old['full_name'] === '' || mb_strlen($old['full_name']) > 120) {
            $errors[] = 'Enter your full name.';
        }
        if (filter_var($old['email'], FILTER_VALIDATE_EMAIL) === false || mb_strlen($old['email']) > 190) {
            $errors[] = 'Enter a valid email address.';
        }
        if ($old['country'] === '' || mb_strlen($old['country']) > 80) {
            $errors[] = 'Enter your country.';
        }
        if (strlen($password) < 10) {
            $errors[] = 'Password must be at least 10 characters.';
        }
        if (!hash_equals($password, $confirm)) {
            $errors[] = 'Passwords do not match.';
        }

        if ($errors === []) {
            try {
                $this->auth->register($old + ['password' => $password]);
                Session::flash('success', 'Account created. Please sign in.');
                View::redirect('/login');
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }

        View::render('auth/register', ['csrf' => Session::csrfToken(), 'errors' => $errors, 'old' => $old]);
    }

    public function showLogin(): void
    {
        View::render('auth/login', [
            'csrf'    => Session::csrfToken(),
            'error'   => null,
            'success' => Session::flash('success'),
        ]);
    }

    public function login(): void
    {
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            exit('Invalid or expired form. Please reload and try again.');
        }

        $error = null;
        try {
            $userId = $this->auth->attempt(
                (string) ($_POST['email'] ?? ''),
                (string) ($_POST['password'] ?? ''),
                (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0')
            );
            if ($userId === null) {
                // Same message for unknown email and wrong password, to avoid account enumeration.
                $error = 'Invalid email or password.';
            } else {
                Session::login($userId);
                View::redirect('/dashboard');
            }
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }

        View::render('auth/login', ['csrf' => Session::csrfToken(), 'error' => $error, 'success' => null]);
    }

    public function logout(): void
    {
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            exit('Invalid or expired form.');
        }
        Session::destroy();
        View::redirect('/login');
    }
}
