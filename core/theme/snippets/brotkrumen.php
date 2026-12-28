<?php $trail = trail($page); if (count($trail) > 1): ?>
<nav class="brotkrumen" aria-label="Pfad">
    <?php foreach (array_slice($trail, 0, -1) as $step): ?>
        <a href="<?= item_url($step) ?>"><?= $step['title'] ?></a> ›
    <?php endforeach ?>
    <span><?= $page['title'] ?></span>
</nav>
<?php endif ?>
