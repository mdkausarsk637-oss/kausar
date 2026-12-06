<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function input(string $key, int $max = 255): string
    {
        return mb_substr(trim((string) ($_POST[$key] ?? $_GET[$key] ?? '')), 0, $max);
    }

    protected function render(string $view, array $data = [], int $status = 200): void
    {
        View::render($view, $data, $status);
    }

    protected function renderAdmin(string $view, array $data = [], int $status = 200): void
    {
        View::render($view, $data, $status, 'admin');
    }

    protected function intInput(string $key): int
    {
        return (int) ($_POST[$key] ?? $_GET[$key] ?? 0);
    }

    protected function requireRole(array $roles): void
    {
        if (!Auth::hasRole($roles)) {
            throw new \DomainException('You do not have permission to do this.');
        }
    }

    protected function slug(string $text): string
    {
        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $text), '-'));
        return $slug !== '' ? $slug : 'item-' . bin2hex(random_bytes(3));
    }

    /**
     * Runs an admin POST action. Domain errors and duplicate-key conflicts become flash messages;
     * anything else is logged and shown as a generic error by the front controller.
     */
    protected function attempt(callable $action, string $success, string $back): never
    {
        try {
            $action();
            flash('success', $success);
        } catch (\DomainException $e) {
            flash('error', $e->getMessage());
        } catch (\PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            flash('error', 'That value conflicts with an existing record.');
        }
        redirect($back);
    }

    protected function rows(string $sql, array $params = []): array
    {
        $stmt = \App\Core\Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
