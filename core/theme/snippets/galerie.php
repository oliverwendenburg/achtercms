<?php if ($page['images']): ?>
<div class="galerie">
    <?php foreach ($page['images'] as $image): ?>
        <?= figure($page, $image, 400) ?>
    <?php endforeach ?>
</div>
<?php endif ?>
