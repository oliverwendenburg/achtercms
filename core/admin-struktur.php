<?php
// Übersicht über alle Seiten: das Dashboard, wenn es keine Artikel gibt. Je Seite der obersten Ebene eine Karte.

function struktur_html(array $u): string {
    $bereiche = '';
    foreach (AREAS as $key => $label) {
        $karten = '';
        foreach (children('') as $m) if (area($m) === $key) $karten .= '<ul class="karte">'.struktur_knoten($u, $m, 0).'</ul>';
        if ($karten !== '') $bereiche .= '<section><h2>'.$label.'</h2><div class="struktur-karten">'.$karten.'</div></section>';
    }
    return liste_kopf('Übersicht', count(items('page')).' Seiten',
            '<input type="search" id="strukturfilter" placeholder="Seite suchen" aria-label="Seite suchen" autocomplete="off">')
        .'<div class="struktur">'.($bereiche ?: '<p class="leise">Noch keine Seiten.</p>').'<p class="leise" id="struktur-leer" hidden>Keine Seite gefunden.</p></div>';
}
function struktur_knoten(array $u, array $m, int $tiefe): string {
    global $base;
    $titel = $m['title'] ?: 'Ohne Titel';
    $sub = '';
    if ($tiefe < 8) foreach (children($m['id']) as $c) $sub .= struktur_knoten($u, $c, $tiefe + 1);
    return '<li data-titel="'.e(mb_strtolower($titel)).'"><div class="struktur-zeile">'
        .(can_edit($u, $m) ? '<a href="'.$base.'admin/edit/'.e($m['id']).'">'.e($titel).'</a>' : '<span class="leise">'.e($titel).'</span>')
        .($m['status'] !== 'online' ? '<em class="marker">Entwurf</em>' : '')
        .(visible($m) ? '<a class="ansehen" href="'.e(item_url($m)).'" target="_blank" title="Ansehen" aria-label="'.e($titel).' ansehen">↗</a>' : '')
        .(darf($u, 'anlegen', ['type' => 'page', 'parent' => $m['id']]) ? '<form method="post" action="'.$base.'admin/neu-seite">'.csrf_field()
            .'<button class="link" name="parent" value="'.e($m['id']).'" title="Unterseite anlegen" aria-label="Unterseite zu '.e($titel).' anlegen">＋</button></form>' : '')
        .'</div>'.($sub ? "<ul>$sub</ul>" : '').'</li>';
}
