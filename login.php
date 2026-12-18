<?php
/*
 * auth/login.php
 * The login form.
 * Variables: $errors
 */
?>
<div class="form-small">
    <h1>Log in</h1>

    <?php require __DIR__ . '/../partials/errors.php'; ?>

    <form class="card" method="post" action="<?= url('login') ?>">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" maxlength="150" required autofocus
                   value="<?= e(old('email')) ?>">
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>

        <button type="submit" class="btn btn-primary">Log in</button>
    </form>

    <p class="muted">No account yet? <a href="<?= url('register') ?>">Register here</a></p>
</div>
