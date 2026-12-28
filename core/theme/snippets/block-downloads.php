<div class="block-downloads">
    <?php if (($block['titel'] ?? '') !== ''): ?><h2><?= $block['titel'] ?></h2><?php endif ?>
    <ul>
        <?php foreach ($dateien as $d): ?>
            <li><a href="<?= $site['url'].'media/'.$page['id'].'/'.rawurlencode($d['file']) ?>"><?= $d['title'] ?></a> <small><?= $d['art'] ?>, <?= groesse($d['size']) ?></small></li>
        <?php endforeach ?>
    </ul>
</div>
