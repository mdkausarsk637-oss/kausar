<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\View;
use App\Services\AuditLog;
use DomainException;

final class SettingsController extends Controller
{
    /** Only these keys can be written from the admin UI. Secrets stay in .env. */
    private const KEYS = [
        'site_name' => 'text',
        'site_description' => 'text',
        'contact_email' => 'email',
        'contact_whatsapp' => 'phone',
        'maintenance_mode' => 'bool',
        'registration_open' => 'bool',
        'default_currency' => 'currency',
    ];

    public function index(): void
    {
        if (!Auth::hasRole(['super_admin'])) {
            View::render('errors/403', [], 403);
            return;
        }
        $current = [];
        foreach ($this->rows('SELECT setting_key, setting_value FROM website_settings') as $r) {
            $current[$r['setting_key']] = $r['setting_value'];
        }
        $this->renderAdmin('admin/settings/index', ['title' => 'Settings', 'current' => $current]);
    }

    public function save(): void
    {
        $this->attempt(function () {
            $this->requireRole(['super_admin']);
            $pdo = Database::pdo();
            $stmt = $pdo->prepare(
                'INSERT INTO website_settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW())
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()'
            );
            $changed = [];
            foreach (self::KEYS as $key => $type) {
                $value = $this->validated($key, $type, trim((string) ($_POST[$key] ?? '')));
                $stmt->execute([$key, $value]);
                $changed[] = $key;
            }
            AuditLog::record(Auth::id(), 'settings.updated', 'website_settings', 'bulk', ['keys' => $changed]);
        }, 'Settings saved.', '/admin/settings');
    }

    private function validated(string $key, string $type, string $value): string
    {
        switch ($type) {
            case 'text':
                if (mb_strlen($value) > 500) {
                    throw new DomainException("$key is too long.");
                }
                return $value;
            case 'email':
                if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    throw new DomainException('Enter a valid contact email.');
                }
                return $value;
            case 'phone':
                $digits = preg_replace('/\D/', '', $value);
                if ($digits !== '' && !preg_match('/^\d{8,15}$/', $digits)) {
                    throw new DomainException('Enter a contact WhatsApp number with country code.');
                }
                return $digits;
            case 'bool':
                return $value === '1' ? '1' : '0';
            case 'currency':
                if (!preg_match('/^[A-Z]{3}$/', $value)) {
                    throw new DomainException('Currency must be a 3-letter code such as INR.');
                }
                return $value;
            default:
                throw new DomainException('Unknown setting type.');
        }
    }
}
