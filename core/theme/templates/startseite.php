<?php $neu = array_values($articles); $erster = $neu[0] ?? null; ?>
<section class="intro">
    <h1><?= $site['name'] ?></h1>
    <?php if ($page): ?><div class="text"><?= text($page) ?></div><?php endif ?>
</section>
<?php if ($erster): ?>
<article class="aufmacher">
    <?php if ($src = cover_url($erster, '1280x600')): ?><img src="<?= $src ?>" alt="" width="1280" height="600"><?php endif ?>
    <p class="datum"><?= date_de($erster['date']) ?></p>
    <h2><a href="<?= item_url($erster) ?>"><?= $erster['title'] ?></a></h2>
    <p><?= words($erster['teaser'], 40) ?></p>
</article>
<?php endif ?>
<?php if (count($neu) > 1): ?>
<h2 class="abschnitt">Weitere Meldungen</h2>
<div class="karten">
    <?php foreach (array_slice($neu, 1, 6) as $article): ?>
        <?= snippet('teaser', ['article' => $article]) ?>
    <?php endforeach ?>
</div>
<p class="mehr"><a href="<?= $site['url'] ?>artikel/">Alle Artikel ansehen</a></p>
<?php endif ?>
