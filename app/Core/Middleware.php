<?php
declare(strict_types=1);

namespace App\Core;

final class Middleware
{
    public static function handle(string $name): void
    {
        switch ($name) {
            case 'csrf':
                if (!hash_equals(csrf_token(), (string) ($_POST['_token'] ?? ''))) {
                    http_response_code(419);
                    exit('Your session expired. Please reload the page and try again.');
                }
                break;
            case 'guest':
                if (Auth::check()) {
                    redirect('/dashboard');
                }
                break;
            case 'auth':
                if (!Auth::check()) {
                    flash('error', 'Please sign in to continue.');
                    redirect('/login');
                }
                break;
            case 'verified':
                if (!Auth::check() || empty(Auth::user()['email_verified_at'])) {
                    flash('error', 'Verify your email address before making this request.');
                    redirect('/dashboard');
                }
                break;
            case 'admin':
                if (!Auth::check()) {
                    redirect('/login');
                }
                if (!Auth::hasRole(['admin', 'super_admin'])) {
                    View::render('errors/403', [], 403);
                    exit;
                }
                break;
            case 'webhook':
                break;
            default:
                throw new \LogicException("Unknown middleware: $name");
        }
    }
}
