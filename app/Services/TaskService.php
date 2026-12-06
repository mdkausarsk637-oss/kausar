<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Helpers\Money;
use DomainException;

final class TaskService
{
    public static function submit(int $userId, int $taskId, string $proof): void
    {
        $proof = trim($proof);
        if (mb_strlen($proof) < 10) {
            throw new DomainException('Describe your proof in at least 10 characters.');
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
            $stmt->execute([$taskId]);
            $task = $stmt->fetch();

            if (!$task || $task['status'] !== 'published') {
                throw new DomainException('This task is not open.');
            }
            $now = time();
            if ($task['starts_at'] && strtotime($task['starts_at']) > $now) {
                throw new DomainException('This task has not started yet.');
            }
            if ($task['expires_at'] && strtotime($task['expires_at']) < $now) {
                throw new DomainException('This task has expired.');
            }
            if ((int) $task['current_participants'] >= (int) $task['max_participants']) {
                throw new DomainException('This task is full.');
            }

            $dup = $pdo->prepare('SELECT 1 FROM task_submissions WHERE task_id = ? AND user_id = ?');
            $dup->execute([$taskId, $userId]);
            if ($dup->fetchColumn()) {
                throw new DomainException('You have already submitted this task.');
            }

            $rate = $pdo->prepare(
                'SELECT COUNT(*) FROM task_submissions WHERE user_id = ? AND created_at > NOW() - INTERVAL 1 HOUR'
            );
            $rate->execute([$userId]);
            if ((int) $rate->fetchColumn() >= (int) config('app.tasks.hourly_submission_limit')) {
                throw new DomainException('Too many submissions in the last hour. Try again later.');
            }

            $pdo->prepare(
                'INSERT INTO task_submissions (task_id, user_id, proof, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, NOW(), NOW())'
            )->execute([$taskId, $userId, $proof, 'submitted']);

            $pdo->prepare('UPDATE tasks SET current_participants = current_participants + 1 WHERE id = ?')
                ->execute([$taskId]);

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** Manual review. Approval credits the wallet through the ledger; nothing is credited on submission. */
    public static function review(int $adminId, int $submissionId, bool $approve, string $note = ''): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'SELECT s.*, t.reward_minor, t.budget_minor, t.spent_minor
                 FROM task_submissions s JOIN tasks t ON t.id = s.task_id
                 WHERE s.id = ? FOR UPDATE'
            );
            $stmt->execute([$submissionId]);
            $sub = $stmt->fetch();
            if (!$sub || $sub['status'] !== 'submitted') {
                throw new DomainException('This submission is no longer awaiting review.');
            }

            if ($approve) {
                $reward = (int) $sub['reward_minor'];
                if ($sub['budget_minor'] !== null && (int) $sub['spent_minor'] + $reward > (int) $sub['budget_minor']) {
                    throw new DomainException('The campaign budget is exhausted.');
                }
                $pdo->prepare('UPDATE tasks SET spent_minor = spent_minor + ? WHERE id = ?')
                    ->execute([$reward, $sub['task_id']]);
                WalletService::post(
                    (int) $sub['user_id'],
                    'task_reward',
                    'task_reward:' . $submissionId,
                    [
                        ['user:' . $sub['user_id'] . ':available', $reward],
                        ['platform:task_rewards', -$reward],
                    ],
                    ['task_id' => (int) $sub['task_id']]
                );
                $status = 'approved';
            } else {
                $pdo->prepare('UPDATE tasks SET current_participants = GREATEST(current_participants - 1, 0) WHERE id = ?')
                    ->execute([$sub['task_id']]);
                $status = 'rejected';
            }

            $pdo->prepare(
                'UPDATE task_submissions SET status = ?, review_note = ?, reviewed_by = ?, reviewed_at = NOW(), updated_at = NOW()
                 WHERE id = ?'
            )->execute([$status, $note !== '' ? $note : null, $adminId, $submissionId]);

            AuditLog::record($adminId, 'task_submission.' . $status, 'task_submission', $submissionId, [
                'reward' => $approve ? Money::format((int) $sub['reward_minor']) : null,
            ]);

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
