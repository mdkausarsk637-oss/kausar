<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Services\WalletService;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $uid = Auth::id();
        $pdo = Database::pdo();
        $balances = WalletService::balances($uid);

        $lifetime = $pdo->prepare(
            "SELECT COALESCE(SUM(le.credit_minor), 0) FROM ledger_entries le
             JOIN wallet_transactions wt ON wt.reference = le.reference
             WHERE wt.user_id = ? AND wt.type = 'task_reward'"
        );
        $lifetime->execute([$uid]);

        $withdrawn = $pdo->prepare("SELECT COALESCE(SUM(amount_minor), 0) FROM withdrawal_requests WHERE user_id = ? AND status = 'completed'");
        $withdrawn->execute([$uid]);

        $tasks = $pdo->prepare(
            "SELECT SUM(status = 'approved') AS completed, SUM(status = 'submitted') AS pending
             FROM task_submissions WHERE user_id = ?"
        );
        $tasks->execute([$uid]);

        $transactions = $pdo->prepare(
            'SELECT wt.reference, wt.type, wt.created_at,
                    (SELECT COALESCE(SUM(le.credit_minor - le.debit_minor), 0) FROM ledger_entries le
                     WHERE le.reference = wt.reference AND le.account = CONCAT("user:", wt.user_id, ":available")) AS net_minor
             FROM wallet_transactions wt WHERE wt.user_id = ? ORDER BY wt.id DESC LIMIT 20'
        );
        $transactions->execute([$uid]);

        $this->render('user/dashboard', [
            'available' => (int) $balances['available_minor'],
            'pending' => (int) $balances['pending_minor'],
            'lifetime' => (int) $lifetime->fetchColumn(),
            'withdrawn' => (int) $withdrawn->fetchColumn(),
            'taskStats' => $tasks->fetch(),
            'transactions' => $transactions->fetchAll(),
        ]);
    }
}
