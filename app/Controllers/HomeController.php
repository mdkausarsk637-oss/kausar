<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;

final class HomeController extends Controller
{
    public function index(): void
    {
        $tasks = Database::pdo()->query(
            "SELECT id, title, reward_minor FROM tasks
             WHERE status = 'published' AND deleted_at IS NULL AND (expires_at IS NULL OR expires_at > NOW())
             ORDER BY id DESC LIMIT 6"
        )->fetchAll();
        $this->render('home', ['tasks' => $tasks]);
    }
}
