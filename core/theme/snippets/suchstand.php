<?php if ($suche['q'] !== ''): ?>
<p class="suchstand"><?php if (!$suche['gueltig']): ?>Bitte mindestens zwei Zeichen eingeben.<?php elseif (!$suche['gesamt']): ?>Nichts gefunden für „<?= $suche['q'] ?>“.<?php else: ?><?= $suche['gesamt'] ?> Treffer für „<?= $suche['q'] ?>“<?php endif ?></p>
<?php endif ?>
