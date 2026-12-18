<?php
/*
 * notifications/index.php
 * The user's messages, newest first. Unread ones (before this visit) are highlighted.
 * Variables: $notifications
 */
?>
<h1>Notifications</h1>

<?php if ($notifications === []) : ?>
    <div class="card empty">
        <p>No notifications yet. You will get one when an admin checks your report,
            or when a possible match for your item is posted.</p>
    </div>
<?php else : ?>
    <ul class="card notification-list">
        <?php foreach ($notifications as $note) : ?>
            <li class="<?= (int) $note['is_read'] === 0 ? 'unread' : '' ?>">
                <div>
                    <?php if ((int) $note['is_read'] === 0) : ?>
                        <span class="badge badge-pending">New</span>
                    <?php endif; ?>
                    <?php if ($note['item_id'] !== null) : ?>
                        <a href="<?= url('items/' . $note['item_id']) ?>"><?= e($note['message']) ?></a>
                    <?php else : ?>
                        <?= e($note['message']) ?>
                    <?php endif; ?>
                </div>
                <span class="muted"><?= e(format_date($note['created_at'])) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
