<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Models\AuditLog;
use App\Models\Item;
use App\Models\User;

/** The admin dashboard: number boxes, the reports waiting for a check, and the latest activity. */
final class DashboardController extends Controller
{
    // GET /admin  (the menu and the admin tabs use /admin/dashboard)
    public function home(Request $request): void
    {
        $this->redirect('admin/dashboard');
    }

    // GET /admin/dashboard
    public function index(Request $request): void
    {
        $this->requireRole(Auth::ROLE_ADMIN);

        $items = new Item();

        $this->view('admin/dashboard', [
            'pageTitle'    => 'Admin dashboard',
            'userCount'    => (new User())->count(),
            'statusCounts' => $items->statusCounts(),
            'pendingItems' => $items->adminList(['status' => Item::STATUS_PENDING], 100, true),
            'activity'     => (new AuditLog())->latest(5),
        ]);
    }
}
