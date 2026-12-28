<?php /* Erwartet $suche: q, gueltig, gesamt, seite, seiten, treffer (je url, typ, datum, titel_html, ausschnitt_html; die _html-Felder sind maskiert) */ ?>
<div class="schmal">
    <h1>Suche</h1>
    <?= snippet('suchformular', ['query' => $suche['q']]) ?>
    <?= snippet('suchstand') ?>
    <?php foreach ($suche['treffer'] as $hit): ?>
        <article class="treffer">
            <?php if ($hit['typ'] === 'article'): ?><p class="datum"><?= date_de($hit['datum']) ?></p><?php endif ?>
            <h2><a href="<?= $hit['url'] ?>"><?= html($hit['titel_html']) ?></a></h2>
            <p><?= html($hit['ausschnitt_html']) ?></p>
        </article>
    <?php endforeach ?>
    <?= snippet('blaettern', ['paging' => pager($suche['seite'], $suche['seiten'], ['q' => $suche['q']], 's')]) ?>
</div>
