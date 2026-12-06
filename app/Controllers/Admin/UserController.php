<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\View;
use App\Services\AuditLog;
use App\Services\WalletService;
use DomainException;

final class UserController extends Controller
{
    private const ROLES = ['user', 'moderator', 'support', 'admin', 'super_admin'];
    private const ADMIN_ROLES = ['moderator', 'support', 'admin', 'super_admin'];

    public function index(): void
    {
        $q = $this->input('q', 100);
        $status = $this->input('status', 20);
        $role = $this->input('role', 20);

        $where = ['deleted_at IS NULL'];
        $params = [];
        if ($q !== '') {
            $where[] = '(email LIKE ? OR name LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }
        if (in_array($status, ['active', 'suspended'], true)) {
            $where[] = 'status = ?';
            $params[] = $status;
        }
        if (in_array($role, self::ROLES, true)) {
            $where[] = 'role = ?';
            $params[] = $role;
        }

        $this->renderAdmin('admin/users/index', [
            'title' => 'Users',
            'rows' => $this->rows(
                'SELECT id, name, email, role, status, email_verified_at, created_at FROM users
                 WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC LIMIT 200',
                $params
            ),
            'q' => $q,
            'status' => $status,
            'role' => $role,
        ]);
    }

    public function show(): void
    {
        $id = $this->intInput('id');
        $stmt = Database::pdo()->prepare(
            'SELECT id, name, email, phone, role, status, upi_id, email_verified_at, created_at
             FROM users WHERE id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        if (!$user) {
            View::render('errors/404', [], 404);
            return;
        }

        $this->renderAdmin('admin/users/show', [
            'title' => 'User ' . $user['email'],
            'user' => $user,
            'balances' => WalletService::balances($id),
            'logins' => $this->rows('SELECT ip, success, created_at FROM login_logs WHERE user_id = ? ORDER BY id DESC LIMIT 20', [$id]),
            'sessions' => $this->rows('SELECT ip, user_agent, last_seen_at, revoked_at FROM user_sessions WHERE user_id = ? ORDER BY last_seen_at DESC LIMIT 20', [$id]),
            'submissions' => $this->rows('SELECT s.status, s.created_at, t.title FROM task_submissions s JOIN tasks t ON t.id = s.task_id WHERE s.user_id = ? ORDER BY s.id DESC LIMIT 20', [$id]),
            'withdrawals' => $this->rows('SELECT reference, amount_minor, status, created_at FROM withdrawal_requests WHERE user_id = ? ORDER BY id DESC LIMIT 20', [$id]),
            'referrals' => $this->rows('SELECT r.status, r.created_at, u.email FROM referrals r JOIN users u ON u.id = r.referred_user_id WHERE r.referrer_id = ? ORDER BY r.id DESC LIMIT 20', [$id]),
        ]);
    }

    public function suspend(): void
    {
        $id = $this->intInput('id');
        $this->attempt(function () use ($id) {
            $reason = $this->input('reason', 300);
            if (mb_strlen($reason) < 5) {
                throw new DomainException('Give a reason of at least 5 characters.');
            }
            $this->guardTarget($id);
            Database::pdo()->prepare("UPDATE users SET status = 'suspended', updated_at = NOW() WHERE id = ?")->execute([$id]);
            Database::pdo()->prepare('UPDATE user_sessions SET revoked_at = NOW() WHERE user_id = ? AND revoked_at IS NULL')->execute([$id]);
            AuditLog::record(Auth::id(), 'user.suspended', 'user', $id, ['reason' => $reason]);
        }, 'User suspended and sessions revoked.', '/admin/users/show?id=' . $id);
    }

    public function reactivate(): void
    {
        $id = $this->intInput('id');
        $this->attempt(function () use ($id) {
            $this->guardTarget($id);
            Database::pdo()->prepare("UPDATE users SET status = 'active', updated_at = NOW() WHERE id = ?")->execute([$id]);
            AuditLog::record(Auth::id(), 'user.reactivated', 'user', $id);
        }, 'User reactivated.', '/admin/users/show?id=' . $id);
    }

    public function setRole(): void
    {
        $id = $this->intInput('id');
        $this->attempt(function () use ($id) {
            $this->requireRole(['super_admin']);
            $role = $this->input('role', 20);
            if (!in_array($role, self::ROLES, true)) {
                throw new DomainException('Unknown role.');
            }
            if ($id === Auth::id()) {
                throw new DomainException('You cannot change your own role.');
            }
            $old = $this->loadUser($id)['role'];
            Database::pdo()->prepare('UPDATE users SET role = ?, updated_at = NOW() WHERE id = ?')->execute([$role, $id]);
            AuditLog::record(Auth::id(), 'user.role_changed', 'user', $id, ['from' => $old, 'to' => $role]);
        }, 'Role updated.', '/admin/users/show?id=' . $id);
    }

    public function verify(): void
    {
        $id = $this->intInput('id');
        $this->attempt(function () use ($id) {
            $this->loadUser($id);
            Database::pdo()->prepare('UPDATE users SET email_verified_at = COALESCE(email_verified_at, NOW()), email_verify_hash = NULL WHERE id = ?')->execute([$id]);
            AuditLog::record(Auth::id(), 'user.verified', 'user', $id);
        }, 'User marked as verified.', '/admin/users/show?id=' . $id);
    }

    public function resetSecurity(): void
    {
        $id = $this->intInput('id');
        $this->attempt(function () use ($id) {
            $this->guardTarget($id);
            $pdo = Database::pdo();
            $pdo->prepare('UPDATE users SET password_reset_hash = NULL, password_reset_expires_at = NULL WHERE id = ?')->execute([$id]);
            $pdo->prepare('UPDATE user_sessions SET revoked_at = NOW() WHERE user_id = ? AND revoked_at IS NULL')->execute([$id]);
            AuditLog::record(Auth::id(), 'user.security_reset', 'user', $id);
        }, 'Security reset: pending reset links cancelled and sessions revoked.', '/admin/users/show?id=' . $id);
    }

    /** Blocks self-changes and stops non-super admins from touching administrator accounts. */
    private function guardTarget(int $id): void
    {
        if ($id === Auth::id()) {
            throw new DomainException('You cannot change your own account status here.');
        }
        $target = $this->loadUser($id);
        if (in_array($target['role'], self::ADMIN_ROLES, true) && !Auth::hasRole(['super_admin'])) {
            throw new DomainException('Only a Super Admin can change an administrator account.');
        }
    }

    private function loadUser(int $id): array
    {
        $stmt = Database::pdo()->prepare('SELECT id, role FROM users WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        if (!$user) {
            throw new DomainException('User not found.');
        }
        return $user;
    }
}
