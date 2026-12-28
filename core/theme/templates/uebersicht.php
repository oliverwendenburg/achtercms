<?php /* Beispiel für einen eigenen Seitentyp: "Template: uebersicht" in der seite.txt zeigt die Unterseiten als Kacheln */ ?>
<h1><?= $page['title'] ?></h1>
<div class="text"><?= text($page) ?></div>
<div class="kacheln">
    <?php foreach (menu($page['id'], 1) as $entry): ?>
        <a href="<?= $entry['url'] ?>"><?= $entry['title'] ?></a>
    <?php endforeach ?>
</div>
<?= snippet('galerie') ?>
