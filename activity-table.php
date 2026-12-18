<?php
/*
 * partials/activity-table.php
 * Rows of the audit log. Variables: $entries (from AuditLog::latest)
 */

// The first part of the action ("item.verified" -> "verified") picks the badge colour
$activityBadge = static function (string $action): string {
    $word = substr($action, strpos($action, '.') + 1);
    $class = match ($word) {
        'verified', 'unblocked' => 'badge-verified',
        'rejected', 'blocked'   => 'badge-rejected',
        'resolved'              => 'badge-resolved',
        default                 => 'badge-pending',
    };
    return '<span class="badge ' . $class . '">' . e(ucfirst($word === 'resolved' ? 'returned' : $word)) . '</span>';
};
?>
<?php if ($entries === []) : ?>
    <div class="card empty">
        <p>No activity yet. Verifying, rejecting, returning, deleting and blocking are recorded here.</p>
    </div>
<?php else : ?>
    <div class="card table-wrap">
        <table>
            <thead>
                <tr>
                    <th>When</th>
                    <th>Who</th>
                    <th>Action</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($entries as $entry) : ?>
                    <tr>
                        <td class="nowrap"><?= e(format_date($entry['created_at'])) ?>
                            <span class="muted"><?= e(date('H:i', strtotime((string) $entry['created_at']))) ?></span></td>
                        <td><?= $entry['actor_name'] === null ? '<span class="muted">(deleted user)</span>' : e($entry['actor_name']) ?></td>
                        <td><?= $activityBadge($entry['action']) ?></td>
                        <td>
                            <?php if ($entry['subject_type'] === 'item' && $entry['action'] !== 'item.deleted') : ?>
                                <a href="<?= url('items/' . $entry['subject_id']) ?>"><?= e($entry['description']) ?></a>
                            <?php else : ?>
                                <?= e($entry['description']) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
