<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $q = fn (string $sql): int => (int) Database::pdo()->query($sql)->fetchColumn();

        $stats = [
            'Total users' => $q('SELECT COUNT(*) FROM users WHERE deleted_at IS NULL'),
            'Active users' => $q("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND status = 'active'"),
            'Verified users' => $q('SELECT COUNT(*) FROM users WHERE email_verified_at IS NOT NULL'),
            'Suspended users' => $q("SELECT COUNT(*) FROM users WHERE status = 'suspended'"),
            'Registrations today' => $q('SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()'),
            'Wallet liability (paise)' => $q('SELECT COALESCE(SUM(available_minor + pending_minor), 0) FROM wallets'),
            'Submissions awaiting review' => $q("SELECT COUNT(*) FROM task_submissions WHERE status = 'submitted'"),
            'Open withdrawals' => $q("SELECT COUNT(*) FROM withdrawal_requests WHERE status IN ('pending','under_review','approved','processing')"),
            'Completed withdrawals' => $q("SELECT COUNT(*) FROM withdrawal_requests WHERE status = 'completed'"),
            'Total orders' => $q('SELECT COUNT(*) FROM orders'),
            'Active tasks' => $q("SELECT COUNT(*) FROM tasks WHERE status = 'published' AND deleted_at IS NULL"),
        ];

        $this->render('admin/dashboard', ['stats' => $stats]);
    }
}
