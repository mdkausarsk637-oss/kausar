<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    /** Permission checker for the admin layout, set by AdminController. */
    public static ?\Closure $can = null;

    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** @param array<string, mixed> $data */
    public static function render(string $template, array $data = []): void
    {
        $file = __DIR__ . '/../Views/' . $template . '.php';
        $e = [self::class, 'e'];
        $isAdmin = str_starts_with($template, 'admin/');
        $can = self::$can ?? static fn(string $p): bool => false;

        extract($data, EXTR_SKIP);
        if ($isAdmin) {
            require __DIR__ . '/../Views/admin/partials/header.php';
            require $file;
            require __DIR__ . '/../Views/admin/partials/footer.php';
            return;
        }
        require __DIR__ . '/../Views/partials/header.php';
        require $file;
        require __DIR__ . '/../Views/partials/footer.php';
    }

    public static function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }
}
