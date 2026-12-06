<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;

final class AuditController extends Controller
{
    public function index(): void
    {
        $action = $this->input('action', 60);
        $sql = 'SELECT a.id, a.action, a.target_type, a.target_id, a.details, a.ip, a.created_at, u.email AS actor
                FROM admin_audit_logs a JOIN users u ON u.id = a.actor_id';
        $params = [];
        if ($action !== '') {
            $sql .= ' WHERE a.action LIKE ?';
            $params[] = $action . '%';
        }
        $sql .= ' ORDER BY a.id DESC LIMIT 300';

        $this->renderAdmin('admin/audit/index', [
            'title' => 'Audit log',
            'rows' => $this->rows($sql, $params),
            'action' => $action,
        ]);
    }
}
