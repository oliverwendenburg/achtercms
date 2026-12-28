<?php if ($paging['pages'] > 1): ?>
<nav class="pagination" aria-label="Seiten">
    <ul>
        <li><a<?php if ($paging['prev']): ?> href="<?= $paging['prev'] ?>"<?php else: ?> class="disabled"<?php endif ?> aria-label="Vorherige Seite">&lt;</a></li>
        <?php foreach ($paging['links'] as $link): ?>
            <?php if (!$link): ?>
                <li><a class="disabled">…</a></li>
            <?php elseif ($link['current']): ?>
                <li><a class="disabled" aria-current="page"><?= $link['number'] ?></a></li>
            <?php else: ?>
                <li><a href="<?= $link['url'] ?>"><?= $link['number'] ?></a></li>
            <?php endif ?>
        <?php endforeach ?>
        <li><a<?php if ($paging['next']): ?> href="<?= $paging['next'] ?>"<?php else: ?> class="disabled"<?php endif ?> aria-label="Nächste Seite">&gt;</a></li>
    </ul>
</nav>
<?php endif ?>
