<?php

/*
 * admin/activity.php
 * The audit log: who did what and when (written by the WriteAuditLog listener).
 * Variables: $entries
 */

use App\Core\View;

?>
<h1>Activity log</h1>

<?php require __DIR__ . '/../partials/section-menu.php'; ?>

<p class="muted">The latest 200 actions. Entries stay here even after the item or user is deleted.</p>

<?= View::capture('partials/activity-table', ['entries' => $entries]) ?>
