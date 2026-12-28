<?php $monate = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember']; sort($months); ?>
<h1><?= $title ?></h1>
<?php if ($page): ?><div class="text"><?= text($page) ?></div><?php endif ?>
<nav class="filter" aria-label="Jahre">
    <a<?php if ($year === ''): ?> aria-current="page"<?php endif ?> href="<?= $site['url'] ?>artikel/">Alle</a>
    <?php foreach ($years as $y): ?>
        <a<?php if ($y === $year): ?> aria-current="page"<?php endif ?> href="<?= $site['url'] ?>artikel/<?= $y ?>/"><?= $y ?></a>
    <?php endforeach ?>
</nav>
<?php if ($months): ?>
<nav class="filter" aria-label="Monate">
    <?php foreach ($months as $m): ?>
        <a<?php if ($m === $month): ?> aria-current="page"<?php endif ?> href="<?= $site['url'] ?>artikel/<?= $year ?>/<?= $m ?>/"><?= $monate[$m] ?></a>
    <?php endforeach ?>
</nav>
<?php endif ?>
<div class="karten">
    <?php foreach ($paging['items'] as $article): ?>
        <?= snippet('teaser', ['article' => $article]) ?>
    <?php endforeach ?>
</div>
<?php if (!$paging['total']): ?><p>Keine Artikel gefunden.</p><?php endif ?>
<?= snippet('blaettern') ?>
