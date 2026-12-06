<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Services\AuditLog;
use DomainException;

final class WhatsAppController extends Controller
{
    public function index(): void
    {
        $this->renderAdmin('admin/whatsapp/index', [
            'title' => 'WhatsApp routing',
            'routes' => $this->rows(
                'SELECT r.*, p.name AS product, c.name AS category
                 FROM whatsapp_routes r
                 LEFT JOIN products p ON p.id = r.product_id
                 LEFT JOIN product_categories c ON c.id = r.category_id
                 ORDER BY r.priority, r.id'
            ),
            'products' => $this->rows('SELECT id, name FROM products WHERE deleted_at IS NULL ORDER BY name'),
            'categories' => $this->rows('SELECT id, name FROM product_categories ORDER BY name'),
        ]);
    }

    public function store(): void
    {
        $this->attempt(function () {
            $number = preg_replace('/\D/', '', $this->input('number', 20));
            if (!preg_match('/^\d{8,15}$/', $number)) {
                throw new DomainException('Enter a WhatsApp number with country code, for example 919876543210.');
            }
            $start = $this->input('hours_start', 8);
            $end = $this->input('hours_end', 8);
            if (($start === '') !== ($end === '')) {
                throw new DomainException('Set both business hours or neither.');
            }
            Database::pdo()->prepare(
                'INSERT INTO whatsapp_routes (number, product_id, category_id, region, priority, hours_start, hours_end, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 1)'
            )->execute([
                $number,
                $this->intInput('product_id') ?: null,
                $this->intInput('category_id') ?: null,
                $this->input('region', 60) ?: null,
                max(1, min(999, $this->intInput('priority') ?: 100)),
                $start !== '' ? $start : null,
                $end !== '' ? $end : null,
            ]);
            AuditLog::record(Auth::id(), 'whatsapp_route.created', 'whatsapp_route', (int) Database::pdo()->lastInsertId(), ['number' => $number]);
        }, 'Route added.', '/admin/whatsapp');
    }

    public function toggle(): void
    {
        $id = $this->intInput('id');
        $this->attempt(function () use ($id) {
            $stmt = Database::pdo()->prepare('UPDATE whatsapp_routes SET is_active = 1 - is_active WHERE id = ?');
            $stmt->execute([$id]);
            if ($stmt->rowCount() === 0) {
                throw new DomainException('Route not found.');
            }
            AuditLog::record(Auth::id(), 'whatsapp_route.toggled', 'whatsapp_route', $id);
        }, 'Route toggled.', '/admin/whatsapp');
    }

    public function delete(): void
    {
        $id = $this->intInput('id');
        $this->attempt(function () use ($id) {
            Database::pdo()->prepare('DELETE FROM whatsapp_routes WHERE id = ?')->execute([$id]);
            AuditLog::record(Auth::id(), 'whatsapp_route.deleted', 'whatsapp_route', $id);
        }, 'Route deleted.', '/admin/whatsapp');
    }
}
