<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Services\TaskService;
use DomainException;

final class SubmissionController extends Controller
{
    public function index(): void
    {
        $rows = Database::pdo()->query(
            "SELECT s.id, s.proof, s.created_at, t.title, t.reward_minor, u.email
             FROM task_submissions s
             JOIN tasks t ON t.id = s.task_id
             JOIN users u ON u.id = s.user_id
             WHERE s.status = 'submitted' ORDER BY s.id LIMIT 100"
        )->fetchAll();
        $this->render('admin/submissions', ['rows' => $rows]);
    }

    public function approve(): void
    {
        $this->decide(true);
    }

    public function reject(): void
    {
        $this->decide(false);
    }

    private function decide(bool $approve): void
    {
        try {
            TaskService::review(Auth::id(), (int) ($_POST['id'] ?? 0), $approve, $this->input('note', 500));
            flash('success', $approve ? 'Submission approved and reward credited.' : 'Submission rejected.');
        } catch (DomainException $e) {
            flash('error', $e->getMessage());
        }
        redirect('/admin/submissions');
    }
}
