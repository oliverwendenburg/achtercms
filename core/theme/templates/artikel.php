<article class="artikel schmal">
    <p class="datum"><?= date_de($page['date']) ?></p>
    <h1><?= $page['title'] ?></h1>
    <div class="text"><?= text($page) ?></div>
    <?= snippet('galerie') ?>
</article>
<?php $weitere = array_slice(array_filter(published(), fn($m) => $m['id'] !== $page['id']), 0, 3); ?>
<?php if ($weitere): ?>
<aside>
    <h2 class="abschnitt">Weitere Artikel</h2>
    <div class="karten">
        <?php foreach ($weitere as $article): ?>
            <?= snippet('teaser', ['article' => $article]) ?>
        <?php endforeach ?>
    </div>
</aside>
<?php endif ?>
