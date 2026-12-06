<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Services\AuditLog;
use DomainException;

/** Manages existing fraud alerts. Alerts are created by fraud rules, not by this screen. */
final class FraudController extends Controller
{
    public function index(): void
    {
        $this->renderAdmin('admin/fraud/index', [
            'title' => 'Fraud alerts',
            'rows' => $this->rows(
                "SELECT f.id, f.rule_key, f.severity, f.status, f.details, f.created_at, u.email
                 FROM fraud_alerts f LEFT JOIN users u ON u.id = f.user_id
                 ORDER BY FIELD(f.status, 'open', 'reviewed', 'dismissed'), FIELD(f.severity, 'high', 'medium', 'low'), f.id DESC
                 LIMIT 200"
            ),
        ]);
    }

    public function setStatus(): void
    {
        $id = $this->intInput('id');
        $this->attempt(function () use ($id) {
            $status = $this->input('status', 20);
            if (!in_array($status, ['reviewed', 'dismissed'], true)) {
                throw new DomainException('Unknown status.');
            }
            $stmt = Database::pdo()->prepare('UPDATE fraud_alerts SET status = ? WHERE id = ?');
            $stmt->execute([$status, $id]);
            if ($stmt->rowCount() === 0) {
                throw new DomainException('Alert not found.');
            }
            AuditLog::record(Auth::id(), 'fraud_alert.' . $status, 'fraud_alert', $id);
        }, 'Alert updated.', '/admin/fraud');
    }
}
