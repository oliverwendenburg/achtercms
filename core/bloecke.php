<?php
// Blöcke: Eine Seite besteht aus frei sortierbaren Abschnitten. Jede Blockart ist nur eine Feldbeschreibung
// (core/felder.php) und eine Vorlage snippets/block-<art>.php. Themes ergänzen eigene Arten über die Seitentypen.
// Ohne gespeicherte Blöcke gilt wie bisher: ein Textblock und darunter die Seitengalerie.
// Layout: Blöcke mit "breite" stehen nebeneinander, ein Block mit "innen" enthält unter "bloecke" weitere Blöcke.
const BLOCKARTEN = [
    'text' => ['titel' => 'Text', 'felder' => ['html' => ['typ' => 'html', 'label' => 'Text']]],
    'bild' => ['titel' => 'Bild', 'felder' => ['bild' => 'bild']],
    'bildtext' => ['titel' => 'Bild mit Text', 'felder' => ['bild' => 'bild', 'lage' => ['typ' => 'auswahl', 'label' => 'Bild steht', 'optionen' => ['links', 'rechts'], 'vorgabe' => 'links'],
        'html' => ['typ' => 'html', 'label' => 'Text']]],
    'tabelle' => ['titel' => 'Tabelle', 'felder' => ['html' => ['typ' => 'html', 'label' => 'Tabelle', 'tabelle' => true],
        'titel' => ['typ' => 'text', 'label' => 'Überschrift'], 'daten' => ['typ' => 'haken', 'label' => 'Datentabelle: getönte Zeilen, Zahlen rechts, feste Kopfzeile']]],
    'galerie' => ['titel' => 'Galerie', 'felder' => ['bilder' => 'bilder']],
    'video' => ['titel' => 'Video oder Audio', 'felder' => ['datei' => ['typ' => 'datei', 'label' => 'Datei', 'endungen' => ['mp4', 'webm', 'mp3', 'm4a']], 'unterschrift' => 'text']],
    'downloads' => ['titel' => 'Downloads', 'felder' => ['titel' => ['typ' => 'text', 'label' => 'Überschrift'], 'dateien' => 'dateien']],
    'liste' => ['titel' => 'Liste', 'felder' => ['titel' => ['typ' => 'text', 'label' => 'Überschrift'],
        'eintraege' => ['typ' => 'liste', 'label' => 'Einträge', 'felder' => ['titel' => 'text', 'text' => 'mehrzeilig']]]],
    'abschnitt' => ['titel' => 'Abschnitt', 'innen' => true, 'felder' => ['flaeche' => ['typ' => 'auswahl', 'label' => 'Hintergrund', 'optionen' => ['ohne', 'hinterlegt', 'gerahmt'], 'vorgabe' => 'ohne']]],
    'seitengalerie' => ['titel' => 'Seitengalerie: übrige Bilder', 'felder' => ['verteilen' => ['typ' => 'haken', 'label' => 'Bilder automatisch im Text verteilen']]],
];
const BREITEN = ['1/4', '1/3', '1/2', '2/3', '3/4'];   // ohne Angabe: volle Breite
const BLOCKTIEFE = 3;                                  // so tief dürfen Abschnitte ineinander stehen

