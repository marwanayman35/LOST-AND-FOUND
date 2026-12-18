<?php

/*
 * errors/error.php
 * Error page (404 not found, 419 expired form, 500 server error).
 * Variables: $status, $message
 */
?>
<div class="form-small">
    <h1>Error <?= e($status) ?></h1>
    <p><?= e($message) ?></p>
    <p><a class="btn btn-primary" href="<?= url('') ?>">Go to the home page</a></p>
</div>
