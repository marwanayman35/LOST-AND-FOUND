<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

/**
 * Base class of every controller.
 * Gives the common tools: show a view, redirect, and protect pages by role.
 */
abstract class Controller
{
    /** @param array<string, mixed> $data */
    protected function view(string $view, array $data = []): void
    {
        View::render($view, $data);
    }

    /** Show the "404 Not found" page (e.g. an id that does not exist). */
    protected function notFound(string $message = 'The page you asked for does not exist.'): void
    {
        http_response_code(404);
        $this->view('errors/error', ['pageTitle' => 'Not found', 'status' => 404, 'message' => $message]);
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . url($path));
        exit;
    }

    /** Only visitors may continue (login and register pages). */
    protected function requireGuest(): void
    {
        if (Auth::check()) {
            $this->redirect('');
        }
    }

    /** Only logged-in users with an active (not blocked) account may continue. */
    protected function requireLogin(): void
    {
        if (!Auth::check()) {
            Session::flash('error', 'Please log in first.');
            $this->redirect('login');
        }

        // Check the account again, in case an admin blocked it after the user logged in
        if (!(new User())->isActive((int) Auth::id())) {
            Auth::logout();
            Session::flash('error', 'Your account is blocked. Please contact the admin.');
            $this->redirect('login');
        }
    }

    /** Only logged-in users with one of the given roles may continue, e.g. requireRole('admin'). */
    protected function requireRole(string ...$roles): void
    {
        $this->requireLogin();

        if (!Auth::hasRole(...$roles)) {
            Session::flash('error', 'You are not allowed to open that page.');
            $this->redirect('');
        }
    }
}
