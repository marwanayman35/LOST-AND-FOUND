<?php

/*
 * layouts/main.php
 * The frame of every page: <head>, navbar, flash messages, the page ($content) and the footer.
 * Variables: $pageTitle, $content
 */

use App\Core\Config;
use App\Core\Session;

$appName = (string) Config::get('app.name');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? '') ?> | <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>

<header class="navbar">
    <div class="container navbar-inner">
        <a class="brand" href="<?= url('') ?>"><?= e($appName) ?></a>

        <!-- Only visible on small screens: shows or hides the links (see main.js) -->
        <button type="button" class="menu-button" id="menu-button">Menu</button>

        <?php require __DIR__ . '/../partials/nav.php'; ?>
    </div>
</header>

<main class="container">
    <?php foreach (Session::pullFlashes() as $flash) : ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>

    <?= $content ?>
</main>

<footer class="footer">
    <div class="container">
        &copy; <?= date('Y') ?> <?= e($appName) ?>
    </div>
</footer>

<script src="<?= url('assets/js/main.js') ?>"></script>
</body>
</html>
