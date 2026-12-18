<?php
/*
 * partials/errors.php
 * The red box with the list of form errors.
 * Variables: $errors (a list or a field => message array; nothing is shown when it is empty)
 */
?>
<?php if (!empty($errors)) : ?>
    <div class="alert alert-error" role="alert">
        <strong>Please fix these problems:</strong>
        <ul>
            <?php foreach ($errors as $error) : ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
