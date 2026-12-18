<?php
/*
 * auth/register.php
 * The sign-up form for students.
 * Variables: $errors
 * The HTML limits (required, maxlength, minlength) match the server rules in AuthController::REGISTER_RULES.
 */
?>
<div class="form-small">
    <h1>Create an account</h1>

    <?php require __DIR__ . '/../partials/errors.php'; ?>

    <form class="card" method="post" action="<?= url('register') ?>">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="full_name">Full name</label>
            <input type="text" id="full_name" name="full_name" maxlength="100" required
                   value="<?= e(old('full_name')) ?>">
        </div>

        <div class="form-group">
            <label for="student_id">Student ID (optional)</label>
            <input type="text" id="student_id" name="student_id" maxlength="30"
                   value="<?= e(old('student_id')) ?>">
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" maxlength="150" required
                   value="<?= e(old('email')) ?>">
        </div>

        <div class="form-group">
            <label for="phone">Phone (optional)</label>
            <input type="tel" id="phone" name="phone" maxlength="30"
                   value="<?= e(old('phone')) ?>">
        </div>

        <div class="form-group">
            <label for="password">Password (at least 6 characters)</label>
            <input type="password" id="password" name="password" minlength="6" required>
        </div>

        <div class="form-group">
            <label for="password_confirm">Confirm password</label>
            <input type="password" id="password_confirm" name="password_confirm" minlength="6" required>
        </div>

        <button type="submit" class="btn btn-primary">Create account</button>
    </form>

    <p class="muted">Already have an account? <a href="<?= url('login') ?>">Log in</a></p>
</div>
