<?php
// Editorseite: Symbole, Werkzeugleiste, Formular, Speichern, Hochladen

const ICONS = [
    'undo' => '<path d="M9 7 4 12l5 5"/><path d="M4 12h10a6 6 0 0 1 6 6"/>', 'redo' => '<path d="m15 7 5 5-5 5"/><path d="M20 12H10a6 6 0 0 0-6 6"/>',
    'bold' => '<path d="M7 5h6a3.5 3.5 0 0 1 0 7H7zM7 12h7a3.5 3.5 0 0 1 0 7H7z" stroke-width="2.6"/>', 'italic' => '<path d="M10 5h8M6 19h8M14 5l-4 14"/>',
    'underline' => '<path d="M7 4v7a5 5 0 0 0 10 0V4M5 20h14"/>',
    'style' => '<path d="M4 18 10 5l6 13M6 14h8"/><path d="M15 21h6" stroke="#df0b25" stroke-width="3"/>',
    'ul' => '<path d="M9 6h11M9 12h11M9 18h11"/><path d="M4 6h.01M4 12h.01M4 18h.01" stroke-width="3"/>', 'ol' => '<path d="M10 6h10M10 12h10M10 18h10M4 4.500 5.500 4v5M4 15c2-1.500 3 .500 1.500 2L4 19h3"/>',
    'indent' => '<path d="M4 5h16M11 10h9M11 14h9M4 19h16M4 9l3 3-3 3"/>', 'outdent' => '<path d="M4 5h16M11 10h9M11 14h9M4 19h16M7 9l-3 3 3 3"/>',
    'left' => '<path d="M4 6h16M4 10h10M4 14h16M4 18h10"/>', 'center' => '<path d="M4 6h16M7 10h10M4 14h16M7 18h10"/>',
    'right' => '<path d="M4 6h16M10 10h10M4 14h16M10 18h10"/>', 'justify' => '<path d="M4 6h16M4 10h16M4 14h16M4 18h16"/>',
    'link' => '<path d="M10 14a4 4 0 0 0 6 .400l3-3a4 4 0 0 0-5.700-5.700l-1.500 1.500M14 10a4 4 0 0 0-6-.400l-3 3a4 4 0 0 0 5.700 5.700l1.500-1.500"/>',
    'unlink' => '<path d="M14 6.500l.500-.500a4 4 0 0 1 5.500 5.700l-2 2M10 17.500l-.500.500A4 4 0 0 1 4 12.300l2-2M4 4l16 16"/>',
    'table' => '<path d="M4 5h16v14H4zM4 10h16M4 15h16M10 5v14"/>', 'hr' => '<path d="M4 12h16M8 6h8M8 18h8"/>',
    'source' => '<path d="m8 7-5 5 5 5M16 7l5 5-5 5M14 4l-4 16"/>',
    'row-above' => '<path d="M4 13h16v7H4zM12 13v7M12 3v7M8.500 6.500h7"/>', 'row-below' => '<path d="M4 4h16v7H4zM12 4v7M12 14v7M8.500 17.500h7"/>',
    'col-left' => '<path d="M13 4h7v16h-7zM13 12h7M6.500 8.500v7M3 12h7"/>', 'col-right' => '<path d="M4 4h7v16H4zM4 12h7M17.500 8.500v7M14 12h7"/>',
    'row-del' => '<path d="M4 8h16v8H4zM9.500 9.500l5 5M14.500 9.500l-5 5"/>', 'col-del' => '<path d="M8 4h8v16H8zM9.500 9.500l5 5M14.500 9.500l-5 5"/>',
    'head' => '<path d="M4 5h16v14H4zM4 10h16"/><path d="M5 7.500h14" stroke-width="4"/>', 'trash' => '<path d="M5 7h14M9 7V4h6v3M7 7l1 13h8l1-13"/>',
    'img-left' => '<path d="M4 6h8v7H4zM15 6h5M15 10h5M4 17h16M15 13h5"/>', 'img-center' => '<path d="M8 8h8v8H8zM4 4h16M4 20h16"/>',
    'bild' => '<path d="M4 5h16v14H4zM4 16l5-5 4 4 3-3 4 4"/><path d="M15 9h.01" stroke-width="3"/>', 'galerie' => '<path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/>',
    'video' => '<path d="M4 5h16v14H4zM10 9l5 3-5 3z"/>', 'downloads' => '<path d="M12 4v11M7 11l5 5 5-5M4 20h16"/>', 'abschnitt' => '<path d="M4 4h16v16H4zM8 8h3v8H8zM14 8h2v8h-2z"/>',
    'block' => '<path d="M5 5h14v14H5z"/>', 'mehr' => '<path d="M6 12h.01M12 12h.01M18 12h.01" stroke-width="3.5"/>', 'griff' => '<path d="M9 6h.01M9 12h.01M9 18h.01M15 6h.01M15 12h.01M15 18h.01" stroke-width="3"/>',
    'img-right' => '<path d="M12 6h8v7h-8zM4 6h5M4 10h5M4 17h16M4 13h5"/>', 'img-none' => '<path d="M5 5h14v14H5z"/>',
];
// Symbol je Blockart, Blöcke aus Themes bekommen "block"
const BLOCKSYMBOLE = ['text' => 'left', 'bild' => 'bild', 'bildtext' => 'img-left', 'tabelle' => 'table', 'galerie' => 'galerie', 'seitengalerie' => 'galerie',
    'video' => 'video', 'downloads' => 'downloads', 'liste' => 'ul', 'abschnitt' => 'abschnitt'];
