<div class="block-liste">
    <?php if (($block['titel'] ?? '') !== ''): ?><h2><?= $block['titel'] ?></h2><?php endif ?>
    <dl>
        <?php foreach ($block['eintraege'] ?? [] as $z): ?><div><dt><?= $z['titel'] ?></dt><dd><?= html(nl2br(out($z['text']))) ?></dd></div><?php endforeach ?>
    </dl>
</div>
