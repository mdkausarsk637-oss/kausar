<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Helpers\Money;
use App\Services\AuditLog;
use App\Services\WalletService;
use DomainException;

final class WalletController extends Controller
{
    /** Manual adjustments above this amount (paise) need Super Admin. Rs 10,000. */
    private const ADMIN_LIMIT_MINOR = 1000000;
    private const REVERSIBLE = ['task_reward', 'admin_adjustment', 'deposit'];

    public function index(): void
    {
        // Compares each stored balance with the sum of its ledger legs. A mismatch means the
        // balance was changed outside the ledger and needs investigation.
        $rows = $this->rows(
            "SELECT w.user_id, u.email, w.available_minor, w.pending_minor,
                (SELECT COALESCE(SUM(le.credit_minor) - SUM(le.debit_minor), 0) FROM ledger_entries le
                    WHERE le.account = CONCAT('user:', w.user_id, ':available')) AS ledger_available,
                (SELECT COALESCE(SUM(le.credit_minor) - SUM(le.debit_minor), 0) FROM ledger_entries le
                    WHERE le.account = CONCAT('user:', w.user_id, ':pending')) AS ledger_pending
             FROM wallets w JOIN users u ON u.id = w.user_id
             ORDER BY w.id DESC LIMIT 200"
        );
        foreach ($rows as &$r) {
            $r['mismatch'] = (int) $r['available_minor'] !== (int) $r['ledger_available']
                || (int) $r['pending_minor'] !== (int) $r['ledger_pending'];
        }
        unset($r);

        $this->renderAdmin('admin/wallet/index', ['title' => 'Wallets', 'rows' => $rows]);
    }

    public function transactions(): void
    {
        $userId = $this->intInput('user_id');
        $sql = 'SELECT wt.reference, wt.type, wt.user_id, wt.created_at, u.email
                FROM wallet_transactions wt JOIN users u ON u.id = wt.user_id';
        $params = [];
        if ($userId > 0) {
            $sql .= ' WHERE wt.user_id = ?';
            $params[] = $userId;
        }
        $sql .= ' ORDER BY wt.id DESC LIMIT 200';

        $this->renderAdmin('admin/wallet/transactions', [
            'title' => 'Transactions',
            'rows' => $this->rows($sql, $params),
            'userId' => $userId,
            'reversible' => self::REVERSIBLE,
        ]);
    }

    public function adjust(): void
    {
        $this->attempt(function () {
            $this->requireRole(['admin', 'super_admin']);
            $uid = $this->intInput('user_id');
            $direction = $this->input('direction', 10);
            $amount = Money::toMinor($this->input('amount', 20));
            $reason = $this->input('reason', 300);

            if (!in_array($direction, ['credit', 'debit'], true)) {
                throw new DomainException('Choose credit or debit.');
            }
            if ($amount <= 0) {
                throw new DomainException('Amount must be greater than zero.');
            }
            if (mb_strlen($reason) < 10) {
                throw new DomainException('Give a reason of at least 10 characters.');
            }
            if ($amount > self::ADMIN_LIMIT_MINOR && !Auth::hasRole(['super_admin'])) {
                throw new DomainException('Adjustments above Rs 10,000 need a Super Admin.');
            }
            $stmt = Database::pdo()->prepare('SELECT id FROM users WHERE id = ? AND deleted_at IS NULL');
            $stmt->execute([$uid]);
            if (!$stmt->fetchColumn()) {
                throw new DomainException('User not found.');
            }

            $sign = $direction === 'credit' ? 1 : -1;
            $ref = 'adjust:' . bin2hex(random_bytes(8));
            WalletService::post($uid, 'admin_adjustment', $ref, [
                ['user:' . $uid . ':available', $sign * $amount],
                ['platform:admin_adjustments', -$sign * $amount],
            ], ['reason' => $reason, 'by' => Auth::id()]);

            AuditLog::record(Auth::id(), 'wallet.adjusted', 'user', $uid, [
                'direction' => $direction,
                'amount' => Money::format($amount),
                'reason' => $reason,
                'reference' => $ref,
            ]);
        }, 'Adjustment posted to the ledger.', '/admin/wallet');
    }

    /** Reverses a transaction by posting the opposite ledger legs. Idempotent on the reference. */
    public function reverse(): void
    {
        $this->attempt(function () {
            $this->requireRole(['admin', 'super_admin']);
            $ref = $this->input('reference', 120);

            $stmt = Database::pdo()->prepare('SELECT * FROM wallet_transactions WHERE reference = ?');
            $stmt->execute([$ref]);
            $tx = $stmt->fetch();
            if (!$tx) {
                throw new DomainException('Transaction not found.');
            }
            if (!in_array($tx['type'], self::REVERSIBLE, true)) {
                throw new DomainException('This transaction type cannot be reversed here.');
            }

            $legs = [];
            foreach ($this->rows(
                'SELECT account, COALESCE(SUM(credit_minor), 0) - COALESCE(SUM(debit_minor), 0) AS net
                 FROM ledger_entries WHERE reference = ? GROUP BY account',
                [$ref]
            ) as $row) {
                $net = (int) $row['net'];
                if ($net !== 0) {
                    $legs[] = [$row['account'], -$net];
                }
            }
            if ($legs === []) {
                throw new DomainException('Nothing to reverse for this transaction.');
            }

            $posted = WalletService::post((int) $tx['user_id'], 'reversal', 'reversal:' . $ref, $legs, ['original' => $ref]);
            if (!$posted) {
                throw new DomainException('This transaction has already been reversed.');
            }
            AuditLog::record(Auth::id(), 'wallet.reversed', 'wallet_transaction', $ref, ['user_id' => (int) $tx['user_id']]);
        }, 'Transaction reversed.', '/admin/wallet/transactions');
    }
}
