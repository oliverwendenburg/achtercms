<div class="block-bildtext <?= $block['lage'] ?? '' ?>">
    <?php if ($bilder): ?><?= figure($page, $bilder[0], 900) ?><?php endif ?>
    <div><?= $html ?></div>
</div>
