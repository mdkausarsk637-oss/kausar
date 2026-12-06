<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Mailer;
use App\Services\WalletService;
use PDOException;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        $this->render('auth/login');
    }

    public function login(): void
    {
        $email = strtolower($this->input('email', 190));
        $password = (string) ($_POST['password'] ?? '');
        $pdo = Database::pdo();

        $recent = $pdo->prepare(
            'SELECT COUNT(*) FROM login_logs WHERE email = ? AND success = 0 AND created_at > NOW() - INTERVAL ? MINUTE'
        );
        $recent->execute([$email, (int) config('app.login.window_minutes')]);
        if ((int) $recent->fetchColumn() >= (int) config('app.login.max_attempts')) {
            flash('error', 'Too many failed attempts. Try again in a few minutes.');
            redirect('/login');
        }

        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND deleted_at IS NULL');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        $ok = $user && password_verify($password, $user['password_hash']);

        $pdo->prepare('INSERT INTO login_logs (user_id, email, ip, success, created_at) VALUES (?, ?, ?, ?, NOW())')
            ->execute([$user['id'] ?? null, $email, $_SERVER['REMOTE_ADDR'] ?? null, $ok ? 1 : 0]);

        if (!$ok) {
            flash('error', 'Invalid email or password.');
            redirect('/login');
        }
        if ($user['status'] !== 'active') {
            flash('error', 'This account is suspended. Contact support.');
            redirect('/login');
        }

        Auth::login((int) $user['id']);
        redirect('/dashboard');
    }

    public function showRegister(): void
    {
        $this->render('auth/register');
    }

    public function register(): void
    {
        $name = $this->input('name', 120);
        $email = strtolower($this->input('email', 190));
        $password = (string) ($_POST['password'] ?? '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Enter your name and a valid email address.');
            redirect('/register');
        }
        if (mb_strlen($password) < 10) {
            flash('error', 'Password must be at least 10 characters.');
            redirect('/register');
        }
        if (!isset($_POST['terms'])) {
            flash('error', 'You must accept the terms and conditions.');
            redirect('/register');
        }

        $token = bin2hex(random_bytes(32));
        $pdo = Database::pdo();
        try {
            $pdo->prepare(
                "INSERT INTO users (name, email, password_hash, role, status, email_verify_hash, created_at, updated_at)
                 VALUES (?, ?, ?, 'user', 'active', ?, NOW(), NOW())"
            )->execute([
                $name,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                hash('sha256', $token),
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                flash('error', 'An account with this email already exists.');
                redirect('/register');
            }
            throw $e;
        }

        $userId = (int) $pdo->lastInsertId();
        WalletService::ensureWallet($pdo, $userId);
        Mailer::send($email, 'Verify your SOCIAL REWARD PRO email', "Confirm your email:\n" . url('/verify-email?token=' . $token));

        Auth::login($userId);
        flash('success', 'Account created. Check your email to verify your address.');
        redirect('/dashboard');
    }

    public function verifyEmail(): void
    {
        $token = $this->input('token', 128);
        $stmt = Database::pdo()->prepare(
            'UPDATE users SET email_verified_at = NOW(), email_verify_hash = NULL
             WHERE email_verify_hash = ? AND email_verified_at IS NULL'
        );
        $stmt->execute([hash('sha256', $token)]);
        flash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Email verified.' : 'This verification link is invalid or already used.');
        redirect(Auth::check() ? '/dashboard' : '/login');
    }

    public function logout(): void
    {
        Auth::logout();
        flash('success', 'You have been signed out.');
        redirect('/login');
    }

    public function showForgot(): void
    {
        $this->render('auth/forgot');
    }

    public function sendReset(): void
    {
        $email = strtolower($this->input('email', 190));
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND deleted_at IS NULL');
        $stmt->execute([$email]);
        if ($id = $stmt->fetchColumn()) {
            $token = bin2hex(random_bytes(32));
            $pdo->prepare('UPDATE users SET password_reset_hash = ?, password_reset_expires_at = NOW() + INTERVAL 1 HOUR WHERE id = ?')
                ->execute([hash('sha256', $token), $id]);
            Mailer::send($email, 'Reset your password', "Reset link (valid 1 hour):\n" . url('/reset-password?token=' . $token));
        }
        // Same message whether or not the account exists, to prevent enumeration.
        flash('success', 'If that email is registered, a reset link has been sent.');
        redirect('/forgot-password');
    }

    public function showReset(): void
    {
        $this->render('auth/reset', ['token' => $this->input('token', 128)]);
    }

    public function resetPassword(): void
    {
        $token = $this->input('token', 128);
        $password = (string) ($_POST['password'] ?? '');
        if (mb_strlen($password) < 10) {
            flash('error', 'Password must be at least 10 characters.');
            redirect('/reset-password?token=' . urlencode($token));
        }
        $pdo = Database::pdo();
        $stmt = $pdo->prepare(
            'UPDATE users SET password_hash = ?, password_reset_hash = NULL, password_reset_expires_at = NULL, updated_at = NOW()
             WHERE password_reset_hash = ? AND password_reset_expires_at > NOW()'
        );
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), hash('sha256', $token)]);
        if ($stmt->rowCount() === 0) {
            flash('error', 'This reset link is invalid or has expired.');
            redirect('/forgot-password');
        }
        flash('success', 'Password updated. Please sign in.');
        redirect('/login');
    }
}