// SVG-Symbol der Werkzeugleiste
function icon(string $name): string {
    return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.ICONS[$name].'</svg>';
}
// Werkzeugleiste samt Kontextleisten für Tabelle und Bild
function toolbar(): string {
    $b = fn($cmd, $ico, $title) => '<button type="button" data-cmd="'.$cmd.'" title="'.$title.'" aria-label="'.$title.'">'.icon($ico).'</button>';
    $t = fn($cmd, $label, $title = '') => '<button type="button" data-cmd="'.$cmd.'" title="'.($title ?: strip_tags($label)).'">'.$label.'</button>';
    $g = fn(string $klasse, string ...$x) => '<span class="'.$klasse.'">'.implode('', $x).'</span>';
    return '<div class="werkzeuge" role="toolbar" aria-label="Text gestalten" hidden>'
        .$g('gruppe', $b('undo', 'undo', 'Rückgängig (⌘Z)'), $b('redo', 'redo', 'Wiederholen (⇧⌘Z)'))
        .$g('gruppe nurtext', '<select id="absatz" title="Absatzformat" aria-label="Absatzformat"><option value="p">Text</option><option value="h2">Überschrift</option><option value="h3">Zwischenüberschrift</option><option value="blockquote">Zitat</option></select>')
        .$g('gruppe', $b('bold', 'bold', 'Fett (⌘B)'), $b('italic', 'italic', 'Kursiv (⌘I)'), $b('link', 'link', 'Link einfügen oder ändern (⌘K)'))
        .$g('gruppe nurtext', $b('insertUnorderedList', 'ul', 'Aufzählung'), $b('insertOrderedList', 'ol', 'Nummerierung'),
            '<details class="klapp"><summary title="Weitere Werkzeuge">Mehr</summary><div>',
            $g('reihe', $b('underline', 'underline', 'Unterstrichen (⌘U)'), $t('strikeThrough', '<s>S</s>', 'Durchgestrichen'), $t('superscript', 'x²', 'Hochgestellt'), $t('subscript', 'x₂', 'Tiefgestellt')),
            $g('reihe', $b('align:', 'left', 'Linksbündig'), $b('align:mitte', 'center', 'Zentriert'), $b('align:ende', 'right', 'Rechtsbündig'), $b('align:block', 'justify', 'Blocksatz')),
            $g('reihe', $b('outdent', 'outdent', 'Ausrücken'), $b('indent', 'indent', 'Einrücken'), $b('insertHorizontalRule', 'hr', 'Trennlinie'), $b('source', 'source', 'HTML-Quelltext')),
            $t('span:rot', '<span class="rot">Rot hervorheben</span>'), $t('span:gross', '<big>Große Schrift</big>'), $t('span:klein', '<small>Kleine Schrift</small>'), $t('removeFormat', 'Formatierung entfernen'),
            '</div></details>')
        .'</div>'
        // erscheinen nur an einer Tabelle bzw. an einem angeklickten Bild; im Tabellenblock steht die erste fest im Kopf
        .'<div class="kontext" id="tabellenleiste" hidden>'
        .$b('row-above', 'row-above', 'Zeile darüber').$b('row+', 'row-below', 'Zeile darunter').$b('col-left', 'col-left', 'Spalte links').$b('col+', 'col-right', 'Spalte rechts')
        .'<hr>'.$b('row-', 'row-del', 'Zeile löschen').$b('col-', 'col-del', 'Spalte löschen').$b('head', 'head', 'Erste Zeile als Kopfzeile').$b('table-block', 'abschnitt', 'Als eigenen Block herauslösen').$b('table-del', 'trash', 'Tabelle löschen').'</div>'
        .'<div class="kontext" id="bildleiste" hidden>'.$b('img:links', 'img-left', 'Links, Text fließt herum').$b('img:mitte', 'img-center', 'Zentriert').$b('img:rechts', 'img-right', 'Rechts, Text fließt herum')
        .$b('img:', 'img-none', 'Ohne Ausrichtung').'<hr>'.$b('img:weg', 'trash', 'Aus dem Text entfernen').'</div>';
}
// Editorseite eines Eintrags
function admin_edit(array $u, array $i): never {
    global $base;
    $typen = seitentypen();
    $typ = seitentyp(item_typ($i));
    // Für den Editor vollständige Adressen und Vorschaubilder einsetzen
    $zeigen = function (string $h) use ($i, $base): string {
        $h = str_replace(['src="media/', 'href="media/'], ['src="'.$base.'media/', 'href="'.$base.'media/'], $h);
        return preg_replace_callback('~<img([^>]*)data-bild="([^"]+)"~', fn($m) => '<img'.$m[1].'data-bild="'.$m[2].'" src="'.e(media_url($i['id'], html_entity_decode($m[2]), 400)).'"', $h);
    };
    $bloecke = bloecke_texte(bloecke($i), $zeigen);
    $arten = [];
    foreach ($typ['bloecke'] as $k => $a) if ($k !== 'seitengalerie' || funktion_an('seitengalerie')) $arten[$k] = $a + ['symbol' => icon(BLOCKSYMBOLE[$k] ?? 'block')];
    $data = ['id' => $i['id'], 'version' => $i['version'], 'images' => $i['images'], 'dateien' => $i['dateien'], 'limit' => upload_limit(), 'maximal' => upload_max(),
        'arten' => $arten, 'symbole' => ['griff' => icon('griff'), 'mehr' => icon('mehr')],
        'breiten' => BREITEN, 'tiefe' => BLOCKTIEFE, 'bloecke' => $bloecke, 'schema' => (object)$typ['felder'], 'felder' => (object)$i['felder']];
    $page = $i['type'] === 'page'; $on = $i['status'] === 'online';
    $list = $page && ($i['template'] ?? '') === 'artikel';
    if ($page) {
        $opts = '';
        foreach (AREAS as $k => $t) $opts .= '<option value="'.$k.'"'.($k === area($i) ? ' selected' : '').'>'.$t.'</option>';
        // Wählbar nur, wenn das Theme Typen kennt und die Seite keine andere feste Vorlage hat
        $typ = '<p class="leise">Seitentyp: <b>'.($list ? 'Artikelübersicht' : 'Seite').'</b></p>';
        if ($typen && !$list && ($i['template'] === '' || isset($typen[$i['template']]))) {
            $wahl = '<option value="">Seite</option>';
            foreach ($typen as $k => $t) $wahl .= '<option value="'.e($k).'"'.($k === $i['template'] ? ' selected' : '').'>'.e($t['titel']).'</option>';
            $typ = '<label>Seitentyp<select name="template">'.$wahl.'</select></label>';
        }
        $props = $typ
            .(darf($u, 'verschieben', item_meta($i)) ? '<label>Übergeordnete Seite<select name="parent"><option value="">(oberste Ebene)</option>'.page_options($i['id'], $i['parent'] ?? '').'</select></label>'
                .'<label>Verlinkt in<select name="area">'.$opts.'</select></label>' : '')
            .($on ? '<p class="leise">Adresse: <a target="_blank" href="'.e(item_url(item_meta($i))).'">'.e(item_url(item_meta($i))).'</a></p>' : '')
            .($list ? '<a class="knopf breit" href="'.$base.artikel_liste_url().'">Artikel verwalten</a>' : '');
    } else $props = '<label>Datum<input type="datetime-local" name="date" value="'.e(str_replace(' ', 'T', $i['date'])).'" required></label>';
    admin_page($i['title'] ?: ($page ? 'Neue Seite' : 'Neuer Artikel'),
        '<form id="editor" data-item="'.e(json_encode($data)).'">'
        .'<div class="aktionen"><span class="status '.($on ? 'online">Online' : 'entwurf">Entwurf').'</span><span id="meldung" role="status"></span>'
        .'<a class="knopf" target="_blank" href="'.$base.'admin/vorschau/'.e($i['id']).'">Vorschau</a>'
        .'<button type="button" id="zurueck" title="Änderungen verwerfen und den gespeicherten Stand laden" disabled>Zurücksetzen</button>'
        .($list ? '' : '<button type="button" data-save="draft">'.($on ? 'Offline nehmen' : 'Als Entwurf speichern').'</button>')
        .'<button type="button" class="haupt" data-save="online">'.($on ? 'Speichern' : 'Veröffentlichen').'</button></div>'
        .'<div class="spalten"><div class="schreiben">'
        .'<input name="title" class="titel" value="'.e($i['title']).'" placeholder="Titel" aria-label="Titel" required>'
        .'<div class="textfeld">'.toolbar().'<div id="bloecke" class="ebene"></div><textarea id="quelle" hidden aria-label="HTML-Quelltext"></textarea></div><div id="neuerblock"></div><div id="felder"></div></div>'
        .'<div class="rand"><section><h2>Eigenschaften</h2>'.$props.'<p><a href="'.$base.'admin/fassungen/'.e($i['id']).'">Frühere Fassungen</a></p></section>'.eigenschaften_html($u, $i)
        .'<section id="ablage"><h2>Dateien</h2><label class="knopf breit">＋ Dateien hochladen<input type="file" id="files" accept="image/*,'.implode(',', array_map(fn($e) => '.'.$e, array_keys(DATEITYPEN))).'" multiple hidden></label>'
        .'<p class="leise">Bilder, Dokumente, Video und Audio bis '.groesse(upload_max()).' je Datei. Auch zum Hierherziehen.</p><div id="bilder"></div><ul id="dateiliste"></ul></section></div></div></form>'
        .($list || !darf($u, 'loeschen', item_meta($i)) ? '' : ($page && $on ? '<div class="loeschzone"><button type="button" class="gefahr" disabled>Seite löschen</button><p class="leise">Erst offline nehmen, dann lässt sich die Seite löschen.</p></div>' : '<form method="post" action="'.$base.'admin/delete/'.e($i['id']).'" class="loeschzone" data-confirm="'.($page ? 'Seite' : 'Artikel').' wirklich löschen?">'.csrf_field()
        .'<button class="gefahr">'.($page ? 'Seite' : 'Artikel').' löschen</button></form>')), $u, $page ? $i['id'] : 'artikel');
}
// Übernimmt die Eingaben des Editors in den Eintrag: Titel, Bilder, Lage im Baum, Felder, Blöcke, Status.
// Gibt den geänderten Eintrag zurück oder eine Meldung, wenn etwas nicht stimmt; geschrieben wird hier nichts.
function eintrag_uebernehmen(array $i, array $in, array $u): array|string {
    global $base;
    $alt = $i;
    $title = trim((string)($in['title'] ?? ''));
    if ($title === '') return 'Bitte einen Titel eingeben.';
    $images = [];
    foreach ((array)($in['images'] ?? []) as $img) {
        $file = basename((string)($img['file'] ?? ''));
        if (preg_match('/\.(jpe?g|png|gif|webp)$/i', $file) && is_file(content_dir($i['dir'])."/$file")) $images[] = ['file' => $file, 'caption' => trim((string)($img['caption'] ?? '')),
            'focus' => preg_match('/^(100|\d\d?) (100|\d\d?)$/', (string)($img['focus'] ?? '')) ? $img['focus'] : ''];
    }
    // Adresse bleibt nach dem ersten Veröffentlichen stabil
    if ($i['type'] === 'page') {
        // nicht gesendet heißt unverändert, etwa ohne Recht zum Verschieben
        $parent = (string)($in['parent'] ?? $i['parent'] ?? '');
        $pages = items('page');
        for ($x = $parent, $n = 0; $x !== '' && $n < 50; $x = $pages[$x]['parent'] ?? '', $n++)
            if ($x === $i['id'] || !isset($pages[$x])) return 'Diese übergeordnete Seite ist nicht möglich.';
        $moved = $parent !== ($i['parent'] ?? '');
        $area = (string)($in['area'] ?? area($i));
        if (($moved && !darf($u, 'anlegen', ['type' => 'page', 'parent' => $parent])) || (($moved || $area !== area($i)) && !darf($u, 'verschieben', item_meta($i))))
            return 'Verschieben ist für diese Seite nicht erlaubt.';
        $i['parent'] = $parent; $i['menu'] = $area === 'menu'; $i['footer'] = $area === 'footer';
        if ($i['template'] === 'artikel') $in['status'] = 'online';
        elseif ($moved) $i['slug'] = unique_slug($i['slug'], $i);
        $typen = seitentypen();
        $typ = $in['template'] ?? null;
        if (is_string($typ) && ($i['template'] === '' || isset($typen[$i['template']])) && ($typ === '' || isset($typen[$typ]))) $i['template'] = $typ;
    }
    if (($i['template'] ?? '') !== 'artikel' && $i['status'] !== 'online' && empty($i['published'])) $i['slug'] = unique_slug($title, $i);
    $schema = seitentyp(item_typ($i))['felder'];
    if ($schema) {
        $werte = felder_pruefen($schema, (array)($in['felder'] ?? []), $i['felder'], array_column($images, 'file'), array_column($i['dateien'], 'file'));
        if (is_string($werte)) return $werte;
        $i['felder'] = $werte;
    }
    $i['title'] = $title;
    $date = str_replace('T', ' ', (string)($in['date'] ?? ''));
    if (preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d$/', $date)) $i['date'] = $date;
    $i['images'] = $images;
    // Zum Löschen vorgemerkte Dateien fallen weg; in den Papierkorb legt sie admin_save
    $weg = array_map(fn($f) => basename((string)$f), (array)($in['loeschen'] ?? []));
    $titel = [];
    foreach ((array)($in['dateien'] ?? []) as $d) $titel[(string)($d['file'] ?? '')] = mb_substr(trim(str_replace(["\r", "\n"], ' ', (string)($d['title'] ?? ''))), 0, 200);
    $dateien = [];
    foreach ($i['dateien'] as $d) if (!in_array($d['file'], $weg, true)) $dateien[] = ['title' => ($titel[$d['file']] ?? '') ?: $d['title']] + $d;
    // Text säubern, Adressen zurück auf media/…
    $saeubern = fn(string $h) => clean_html(str_replace(['src="'.$base.'media/', 'href="'.$base.'media/'], ['src="media/', 'href="media/'], $h));
    $arten = seitentyp(item_typ($i))['bloecke'];
    $bloecke = bloecke_pruefen($arten, (array)($in['bloecke'] ?? []), array_column($images, 'file'), array_column($dateien, 'file'), $saeubern, $i['bloecke']);
    if (is_string($bloecke)) return $bloecke;
    $i['html'] = implode("\n", array_filter(array_column(bloecke_flach($bloecke), 'html')));
    $galerie = array_values(array_filter($bloecke, fn($b) => $b['typ'] === 'seitengalerie'));
    if (funktion_an('seitengalerie')) $i['distribute'] = ($galerie[0]['verteilen'] ?? '') === '1';
    // Ein leerer Text mit Seitengalerie ist der Normalfall und braucht keine Blöcke
    if (array_column($bloecke, 'typ') === ['seitengalerie']) array_unshift($bloecke, ['typ' => 'text', 'html' => '']);
    $i['bloecke'] = bloecke_noetig($bloecke) ? $bloecke : [];
    $i['dateien'] = $dateien;
    $i['status'] = ($in['status'] ?? '') === 'online' ? 'online' : 'draft';
    if ($i['status'] === 'online') $i['published'] = true;
    $werte = eigenschaften_pruefen($u, $alt, $i, (array)($in['eigenschaften'] ?? []));
    if (is_string($werte)) return $werte;
    $i['eigenschaften'] = $werte;
    return $i;
}
// Speichert aus dem Editor: Sperre, Prüfung der Fassung, Schreiben. Den Inhalt prüft eintrag_uebernehmen.
function admin_save(array $u, array $old): never {
    $in = json_decode(file_get_contents('php://input'), true);
    if (!is_array($in)) json_out(['error' => 'Ungültige Daten'], 400);
    locked(function () use ($u, $in, $old) {
        $i = item_get($old['id']);
        $bisher = $i;
        if ((int)($in['version'] ?? 0) !== $i['version']) json_out(['error' => 'Jemand anderes hat inzwischen gespeichert. Bitte Text kopieren und die Seite neu laden.'], 409);
        if ($i['roh']) json_out(['error' => 'Die Textdatei enthält beschädigte Daten ('.implode(', ', array_keys($i['roh'])).'). Speichern würde sie verlieren; bitte die Administration fragen.'], 409);
        $i = eintrag_uebernehmen($i, $in, $u);
        if (is_string($i)) json_out(['error' => $i], 400);
        $i['version']++; $i['updated'] = date('Y-m-d H:i');
        $geaendert = fassung_inhalt($bisher) != fassung_inhalt($i);
        if ($geaendert) { fassung_merken($bisher); $i['sonst']['bearbeiter'] = $u['anzeige'] ?? $u['name']; }
        $vorher = adressen($i['id']);
        item_put($i);
        // erst nach dem gelungenen Speichern, sonst fehlten die Dateien im alten Stand
        foreach (array_diff(array_column($bisher['dateien'], 'file'), array_column($i['dateien'], 'file')) as $f) datei_aufheben($i, $f);
        melden('gespeichert', $i['id'], $bisher, $i, $vorher);
        json_out(['ok' => true, 'version' => $i['version'], 'status' => $i['status']]);
    });
    exit;
}
// Nimmt ein Bild oder PDF zu einem Eintrag an
function admin_upload(array $i): never {
    $file = media_upload($i['id'], $_FILES['file'] ?? []);
    $file ? json_out(['file' => $file, 'art' => DATEITYPEN[datei_endung($file)][1] ?? 'Bild']) : json_out(['error' => 'Diese Datei wird nicht angenommen: Format nicht erlaubt, Inhalt passt nicht zur Endung oder zu groß.'], 400);
}
// Nimmt ein Stück einer großen Datei an
function admin_teil(array $i): never {
    $r = media_teil($i['id'], $_FILES['file'] ?? [], (string)($_POST['upload'] ?? ''), (int)($_POST['offset'] ?? 0), (int)($_POST['total'] ?? 0), basename((string)($_POST['name'] ?? '')));
    if (isset($r['file'])) $r['art'] = DATEITYPEN[datei_endung($r['file'])][1] ?? 'Bild';
    json_out($r, isset($r['error']) ? 400 : 200);
}
