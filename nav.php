<?php

/*
 * partials/nav.php
 * The navbar links. Used by the layout (layouts/main.php).
 *
 * The main links come from the self-referencing `menus` table (admins edit them on the
 * "Menu" admin page); each role only sees its own items. The right side (name, Login,
 * Register, Logout) depends on the session, so it stays here.
 */

use App\Core\Auth;
use App\Core\View;
use App\Models\Notification;

$navUser = Auth::user();
$navFirstName = $navUser === null ? "" : explode(" ", $navUser["full_name"])[0];
$navUnread = $navUser === null ? 0 : (new Notification())->unreadCount((int) $navUser["id"]);
// The red count next to "Notifications" when something is unread (an int, so safe to print as it is)
$navBadge = $navUnread === 0
    ? ''
    : '<span class="nav-count" aria-label="' . $navUnread . ' unread">' . $navUnread . '</span>';
?>
<nav class="nav-links" id="nav-links" aria-label="Main menu">
    <?= View::capture('partials/menu-items', [
        'nodes'       => menu_tree(),
        'currentPath' => current_path(),
        'depth'       => 0,
    ]) ?>

    <div class="nav-right">
        <?php if (Auth::check()) : ?>
            <a href="<?= url('notifications') ?>" class="<?= current_path() === '/notifications' ? 'active' : '' ?>">Notifications<?= $navBadge ?></a>
            <span class="nav-hello">Hi, <?= e($navFirstName) ?></span>
            <form class="inline-form" method="post" action="<?= url('logout') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="link-button">Logout</button>
            </form>
        <?php else : ?>
            <a href="<?= url('login') ?>">Login</a>
            <a class="btn btn-primary btn-small" href="<?= url('register') ?>">Register</a>
        <?php endif; ?>
    </div>
</nav>
