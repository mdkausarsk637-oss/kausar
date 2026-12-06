<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\View;
use App\Services\AuditLog;
use DomainException;

/**
 * Ad configuration only. Ad code is stored and rendered by placement; this controller never
 * generates clicks, impressions, or rewards.
 */
final class AdController extends Controller
{
    public function index(): void
    {
        $this->renderAdmin('admin/ads/index', [
            'title' => 'Ads',
            'networks' => $this->rows('SELECT * FROM ad_networks ORDER BY id DESC'),
            'placements' => $this->rows('SELECT * FROM ad_placements ORDER BY slot_key'),
            'campaigns' => $this->rows(
                'SELECT c.*, n.name AS network, p.slot_key FROM ad_campaigns c
                 LEFT JOIN ad_networks n ON n.id = c.network_id
                 LEFT JOIN ad_placements p ON p.id = c.placement_id
                 ORDER BY c.id DESC LIMIT 200'
            ),
        ]);
    }

    public function storeNetwork(): void
    {
        $this->attempt(function () {
            $name = $this->input('name', 120);
            $provider = $this->input('provider', 20);
            if (mb_strlen($name) < 2) {
                throw new DomainException('Network name is required.');
            }
            if (!in_array($provider, ['adsense', 'ad_manager', 'third_party', 'direct'], true)) {
                throw new DomainException('Unknown network type.');
            }
            // Publisher IDs are identifiers, not secrets. API secrets must never be stored here.
            Database::pdo()->prepare('INSERT INTO ad_networks (name, provider, publisher_id, is_active, created_at) VALUES (?, ?, ?, 0, NOW())')
                ->execute([$name, $provider, $this->input('publisher_id', 120) ?: null]);
            AuditLog::record(Auth::id(), 'ad_network.created', 'ad_network', (int) Database::pdo()->lastInsertId(), ['name' => $name]);
        }, 'Network added (inactive until enabled).', '/admin/ads');
    }

    public function storePlacement(): void
    {
        $this->attempt(function () {
            $slot = $this->input('slot_key', 60);
            $label = $this->input('label', 120);
            $device = $this->input('device', 10);
            if (!preg_match('/^[a-z0-9_]{3,60}$/', $slot)) {
                throw new DomainException('Slot key: lowercase letters, numbers and underscores only.');
            }
            if ($label === '') {
                throw new DomainException('Label is required.');
            }
            if (!in_array($device, ['all', 'mobile', 'desktop'], true)) {
                throw new DomainException('Unknown device type.');
            }
            Database::pdo()->prepare('INSERT INTO ad_placements (slot_key, label, device, is_enabled) VALUES (?, ?, ?, 0)')
                ->execute([$slot, $label, $device]);
            AuditLog::record(Auth::id(), 'ad_placement.created', 'ad_placement', $slot);
        }, 'Placement added (disabled until enabled).', '/admin/ads');
    }

    public function togglePlacement(): void
    {
        $id = $this->intInput('id');
        $this->attempt(function () use ($id) {
            $stmt = Database::pdo()->prepare('UPDATE ad_placements SET is_enabled = 1 - is_enabled WHERE id = ?');
            $stmt->execute([$id]);
            if ($stmt->rowCount() === 0) {
                throw new DomainException('Placement not found.');
            }
            AuditLog::record(Auth::id(), 'ad_placement.toggled', 'ad_placement', $id);
        }, 'Placement toggled.', '/admin/ads');
    }

    public function storeCampaign(): void
    {
        $this->attempt(function () {
            $name = $this->input('name', 160);
            if (mb_strlen($name) < 3) {
                throw new DomainException('Campaign name is required.');
            }
            $start = $this->input('starts_at', 30);
            $end = $this->input('ends_at', 30);
            $startTs = $start !== '' ? strtotime($start) : false;
            $endTs = $end !== '' ? strtotime($end) : false;
            if (($start !== '' && $startTs === false) || ($end !== '' && $endTs === false)) {
                throw new DomainException('Enter valid campaign dates.');
            }
            if ($startTs && $endTs && $endTs <= $startTs) {
                throw new DomainException('Campaign end must be after its start.');
            }
            Database::pdo()->prepare(
                "INSERT INTO ad_campaigns (name, network_id, placement_id, creative_html, starts_at, ends_at, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, 'draft', NOW())"
            )->execute([
                $name,
                $this->intInput('network_id') ?: null,
                $this->intInput('placement_id') ?: null,
                $this->input('creative_html', 10000) ?: null,
                $startTs ? date('Y-m-d H:i:s', $startTs) : null,
                $endTs ? date('Y-m-d H:i:s', $endTs) : null,
            ]);
            AuditLog::record(Auth::id(), 'ad_campaign.created', 'ad_campaign', (int) Database::pdo()->lastInsertId(), ['name' => $name]);
        }, 'Campaign saved as draft.', '/admin/ads');
    }

    public function setCampaignStatus(): void
    {
        $id = $this->intInput('id');
        $this->attempt(function () use ($id) {
            $status = $this->input('status', 10);
            if (!in_array($status, ['draft', 'active', 'paused', 'ended'], true)) {
                throw new DomainException('Unknown status.');
            }
            $exists = $this->rows('SELECT id FROM ad_campaigns WHERE id = ?', [$id]);
            if ($exists === []) {
                throw new DomainException('Campaign not found.');
            }
            Database::pdo()->prepare('UPDATE ad_campaigns SET status = ? WHERE id = ?')->execute([$status, $id]);
            AuditLog::record(Auth::id(), 'ad_campaign.status', 'ad_campaign', $id, ['status' => $status]);
        }, 'Campaign status updated.', '/admin/ads');
    }
}
