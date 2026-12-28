<?php if ($dateien): $d = $dateien[0]; $quelle = $site['url'].'media/'.$page['id'].'/'.rawurlencode($d['file']); ?>
<figure class="block-video">
    <?php if ($d['art'] === 'Video'): ?><video controls preload="metadata" playsinline src="<?= $quelle ?>"></video>
    <?php else: ?><audio controls preload="metadata" src="<?= $quelle ?>"></audio><?php endif ?>
    <?php if (($block['unterschrift'] ?? '') !== ''): ?><figcaption><?= $block['unterschrift'] ?></figcaption><?php endif ?>
</figure>
<?php endif ?>
