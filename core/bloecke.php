<?php
// Blöcke: Eine Seite besteht aus frei sortierbaren Abschnitten. Jede Blockart ist nur eine Feldbeschreibung
// (core/felder.php) und eine Vorlage snippets/block-<art>.php. Themes ergänzen eigene Arten über die Seitentypen.
// Ohne gespeicherte Blöcke gilt wie bisher: ein Textblock und darunter die Seitengalerie.
const BLOCKARTEN = [
    'text' => ['titel' => 'Text', 'felder' => ['html' => ['typ' => 'html', 'label' => 'Text']]],
    'bild' => ['titel' => 'Bild', 'felder' => ['bild' => 'bild']],
    'bildtext' => ['titel' => 'Bild mit Text', 'felder' => ['bild' => 'bild', 'lage' => ['typ' => 'auswahl', 'label' => 'Bild steht', 'optionen' => ['links', 'rechts'], 'vorgabe' => 'links'],
        'html' => ['typ' => 'html', 'label' => 'Text']]],
    'galerie' => ['titel' => 'Galerie', 'felder' => ['bilder' => 'bilder']],
    'video' => ['titel' => 'Video oder Audio', 'felder' => ['datei' => ['typ' => 'datei', 'label' => 'Datei', 'endungen' => ['mp4', 'webm', 'mp3', 'm4a']], 'unterschrift' => 'text']],
    'downloads' => ['titel' => 'Downloads', 'felder' => ['titel' => ['typ' => 'text', 'label' => 'Überschrift'], 'dateien' => 'dateien']],
    'liste' => ['titel' => 'Liste', 'felder' => ['titel' => ['typ' => 'text', 'label' => 'Überschrift'],
        'eintraege' => ['typ' => 'liste', 'label' => 'Einträge', 'felder' => ['titel' => 'text', 'text' => 'mehrzeilig']]]],
    'seitengalerie' => ['titel' => 'Seitengalerie: übrige Bilder', 'felder' => ['verteilen' => ['typ' => 'haken', 'label' => 'Bilder automatisch im Text verteilen']]],
];
// Die Blöcke eines Eintrags, auch für Seiten ohne gespeicherte Blöcke
function bloecke(array $item): array {
    return $item['bloecke'] ?: [['typ' => 'text', 'html' => $item['html']], ['typ' => 'seitengalerie', 'verteilen' => $item['distribute'] ? '1' : '']];
}
// Prüft die Blöcke aus dem Editor. $html säubert Textfelder. Gibt Fehlermeldung oder Liste zurück.
function bloecke_pruefen(array $arten, array $eingabe, array $bilder, array $dateien, callable $html, array $alt = []): array|string {
    if (count($eingabe) > 200) return 'Höchstens 200 Blöcke je Seite.';
    $aus = [];
    foreach (array_values($eingabe) as $n => $b) {
        $art = is_array($b) ? (string)($b['typ'] ?? '') : '';
        if (!isset($arten[$art])) {
            // Blockart, die es (bei diesem Seitentyp) nicht gibt: den gespeicherten Stand unverändert behalten
            foreach ($alt as $k => $a) if ($a['typ'] === $art) { $aus[] = $a; unset($alt[$k]); break; }
            continue;
        }
        $felder = $arten[$art]['felder'];
        $z = ['typ' => $art];
        foreach ($felder as $name => $d) if ($d['typ'] === 'html') $z[$name] = $html((string)($b[$name] ?? ''));
        $rest = array_filter($felder, fn($d) => $d['typ'] !== 'html');
        $werte = felder_pruefen($rest, array_intersect_key($b, $rest) + array_map(fn() => '', $rest), [], $bilder, $dateien);
        if (is_string($werte)) return 'Block '.($n + 1).' ('.$arten[$art]['titel'].'): '.$werte;
        $z += $werte;
        $leer = !array_filter($z, fn($w, $k) => $k !== 'typ' && $k !== 'lage' && $w !== '' && $w !== [], ARRAY_FILTER_USE_BOTH);
        if ($art === 'seitengalerie' || !$leer) $aus[] = $z;
    }
    return $aus;
}
// Braucht es das Feld "Bloecke"? Ein Textblock mit Seitengalerie am Ende ist der Normalfall ohne.
function bloecke_noetig(array $bloecke): bool { return array_column($bloecke, 'typ') !== ['text', 'seitengalerie']; }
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
    foreach (items() as $m) if (in_array("{$item['id']}/$file", $m['fremd'] ?? [], true) && visible($m)) return true;
    $bild = array_search($file, array_column($item['images'], 'file'), true);
    // Bilder: ohne Blöcke alle, sonst über die Seitengalerie; das erste Bild dient als Vorschaubild
    return $bild !== false && ($bild === 0 || !$item['bloecke'] || in_array('seitengalerie', array_column($item['bloecke'], 'typ'), true));
}
// Text der Blöcke außerhalb der Textfelder, für die Suche
function bloecke_text(string $json): string {
    $aus = [];
    foreach (json_decode($json, true) ?: [] as $b) {
        unset($b['typ'], $b['html'], $b['bild'], $b['bilder'], $b['datei'], $b['dateien'], $b['lage'], $b['verteilen']);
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
    $verteilen = (bool)array_filter($item['bloecke'], fn($b) => $b['typ'] === 'seitengalerie' && ($b['verteilen'] ?? '') === '1');
    $aus = ''; $absatz = 0;
    foreach ($item['bloecke'] as $b) {
        if ($b['typ'] === 'seitengalerie' && $verteilen) continue;
        $daten = ['page' => $item, 'block' => $b, 'bilder' => [], 'dateien' => [], 'imblock' => true];
        foreach (werte_flach($b) as $f) {
            if (isset($bilder[$f])) $daten['bilder'][] = $bilder[$f];
            if (isset($dateien[$f])) $daten['dateien'][] = $dateien[$f];
        }
        if (isset($b['html'])) $daten['html'] = html(text_html($item, $b['html']));
        if ($b['typ'] === 'seitengalerie') { $daten['page']['images'] = $rest; $aus .= snippet('galerie', $daten); continue; }
        // Bilder im Text verteilen: wie bisher Bild 1, 2, … vor Absatz 2, 3, …
        if ($b['typ'] === 'text' && $verteilen) $daten['html'] = html(preg_replace_callback('~<p>~', function () use (&$absatz, $rest, $item) {
            $i = $absatz++;
            return ($i >= 1 && isset($rest[$i - 1]) ? figure($item, $rest[$i - 1], 400, 'seite') : '').'<p>';
        }, (string)$daten['html']));
        if (theme_file("snippets/block-$b[typ].php")) $aus .= snippet("block-$b[typ]", $daten);
    }
    // Was beim Verteilen keinen Absatz fand, steht am Ende
    if ($verteilen && ($uebrig = array_slice($rest, max(0, $absatz - 1)))) $aus .= snippet('galerie', ['page' => ['images' => $uebrig] + $item, 'imblock' => true]);
    return $aus;
}
