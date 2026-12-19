<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\EventDispatcher;
use App\Core\Request;
use App\Core\Session;
use App\Events\UserStatusChanged;
use App\Models\User;

/** Admin list of users, with Block / Unblock for students. */
final class UserController extends Controller
{
    private User $users;

    public function __construct()
    {
        $this->users = new User();
    }

    // GET /admin/users
    public function index(Request $request): void
    {
        $this->requireRole(Auth::ROLE_ADMIN);

        $this->view('admin/users/index', [
            'pageTitle' => 'Manage users',
            'users'     => $this->users->allWithItemCount(),
            'meId'      => Auth::id(),
        ]);
    }

    // POST /admin/users/{id}/toggle  (active <-> blocked)
    public function toggle(Request $request, string $id): void
    {
        $this->requireRole(Auth::ROLE_ADMIN);

        $target = $this->users->find((int) $id);

        if ($target === null) {
            Session::flash('error', 'User not found.');
        } elseif (!self::canBlock($target, Auth::id())) {
            Session::flash('error', 'Admins cannot be blocked.');
        } else {
            $active = (int) $target['is_active'] !== 1;  // switch it
            $this->users->setActive((int) $target['id'], $active);
            EventDispatcher::default()->dispatch(new UserStatusChanged($target, $active, Auth::id()));

            Session::flash('success', $target['full_name'] . ($active ? ' is now active again.' : ' is now blocked.'));
        }

        $this->redirect('admin/users');
    }

    /** Only students can be blocked, and never yourself. @param array<string, mixed> $target */
    public static function canBlock(array $target, ?int $meId): bool
    {
        return $target['role'] === Auth::ROLE_STUDENT && (int) $target['id'] !== $meId;
    }
}
