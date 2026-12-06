<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Services\TaskService;
use DomainException;

final class TaskController extends Controller
{
    public function index(): void
    {
        $pdo = Database::pdo();
        $tasks = $pdo->query(
            "SELECT id, title, description, instructions, reward_minor, max_participants, current_participants, expires_at
             FROM tasks WHERE status = 'published' AND deleted_at IS NULL AND (expires_at IS NULL OR expires_at > NOW())
             ORDER BY id DESC"
        )->fetchAll();

        $mine = $pdo->prepare('SELECT task_id, status FROM task_submissions WHERE user_id = ?');
        $mine->execute([Auth::id()]);
        $statusByTask = array_column($mine->fetchAll(), 'status', 'task_id');

        $this->render('user/tasks', ['tasks' => $tasks, 'statusByTask' => $statusByTask]);
    }

    public function submit(): void
    {
        try {
            TaskService::submit(Auth::id(), (int) ($_POST['task_id'] ?? 0), $this->input('proof', 2000));
            flash('success', 'Submission received. It will be reviewed before any reward is credited.');
        } catch (DomainException $e) {
            flash('error', $e->getMessage());
        }
        redirect('/tasks');
    }
}
