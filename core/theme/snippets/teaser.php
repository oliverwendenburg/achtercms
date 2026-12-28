<article class="karte">
    <?php if ($src = cover_url($article, '400x267')): ?><img loading="lazy" src="<?= $src ?>" alt="" width="400" height="267"><?php endif ?>
    <div>
        <p class="datum"><?= date_de($article['date']) ?></p>
        <h3><a href="<?= item_url($article) ?>"><?= $article['title'] ?></a></h3>
        <p><?= words($article['teaser'], 22) ?></p>
    </div>
</article>