// Alle Blöcke hintereinander, auch die in Abschnitten. $ganz: Abschnitte samt ihrem Inhalt
function bloecke_flach(array $bloecke, bool $ganz = false): array {
    $aus = [];
    foreach ($bloecke as $b) { $aus[] = $ganz ? $b : array_diff_key($b, ['bloecke' => 1]); array_push($aus, ...bloecke_flach($b['bloecke'] ?? [], $ganz)); }
    return $aus;
}
// Wendet $f auf jeden Text der Blöcke an, auch in Abschnitten
function bloecke_texte(array $bloecke, callable $f): array {
    foreach ($bloecke as &$b) {
        if (isset($b['html'])) $b['html'] = $f($b['html']);
        if (isset($b['bloecke'])) $b['bloecke'] = bloecke_texte($b['bloecke'], $f);
    }
    return $bloecke;
}
// Die Blöcke eines Eintrags, auch für Seiten ohne gespeicherte Blöcke
function bloecke(array $item): array {
    $da = $item['bloecke'] ?: [['typ' => 'text', 'html' => $item['html']], ['typ' => 'seitengalerie', 'verteilen' => $item['distribute'] ? '1' : '']];
    return funktion_an('seitengalerie') ? $da : array_values(array_filter($da, fn($b) => $b['typ'] !== 'seitengalerie'));
}
// Prüft die Blöcke aus dem Editor. $html säubert Textfelder. Gibt Fehlermeldung oder Liste zurück.
function bloecke_pruefen(array $arten, array $eingabe, array $bilder, array $dateien, callable $html, array $alt = []): array|string {
    $alt = bloecke_flach($alt, true);
    return bloecke_ebene($arten, $eingabe, $bilder, $dateien, $html, $alt, 0);
}
// Eine Ebene davon. $alt sind die noch nicht zugeordneten gespeicherten Blöcke.
function bloecke_ebene(array $arten, array $eingabe, array $bilder, array $dateien, callable $html, array &$alt, int $tiefe): array|string {
    if (count($eingabe) > 200) return 'Höchstens 200 Blöcke je Seite.';
    $aus = [];
    foreach (array_values($eingabe) as $n => $b) {
        $art = is_array($b) ? (string)($b['typ'] ?? '') : '';
        if (!isset($arten[$art])) {
            // Blockart, die es (bei diesem Seitentyp) nicht gibt: den gespeicherten Stand unverändert behalten
            foreach ($alt as $k => $a) if ($art !== '' && $a['typ'] === $art) { $aus[] = $a; unset($alt[$k]); break; }
            continue;
        }
        $felder = $arten[$art]['felder'];
        $z = ['typ' => $art];
        foreach ($felder as $name => $d) if ($d['typ'] === 'html') {
            $z[$name] = $html((string)($b[$name] ?? ''));
            if (!empty($d['tabelle'])) $z[$name] = preg_match('~<table.*</table>~s', $z[$name], $m) ? $m[0] : '';
        }
        $rest = array_filter($felder, fn($d) => $d['typ'] !== 'html');
        $werte = felder_pruefen($rest, array_intersect_key($b, $rest) + array_map(fn() => '', $rest), [], $bilder, $dateien);
        if (is_string($werte)) return 'Block '.($n + 1).' ('.$arten[$art]['titel'].'): '.$werte;
        $z += $werte;
        if (!empty($arten[$art]['innen'])) {
            if ($tiefe >= BLOCKTIEFE) return 'Abschnitte lassen sich höchstens '.BLOCKTIEFE.'-mal ineinander setzen.';
            $innen = bloecke_ebene(array_diff_key($arten, ['seitengalerie' => 1]), (array)($b['bloecke'] ?? []), $bilder, $dateien, $html, $alt, $tiefe + 1);
            if (is_string($innen)) return $arten[$art]['titel'].', '.$innen;
            $z['bloecke'] = $innen;
        }
        $leer = !array_filter($z, fn($w, $k) => !in_array($k, ['typ', 'lage', 'flaeche'], true) && $w !== '' && $w !== [], ARRAY_FILTER_USE_BOTH);
        if ($art !== 'seitengalerie' && in_array($b['breite'] ?? '', BREITEN, true)) $z['breite'] = $b['breite'];
        if ($art === 'seitengalerie' || !$leer) $aus[] = $z;
    }
    return $aus;
}
// Braucht es das Feld "Bloecke"? Ein Textblock mit Seitengalerie am Ende ist der Normalfall ohne.
function bloecke_noetig(array $bloecke): bool {
    return array_column($bloecke, 'typ') !== (funktion_an('seitengalerie') ? ['text', 'seitengalerie'] : ['text']) || isset($bloecke[0]['breite']);
}
// Alle Werte aus Blöcken oder Feldern, außer Blockart und Text. Darunter sind die ausgewählten Dateien,
// egal wie ein Theme seine Felder nennt.
function werte_flach(array $daten): array {
    $aus = [];
    foreach ($daten as $k => $w) {
        if ($k === 'typ' || $k === 'html') continue;
        if (is_array($w)) array_push($aus, ...werte_flach($w)); else $aus[] = (string)$w;
    }
    return $aus;
}
// Ist die Datei auf der veröffentlichten Seite zu sehen?
function datei_verwendet(array $item, string $file): bool {
    if (str_contains(rawurldecode(html_entity_decode($item['html'])), "media/{$item['id']}/$file\"")
        || in_array($file, werte_flach($item['bloecke']), true) || in_array($file, werte_flach($item['felder']), true)) return true;
    // von einer anderen sichtbaren Seite verlinkt
    foreach (alle() as $m) if (in_array("{$item['id']}/$file", $m['fremd'] ?? [], true) && visible($m)) return true;
    $bild = array_search($file, array_column($item['images'], 'file'), true);
    // Bilder: ohne Blöcke alle, sonst über die Seitengalerie; das erste Bild dient als Vorschaubild
    return $bild !== false && ($bild === 0 || (funktion_an('seitengalerie') && (!$item['bloecke'] || in_array('seitengalerie', array_column($item['bloecke'], 'typ'), true))));
}
// Text der Blöcke außerhalb der Textfelder, für die Suche
function bloecke_text(string $json): string {
    $aus = [];
    foreach (bloecke_flach(json_decode($json, true) ?: []) as $b) {
        unset($b['typ'], $b['breite'], $b['flaeche'], $b['daten'], $b['html'], $b['bild'], $b['bilder'], $b['datei'], $b['dateien'], $b['lage'], $b['verteilen']);
        array_walk_recursive($b, function ($w) use (&$aus) { $aus[] = $w; });
    }
    return implode(' ', $aus);
}
// Alle Blöcke als HTML
function bloecke_html(array $item): string {
    $bilder = array_column($item['images'], null, 'file'); $dateien = array_column($item['dateien'], null, 'file');
    $belegt = array_flip(werte_flach($item['bloecke']));
    preg_match_all('~data-bild="([^"]+)"~', $item['html'], $m);
    foreach ($m[1] as $f) $belegt[html_entity_decode($f)] = true;
    $rest = array_values(array_filter($item['images'], fn($b) => !isset($belegt[$b['file']])));
    $verteilen = funktion_an('seitengalerie') && array_filter($item['bloecke'], fn($b) => $b['typ'] === 'seitengalerie' && ($b['verteilen'] ?? '') === '1');
    $absatz = 0;
    // Ein Block als HTML
    $einer = function (array $b) use (&$ebene, &$absatz, $item, $bilder, $dateien, $rest, $verteilen): string {
        if ($b['typ'] === 'seitengalerie' && $verteilen) return '';
        $daten = ['page' => $item, 'block' => $b, 'bilder' => [], 'dateien' => [], 'imblock' => true];
        foreach (werte_flach(array_diff_key($b, ['bloecke' => 1])) as $f) {
            if (isset($bilder[$f])) $daten['bilder'][] = $bilder[$f];
            if (isset($dateien[$f])) $daten['dateien'][] = $dateien[$f];
        }
        if (isset($b['bloecke'])) $daten['inhalt'] = html($ebene($b['bloecke']));
        if (isset($b['html'])) $daten['html'] = html(text_html($item, $b['typ'] === 'tabelle' && ($b['daten'] ?? '') === '1' ? tabelle_zahlen($b['html']) : $b['html']));
        if ($b['typ'] === 'seitengalerie') { $daten['page']['images'] = $rest; return (string)snippet('galerie', $daten); }
        // Bilder im Text verteilen: wie bisher Bild 1, 2, … vor Absatz 2, 3, …
        if ($b['typ'] === 'text' && $verteilen) $daten['html'] = html(preg_replace_callback('~<p>~', function () use (&$absatz, $rest, $item) {
            $i = $absatz++;
            return ($i >= 1 && isset($rest[$i - 1]) ? figure($item, $rest[$i - 1], 400, 'seite') : '').'<p>';
        }, (string)$daten['html']));
        return theme_file("snippets/block-$b[typ].php") ? (string)snippet("block-$b[typ]", $daten) : '';
    };
    // Eine Ebene: aufeinanderfolgende Blöcke mit Breite teilen sich ein Raster (assets/bloecke.css)
    $ebene = function (array $liste) use ($einer): string {
        $aus = ''; $offen = false;
        foreach ($liste as $b) {
            $breite = $b['breite'] ?? '';
            if ($offen !== ($breite !== '')) { $aus .= $offen ? '</div></div>' : '<div class="raster"><div>'; $offen = !$offen; }
            $aus .= $breite !== '' ? '<div class="breite-'.strtr($breite, '/', '-').'">'.$einer($b).'</div>' : $einer($b);
        }
        return $aus.($offen ? '</div></div>' : '');
    };
    $aus = $ebene($item['bloecke']);
    // Was beim Verteilen keinen Absatz fand, steht am Ende
    if ($verteilen && ($uebrig = array_slice($rest, max(0, $absatz - 1)))) $aus .= snippet('galerie', ['page' => ['images' => $uebrig] + $item, 'imblock' => true]);
    return $aus;
}
// Datentabelle: Spalten, in denen nur Zahlen stehen, bekommen die Klasse "zahl"
function tabelle_zahlen(string $html): string {
    if (preg_match('~\s(col|row)span=~', $html)) return $html;
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $spalten = [];
    foreach ($doc->getElementsByTagName('tr') as $tr) foreach ($tr->childNodes as $n => $z) if ($z instanceof DOMElement) $spalten[$n][] = $z;
    foreach ($spalten as $zellen) {
        $werte = array_filter(array_map(fn($z) => $z->tagName === 'td' ? trim($z->textContent, " \n\r\t\u{a0}") : '', $zellen), fn($w) => $w !== '');
        if (!$werte || preg_grep('~^[-+–]?(\d{1,3}(\.\d{3})+|\d+)([.,]\d+)?[\s\x{a0}]*(€|%|\p{L}{1,3}²?)?$~u', $werte, PREG_GREP_INVERT)) continue;
        foreach ($zellen as $z) if (!$z->hasAttribute('class')) $z->setAttribute('class', 'zahl');
    }
    return $doc->saveHTML($doc->getElementsByTagName('table')->item(0));
}
