<?php

/*
 * admin/users/index.php
 * All users, with Block / Unblock for students.
 * Variables: $users (with item_count), $meId
 */

use App\Controllers\Admin\UserController;

?>
<h1>Manage users</h1>

<?php require __DIR__ . '/../../partials/section-menu.php'; ?>

<div class="card table-wrap">
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Student ID</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Role</th>
                <th>Items</th>
                <th>Status</th>
                <th>Joined</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user) : ?>
                <?php $active = (int) $user['is_active'] === 1; ?>
                <tr>
                    <td><?= e($user['full_name']) ?></td>
                    <td><?= e($user['student_id']) ?></td>
                    <td><?= e($user['email']) ?></td>
                    <td><?= e($user['phone']) ?></td>
                    <td><?= e(ucfirst($user['role'])) ?></td>
                    <td><?= e($user['item_count']) ?></td>
                    <td>
                        <?php if ($active) : ?>
                            <span class="badge badge-active">Active</span>
                        <?php else : ?>
                            <span class="badge badge-blocked">Blocked</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e(format_date($user['created_at'])) ?></td>
                    <td>
                        <?php if (UserController::canBlock($user, $meId)) : ?>
                            <form class="inline-form confirm-form" method="post"
                                  action="<?= url('admin/users/' . $user['id'] . '/toggle') ?>"
                                  data-confirm="<?= e(($active ? 'Block ' : 'Unblock ') . $user['full_name'] . '?') ?>">
                                <?= csrf_field() ?>
                                <?php if ($active) : ?>
                                    <button type="submit" class="btn btn-danger btn-small">Block</button>
                                <?php else : ?>
                                    <button type="submit" class="btn btn-success btn-small">Unblock</button>
                                <?php endif; ?>
                            </form>
                        <?php else : ?>
                            <span class="muted">-</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
