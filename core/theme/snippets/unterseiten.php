<?php /* Seiten eines Bereichs als Seitennavigation: die oberste Seite im Pfad und ihre Unterseiten */
$oben = trail($page)[0]; $liste = menu($oben['id'], 2); ?>
<?php if ($liste): ?>
<nav class="bereich" aria-label="In diesem Bereich">
    <p><a href="<?= item_url($oben) ?>"<?php if ($oben['id'] === $page['id']): ?> aria-current="page"<?php endif ?>><?= $oben['title'] ?></a></p>
    <?= snippet('menue', ['entries' => $liste]) ?>
</nav>
<?php endif ?>
