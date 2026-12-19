<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Models\AuditLog;

/** The activity (audit) log: the latest 200 actions, written by the WriteAuditLog listener. */
final class ActivityController extends Controller
{
    // GET /admin/activity
    public function index(Request $request): void
    {
        $this->requireRole(Auth::ROLE_ADMIN);

        $this->view('admin/activity', [
            'pageTitle' => 'Activity log',
            'entries'   => (new AuditLog())->latest(200),
        ]);
    }
}
