<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Helpers\Money;
use App\Services\AuditLog;
use DomainException;

final class TaskController extends Controller
{
    public function index(): void
    {
        $this->renderAdmin('admin/tasks/index', [
            'title' => 'Tasks',
            'rows' => $this->rows(
                "SELECT t.id, t.title, t.reward_minor, t.budget_minor, t.spent_minor, t.max_participants,
                        t.current_participants, t.status, t.expires_at, c.name AS category,
                        (SELECT COUNT(*) FROM task_submissions s WHERE s.task_id = t.id AND s.status = 'submitted') AS awaiting
                 FROM tasks t LEFT JOIN task_categories c ON c.id = t.category_id
                 WHERE t.deleted_at IS NULL ORDER BY t.id DESC LIMIT 200"
            ),
        ]);
    }

    public function create(): void
    {
        $this->renderAdmin('admin/tasks/form', ['title' => 'New task', 'task' => null, 'categories' => $this->categories()]);
    }

    public function edit(): void
    {
        $id = $this->intInput('id');
        $task = $this->rows('SELECT * FROM tasks WHERE id = ? AND deleted_at IS NULL', [$id])[0] ?? null;
        if ($task === null) {
            flash('error', 'Task not found.');
            redirect('/admin/tasks');
        }
        $this->renderAdmin('admin/tasks/form', ['title' => 'Edit task', 'task' => $task, 'categories' => $this->categories()]);
    }

    public function store(): void
    {
        $this->attempt(function () {
            $d = $this->taskInput();
            Database::pdo()->prepare(
                "INSERT INTO tasks (category_id, title, description, instructions, terms, campaign_owner, reward_minor,
                                    budget_minor, max_participants, starts_at, expires_at, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft', NOW(), NOW())"
            )->execute([
                $d['category_id'], $d['title'], $d['description'], $d['instructions'], $d['terms'], $d['owner'],
                $d['reward'], $d['budget'], $d['max'], $d['starts'], $d['expires'],
            ]);
            AuditLog::record(Auth::id(), 'task.created', 'task', (int) Database::pdo()->lastInsertId(), ['title' => $d['title']]);
        }, 'Task created as a draft. Publish it when ready.', '/admin/tasks');
    }

    public function update(): void
    {
        $id = $this->intInput('id');
        $this->attempt(function () use ($id) {
            $old = $this->loadTask($id);
            $d = $this->taskInput();

            // Changing money fields on a live task would change what approved submissions are worth.
            $oldBudget = $old['budget_minor'] === null ? null : (int) $old['budget_minor'];
            if ($old['status'] === 'published' && ($d['reward'] !== (int) $old['reward_minor'] || $d['budget'] !== $oldBudget)) {
                throw new DomainException('Pause the task before changing its reward or budget.');
            }
            if ($d['max'] < (int) $old['current_participants']) {
                throw new DomainException('Participant limit cannot be below the current participant count.');
            }

            Database::pdo()->prepare(
                'UPDATE tasks SET category_id = ?, title = ?, description = ?, instructions = ?, terms = ?, campaign_owner = ?,
                        reward_minor = ?, budget_minor = ?, max_participants = ?, starts_at = ?, expires_at = ?, updated_at = NOW()
                 WHERE id = ?'
            )->execute([
                $d['category_id'], $d['title'], $d['description'], $d['instructions'], $d['terms'], $d['owner'],
                $d['reward'], $d['budget'], $d['max'], $d['starts'], $d['expires'], $id,
            ]);
            AuditLog::record(Auth::id(), 'task.updated', 'task', $id);
        }, 'Task updated.', '/admin/tasks');
    }

