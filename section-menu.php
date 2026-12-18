<?php
/*
 * partials/section-menu.php
 * The row of "pill" buttons under a page title (e.g. Dashboard / Items / Users / Menu in the admin area).
 * It shows the SUB-ITEMS of the top-level menu item that contains the current page,
 * so it comes from the same self-referencing `menus` table as the navbar.
 */

$sectionPath = current_path();
$section = null;
foreach (menu_tree() as $sectionTop) {
    if ($sectionTop->hasChildren() && $sectionTop->containsCurrent($sectionPath)) {
        $section = $sectionTop;
        break;
    }
}
?>
<?php if ($section !== null) : ?>
    <nav class="admin-menu" aria-label="<?= e($section->title) ?> menu">
        <?php foreach ($section->children() as $sectionChild) : ?>
            <a href="<?= e(menu_href($sectionChild)) ?>"
               class="<?= $sectionChild->isCurrent($sectionPath) ? 'active' : '' ?>"><?= e($sectionChild->title) ?></a>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>
