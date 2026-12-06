<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Services\AuditLog;
use DomainException;

final class VideoController extends Controller
{
    private const PROVIDERS = [
        'youtube', 'vimeo', 'dailymotion', 'facebook', 'instagram', 'tiktok', 'self_hosted', 'authorized_external',
    ];

    public function index(): void
    {
        $this->renderAdmin('admin/videos/index', [
            'title' => 'Videos',
            'rows' => $this->rows(
                'SELECT v.id, v.title, v.provider, v.status, v.is_featured, v.publish_at, c.name AS category
                 FROM videos v LEFT JOIN video_categories c ON c.id = v.category_id
                 WHERE v.deleted_at IS NULL ORDER BY v.id DESC LIMIT 200'
            ),
            'categories' => $this->categories(),
            'providers' => self::PROVIDERS,
        ]);
    }

    public function create(): void
    {
        $this->renderAdmin('admin/videos/form', [
            'title' => 'New video', 'video' => null, 'categories' => $this->categories(), 'providers' => self::PROVIDERS,
        ]);
    }

    public function edit(): void
    {
        $video = $this->rows('SELECT * FROM videos WHERE id = ? AND deleted_at IS NULL', [$this->intInput('id')])[0] ?? null;
        if ($video === null) {
            flash('error', 'Video not found.');
            redirect('/admin/videos');
        }
        $this->renderAdmin('admin/videos/form', [
            'title' => 'Edit video', 'video' => $video, 'categories' => $this->categories(), 'providers' => self::PROVIDERS,
        ]);
    }

    public function store(): void
    {
        $this->attempt(function () {
            $d = $this->videoInput();
            Database::pdo()->prepare(
                'INSERT INTO videos (category_id, title, description, provider, provider_video_id, embed_url, thumbnail_url,
                                     duration_seconds, is_featured, status, publish_at, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
            )->execute([
                $d['category_id'], $d['title'], $d['description'], $d['provider'], $d['provider_video_id'],
                $d['embed_url'], $d['thumbnail_url'], $d['duration'], $d['featured'], $d['status'], $d['publish_at'],
            ]);
            AuditLog::record(Auth::id(), 'video.created', 'video', (int) Database::pdo()->lastInsertId(), ['title' => $d['title']]);
        }, 'Video saved.', '/admin/videos');
    }

    public function update(): void
    {
        $id = $this->intInput('id');
        $this->attempt(function () use ($id) {
            $this->loadVideo($id);
            $d = $this->videoInput();
            Database::pdo()->prepare(
                'UPDATE videos SET category_id = ?, title = ?, description = ?, provider = ?, provider_video_id = ?, embed_url = ?,
                        thumbnail_url = ?, duration_seconds = ?, is_featured = ?, status = ?, publish_at = ?, updated_at = NOW()
                 WHERE id = ?'
            )->execute([
                $d['category_id'], $d['title'], $d['description'], $d['provider'], $d['provider_video_id'],
                $d['embed_url'], $d['thumbnail_url'], $d['duration'], $d['featured'], $d['status'], $d['publish_at'], $id,
            ]);
            AuditLog::record(Auth::id(), 'video.updated', 'video', $id);
        }, 'Video updated.', '/admin/videos');
    }

    public function setStatus(): void
    {
        $id = $this->intInput('id');
        $this->attempt(function () use ($id) {
            $status = $this->input('status', 20);
            if (!in_array($status, ['draft', 'published', 'disabled'], true)) {
                throw new DomainException('Unknown status.');
            }
            $this->loadVideo($id);
            Database::pdo()->prepare('UPDATE videos SET status = ?, updated_at = NOW() WHERE id = ?')->execute([$status, $id]);
            AuditLog::record(Auth::id(), 'video.status', 'video', $id, ['status' => $status]);
        }, 'Video status updated.', '/admin/videos');
    }

    public function toggleFeature(): void
    {
        $id = $this->intInput('id');
        $this->attempt(function () use ($id) {
            $this->loadVideo($id);
            Database::pdo()->prepare('UPDATE videos SET is_featured = 1 - is_featured, updated_at = NOW() WHERE id = ?')->execute([$id]);
            AuditLog::record(Auth::id(), 'video.feature_toggled', 'video', $id);
        }, 'Featured flag toggled.', '/admin/videos');
    }

    public function delete(): void
    {
        $id = $this->intInput('id');
        $this->attempt(function () use ($id) {
            $this->loadVideo($id);
            Database::pdo()->prepare('UPDATE videos SET deleted_at = NOW(), status = ? WHERE id = ?')->execute(['disabled', $id]);
            AuditLog::record(Auth::id(), 'video.deleted', 'video', $id);
        }, 'Video removed.', '/admin/videos');
    }

