<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;

/** Shared permission and CSRF checks for admin controllers. Requires $this->rbac. */
trait AdminGuard
{
    protected function guard(string $permission): int
    {
        $uid = Session::userId();
        if ($uid === null) {
            View::redirect('/login');
        }
        if (!$this->rbac->can($uid, $permission)) {
            http_response_code(403);
            View::render('admin/forbidden', ['permission' => $permission]);
            exit;
        }
        return $uid;
    }

    protected function requireCsrf(): void
    {
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            exit('Invalid or expired form. Reload the page and try again.');
        }
    }
}