    /** Lifecycle: draft|paused -> published; published -> paused; draft|paused|published -> archived. */
    public function setStatus(): void
    {
        $id = $this->intInput('id');
        $this->attempt(function () use ($id) {
            $action = $this->input('action', 20);
            $allowedFrom = [
                'publish' => ['draft', 'paused'],
                'pause' => ['published'],
                'archive' => ['draft', 'paused', 'published'],
            ];
            if (!isset($allowedFrom[$action])) {
                throw new DomainException('Unknown action.');
            }
            $task = $this->loadTask($id);
            if (!in_array($task['status'], $allowedFrom[$action], true)) {
                throw new DomainException('This action is not allowed from the current status (' . $task['status'] . ').');
            }

            $to = ['publish' => 'published', 'pause' => 'paused', 'archive' => 'archived'][$action];
            if ($to === 'published' && $task['expires_at'] !== null && strtotime($task['expires_at']) <= time()) {
                throw new DomainException('Set a future expiry date before publishing.');
            }
            if ($to === 'archived') {
                $awaiting = $this->rows(
                    "SELECT COUNT(*) AS n FROM task_submissions WHERE task_id = ? AND status = 'submitted'",
                    [$id]
                )[0]['n'];
                if ((int) $awaiting > 0) {
                    throw new DomainException('Review the pending submissions before archiving this task.');
                }
            }

            Database::pdo()->prepare('UPDATE tasks SET status = ?, updated_at = NOW() WHERE id = ?')->execute([$to, $id]);
            AuditLog::record(Auth::id(), 'task.' . $to, 'task', $id);
        }, 'Task status updated.', '/admin/tasks');
    }

    private function categories(): array
    {
        return $this->rows('SELECT id, name FROM task_categories WHERE is_active = 1 ORDER BY name');
    }

    private function loadTask(int $id): array
    {
        $row = $this->rows('SELECT * FROM tasks WHERE id = ? AND deleted_at IS NULL', [$id])[0] ?? null;
        if ($row === null) {
            throw new DomainException('Task not found.');
        }
        return $row;
    }

    private function taskInput(): array
    {
        $title = $this->input('title', 200);
        $reward = Money::toMinor($this->input('reward', 20));
        $budgetRaw = $this->input('budget', 20);
        $budget = $budgetRaw === '' ? null : Money::toMinor($budgetRaw);
        $max = $this->intInput('max_participants');
        $owner = $this->input('campaign_owner', 160);
        $terms = $this->input('terms', 5000);

        if (mb_strlen($title) < 3) {
            throw new DomainException('Title must be at least 3 characters.');
        }
        if ($reward <= 0) {
            throw new DomainException('Reward must be greater than zero.');
        }
        if ($budget !== null && $budget < $reward) {
            throw new DomainException('Campaign budget must cover at least one reward.');
        }
        if ($max < 1 || $max > 100000) {
            throw new DomainException('Participant limit must be between 1 and 100,000.');
        }
        if ($owner === '') {
            throw new DomainException('Campaign owner is required.');
        }
        if (mb_strlen($terms) < 20) {
            throw new DomainException('Terms and conditions must be at least 20 characters.');
        }

        $starts = $this->parseDate($this->input('starts_at', 30));
        $expires = $this->parseDate($this->input('expires_at', 30));
        if ($starts && $expires && strtotime($expires) <= strtotime($starts)) {
            throw new DomainException('Expiry must be after the start date.');
        }

        return [
            'category_id' => $this->intInput('category_id') ?: null,
            'title' => $title,
            'description' => $this->input('description', 5000) ?: null,
            'instructions' => $this->input('instructions', 5000) ?: null,
            'terms' => $terms,
            'owner' => $owner,
            'reward' => $reward,
            'budget' => $budget,
            'max' => $max,
            'starts' => $starts,
            'expires' => $expires,
        ];
    }

    private function parseDate(string $value): ?string
    {
        if ($value === '') {
            return null;
        }
        $ts = strtotime($value);
        if ($ts === false) {
            throw new DomainException('Enter a valid date and time.');
        }
        return date('Y-m-d H:i:s', $ts);
    }
}
