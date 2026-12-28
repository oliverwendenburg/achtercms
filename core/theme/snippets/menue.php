<?php if ($entries): ?>
<ul>
    <?php foreach ($entries as $entry): ?>
    <li class="<?= $entry['state'] ?>">
        <a href="<?= $entry['url'] ?>"<?php if ($entry['state'] === 'current'): ?> aria-current="page"<?php endif ?>><?= $entry['title'] ?></a>
        <?= snippet('menue', ['entries' => $entry['children'] ?? []]) ?>
    </li>
    <?php endforeach ?>
</ul>
<?php endif ?>
