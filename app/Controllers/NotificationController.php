<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Models\Notification;

/** The logged-in user's notifications (written by the Observer listeners). */
final class NotificationController extends Controller
{
    // GET /notifications
    public function index(Request $request): void
    {
        $this->requireLogin();

        $notifications = new Notification();
        $userId = (int) Auth::id();
        $list = $notifications->forUser($userId);

        // Opening the page reads them all. The list above still shows which ones were new.
        $notifications->markAllRead($userId);

        $this->view('notifications/index', [
            'pageTitle'     => 'Notifications',
            'notifications' => $list,
        ]);
    }
}
