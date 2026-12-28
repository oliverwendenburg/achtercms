<figure class="block-tabelle<?= ($block['daten'] ?? '') === '1' ? ' daten' : '' ?>">
    <?php if (($block['titel'] ?? '') !== ''): ?><figcaption><?= $block['titel'] ?></figcaption><?php endif ?>
    <?= $html ?>
</figure>
