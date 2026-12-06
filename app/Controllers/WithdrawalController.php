<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Helpers\Money;
use App\Services\WithdrawalService;
use DomainException;

final class WithdrawalController extends Controller
{
    public function form(): void
    {
        $stmt = Database::pdo()->prepare(
            'SELECT reference, amount_minor, fee_minor, upi_id, status, reason, created_at
             FROM withdrawal_requests WHERE user_id = ? ORDER BY id DESC LIMIT 25'
        );
        $stmt->execute([Auth::id()]);
        $this->render('user/withdraw', ['history' => $stmt->fetchAll(), 'upi' => Auth::user()['upi_id'] ?? '']);
    }

    public function store(): void
    {
        try {
            $amount = Money::toMinor($this->input('amount', 20));
            $reference = WithdrawalService::request(Auth::id(), $amount, $this->input('upi', 256));
            flash('success', "Withdrawal $reference submitted. Funds are reserved until it is processed.");
        } catch (DomainException $e) {
            flash('error', $e->getMessage());
        }
        redirect('/withdraw');
    }
}
