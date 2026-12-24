<?php
require __DIR__ . '/../../src/bootstrap.php';

$user = require_login();
$tree = toolbox_tree((int) $user['id']);

function link_row(array $link): string
{
    return '<li class="row">' . icon($link)
        . '<span class="row-text"><strong>' . e($link['title']) . '</strong><small>' . e($link['url']) . '</small></span>'
        . '<span class="row-actions"><a class="quiet" href="' . e(url('admin/link.php', ['id' => $link['id']])) . '">Bearbeiten</a>'
        . delete_button('admin/link.php', ['id' => $link['id']], "Link „{$link['title']}“ löschen?") . '</span></li>';
}

layout_start('Admin Interface', 'content'); ?>
<div class="head">
    <h1>Admin Interface</h1>
    <div class="actions">
        <a class="button" href="<?= e(url('admin/link.php')) ?>">Link hinzufügen</a>
        <a class="quiet" href="<?= e(url('admin/folder.php')) ?>">Ordner anlegen</a>
        <a class="quiet" href="<?= e(url('admin/category.php')) ?>">Kategorie anlegen</a>
    </div>
</div>
<?php if (!$tree): ?>
    <p class="empty">Noch nichts gespeichert. Füge oben deinen ersten Link hinzu.</p>
<?php endif;
foreach ($tree as $category): ?>
    <section class="manage" data-reveal>
        <div class="manage-head">
            <h2><?= e($category['name']) ?></h2>
            <span class="row-actions">
                <a class="quiet" href="<?= e(url('admin/category.php', ['id' => $category['id']])) ?>">Umbenennen</a>
                <?php if (!$category['folders'] && !$category['links']) {
                    echo delete_button('admin/category.php', ['id' => $category['id']], "Kategorie „{$category['name']}“ löschen?");
                } ?>
            </span>
        </div>
        <?php if (!$category['folders'] && !$category['links']): ?>
            <p class="empty">Noch keine Links in dieser Kategorie.</p>
        <?php else: ?>
        <ul class="rows">
            <?php foreach ($category['folders'] as $folder): ?>
                <li class="folder-group">
                    <div class="row">
                        <?= folder_icon($folder) ?>
                        <span class="row-text"><strong><?= e($folder['title']) ?></strong><small>Ordner, <?= e(plural(count($folder['links']), 'Link', 'Links')) ?></small></span>
                        <span class="row-actions">
                            <a class="quiet" href="<?= e(url('admin/link.php', ['folder' => $folder['id']])) ?>">Link hinzufügen</a>
                            <a class="quiet" href="<?= e(url('admin/folder.php', ['id' => $folder['id']])) ?>">Bearbeiten</a>
                            <?= delete_button('admin/folder.php', ['id' => $folder['id']], "Ordner „{$folder['title']}“ löschen? Seine Links bleiben in der Kategorie erhalten.") ?>
                        </span>
                    </div>
                    <?php if ($folder['links']): ?>
                        <ul class="rows nested"><?= implode('', array_map('link_row', $folder['links'])) ?></ul>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
            <?= implode('', array_map('link_row', $category['links'])) ?>
        </ul>
        <?php endif ?>
    </section>
<?php endforeach;
layout_end();
