<div class="mit-bereich">
    <?= snippet('unterseiten') ?>
    <article>
        <h1><?= $page['title'] ?></h1>
        <div class="text"><?= text($page) ?></div>
        <?= snippet('galerie') ?>
    </article>
</div>
