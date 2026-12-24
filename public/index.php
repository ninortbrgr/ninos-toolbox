<?php
require __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$tree = toolbox_tree((int) $user['id']);

if (isset($_GET['folder'])) {
    $folder = find_own_or_404('folders', (int) $user['id'], query_id('folder'));
    $links = array_filter(links((int) $user['id']), fn($link) => $link['folder_id'] === $folder['id']);

    // Ohne JavaScript (oder in neuem Tab geöffnet) ist der Ordner eine eigene Seite.
    layout_start($folder['title'], 'toolbox'); ?>
    <section class="chapter">
        <p class="back"><a href="<?= e(url()) ?>">Alle Links</a></p>
        <h1 class="chapter-title"><span data-reveal><?= e($folder['title']) ?></span></h1>
        <?php if ($links): ?>
            <ul class="apps"><?= implode('', array_map(fn($link) => link_app($link), $links)) ?></ul>
        <?php else: ?>
            <p class="empty">Dieser Ordner ist noch leer.</p>
        <?php endif ?>
    </section>
    <?php layout_end();
    exit;
}

$tree = array_filter($tree, fn($category) => $category['folders'] || $category['links']);

layout_start('Toolbox', 'toolbox');
if (!$tree): ?>
    <section class="chapter">
        <h1 class="chapter-title"><span data-reveal>Noch leer.</span></h1>
        <p class="lead">Speichere deinen ersten Link. Die passende Kategorie legst du dabei gleich mit an.</p>
        <a class="button" href="<?= e(url('admin/link.php')) ?>">Ersten Link hinzufügen</a>
    </section>
<?php else: ?>
    <h1 class="visually-hidden">Toolbox</h1>
    <?php foreach ($tree as $category): ?>
        <section class="chapter" data-chapter>
            <h2 class="chapter-title"><span data-reveal><?= e($category['name']) ?></span></h2>
            <ul class="apps">
                <?php foreach ($category['folders'] as $folder) {
                    echo folder_app($folder);
                    foreach ($folder['links'] as $link) {
                        echo link_app($link, $folder);
                    }
                }
                foreach ($category['links'] as $link) {
                    echo link_app($link);
                } ?>
            </ul>
        </section>
    <?php endforeach ?>
    <p class="no-results" data-no-results hidden>Kein Treffer.</p>
    <dialog class="folder" data-folder-dialog aria-labelledby="folder-title">
        <h2 id="folder-title"></h2>
        <ul class="apps"></ul>
        <p class="empty" hidden>Dieser Ordner ist noch leer.</p>
        <button class="pill" type="button" data-close>Schließen</button>
    </dialog>
<?php endif;
layout_end();