    public function storeCategory(): void
    {
        $this->attempt(function () {
            $name = $this->input('name', 120);
            if (mb_strlen($name) < 2) {
                throw new DomainException('Category name must be at least 2 characters.');
            }
            Database::pdo()->prepare('INSERT INTO video_categories (name, slug) VALUES (?, ?)')->execute([$name, $this->slug($name)]);
            AuditLog::record(Auth::id(), 'video_category.created', 'video_category', (int) Database::pdo()->lastInsertId(), ['name' => $name]);
        }, 'Category added.', '/admin/videos');
    }

    /**
     * Validates the embed source. Only official embed URLs or the provider's video ID are accepted.
     * Returns [provider_video_id, embed_url].
     */
    private function embedFor(string $provider, string $vid, string $url): array
    {
        switch ($provider) {
            case 'youtube':
                if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $vid)) {
                    throw new DomainException('Enter a valid YouTube video ID (11 characters).');
                }
                return [$vid, 'https://www.youtube-nocookie.com/embed/' . $vid];
            case 'vimeo':
                if (!preg_match('/^\d{6,12}$/', $vid)) {
                    throw new DomainException('Enter a valid Vimeo video ID (numbers only).');
                }
                return [$vid, 'https://player.vimeo.com/video/' . $vid];
            case 'dailymotion':
                if (!preg_match('/^[a-z0-9]{4,20}$/i', $vid)) {
                    throw new DomainException('Enter a valid Dailymotion video ID.');
                }
                return [$vid, 'https://www.dailymotion.com/embed/video/' . $vid];
            case 'facebook':
                return [null, $this->allowedEmbed($url, ['facebook.com', 'fb.watch'])];
            case 'instagram':
                return [null, $this->allowedEmbed($url, ['instagram.com'])];
            case 'tiktok':
                return [null, $this->allowedEmbed($url, ['tiktok.com'])];
            case 'self_hosted':
                if (!preg_match('#^/uploads/videos/[A-Za-z0-9_\-]+\.(mp4|webm)$#', $url)) {
                    throw new DomainException('Self-hosted videos must be uploaded to /uploads/videos/ as .mp4 or .webm.');
                }
                return [null, $url];
            case 'authorized_external':
                if (!$this->isHttps($url)) {
                    throw new DomainException('Enter an https embed URL.');
                }
                if (!isset($_POST['authorization_confirmed'])) {
                    throw new DomainException('Confirm you have written authorization from the content owner.');
                }
                return [null, $url];
            default:
                throw new DomainException('Unsupported video provider.');
        }
    }

    private function allowedEmbed(string $url, array $domains): string
    {
        if (!$this->isHttps($url)) {
            throw new DomainException('Paste the official https embed URL from the platform.');
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        foreach ($domains as $domain) {
            if ($host === $domain || str_ends_with($host, '.' . $domain)) {
                return $url;
            }
        }
        throw new DomainException('The embed URL must be on ' . implode(' or ', $domains) . '.');
    }

    private function isHttps(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false && str_starts_with(strtolower($url), 'https://');
    }

    private function videoInput(): array
    {
        $provider = $this->input('provider', 30);
        if (!in_array($provider, self::PROVIDERS, true)) {
            throw new DomainException('Choose a supported provider.');
        }
        $title = $this->input('title', 200);
        if (mb_strlen($title) < 3) {
            throw new DomainException('Title must be at least 3 characters.');
        }
        [$vid, $embed] = $this->embedFor($provider, $this->input('provider_video_id', 255), $this->input('embed_url', 500));

        $thumb = $this->input('thumbnail_url', 500);
        if ($thumb !== '' && !$this->isHttps($thumb)) {
            throw new DomainException('Thumbnail must be an https URL.');
        }
        $status = $this->input('status', 20);
        if (!in_array($status, ['draft', 'scheduled', 'published', 'disabled'], true)) {
            throw new DomainException('Unknown status.');
        }
        $publishAt = $this->input('publish_at', 30);
        if ($status === 'scheduled' && $publishAt === '') {
            throw new DomainException('Scheduled videos need a publish date and time.');
        }
        $duration = $this->intInput('duration_seconds');

        return [
            'category_id' => $this->intInput('category_id') ?: null,
            'title' => $title,
            'description' => $this->input('description', 5000) ?: null,
            'provider' => $provider,
            'provider_video_id' => $vid,
            'embed_url' => $embed,
            'thumbnail_url' => $thumb !== '' ? $thumb : null,
            'duration' => $duration > 0 ? $duration : null,
            'featured' => isset($_POST['is_featured']) ? 1 : 0,
            'status' => $status,
            'publish_at' => $publishAt !== '' ? date('Y-m-d H:i:s', (int) strtotime($publishAt)) : null,
        ];
    }

    private function loadVideo(int $id): array
    {
        $row = $this->rows('SELECT id FROM videos WHERE id = ? AND deleted_at IS NULL', [$id])[0] ?? null;
        if ($row === null) {
            throw new DomainException('Video not found.');
        }
        return $row;
    }

    private function categories(): array
    {
        return $this->rows('SELECT id, name FROM video_categories ORDER BY name');
    }
}
