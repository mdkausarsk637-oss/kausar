<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $view, array $data = [], int $status = 200, ?string $layout = null): void
    {
        http_response_code($status);
        if ($layout === null) {
            // Admin pages always use the admin layout. Error pages use it only for staff.
            $isAdminPage = str_starts_with($view, 'admin/');
            $isStaffError = str_starts_with($view, 'errors/')
                && Auth::hasRole(['admin', 'super_admin', 'moderator', 'support']);
            $layout = ($isAdminPage || $isStaffError) ? 'admin' : 'app';
        }
        $file = BASE_PATH . '/resources/views/' . $view . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: $view");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $content = ob_get_clean();
        $title = $title ?? config('app.name');
        require BASE_PATH . '/resources/views/layouts/' . $layout . '.php';
    }
}
