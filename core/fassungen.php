<?php
// Frühere Fassungen. Je Eintrag liegen sie in <Ordner>/.fassungen/ und ziehen mit ihm um.
// Dort liegen auch entfernte Dateien, damit eine Wiederherstellung sie zurückholen kann.
const FASSUNGEN_MAX = 30;

// Verzeichnis der Fassungen eines Eintrags
function fassungen_dir(array $i, string $sub = ''): string { return content_dir(alle()[$i['id']]['dir']).'/.fassungen'.($sub ? "/$sub" : ''); }
// Der Teil eines Eintrags, den eine Fassung festhält
function fassung_inhalt(array $i): array {
    return ['title' => $i['title'], 'html' => $i['html'], 'bloecke' => array_values($i['bloecke']), 'felder' => $i['felder'], 'distribute' => !empty($i['distribute']),
        'images' => array_map(fn($b) => ['file' => $b['file'], 'caption' => $b['caption'], 'focus' => $b['focus'] ?? ''], array_values($i['images'])),
        'dateien' => array_map(fn($d) => ['file' => $d['file'], 'title' => $d['title']], array_values($i['dateien']))];
}
// Namen der Fassungen, neueste zuerst
function fassungen(array $i): array {
    $namen = array_map(fn($f) => basename($f, '.json'), glob(fassungen_dir($i).'/*.json') ?: []);
    rsort($namen, SORT_NATURAL);
    return $namen;
}
// Eine Fassung lesen oder null
function fassung_lesen(array $i, string $name): ?array {
    return in_array($name, fassungen($i), true) ? (json_read(fassungen_dir($i)."/$name.json") ?: null) : null;
}
// Den bisherigen Stand festhalten, bevor er überschrieben wird
function fassung_merken(array $alt): void {
    if ($alt['title'] === '' && $alt['html'] === '') return;   // eben erst angelegt
    $datei = content_dir($alt['dir']).'/'.($alt['type'] === 'article' ? 'artikel' : 'seite').'.txt';
    $zeit = is_file($datei) ? filemtime($datei) : time();
    $dir = fassungen_dir($alt);
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    json_write("$dir/".date('Ymd-His', $zeit)."-{$alt['version']}.json",
        ['zeit' => $zeit, 'von' => $alt['sonst']['bearbeiter'] ?? $alt['author'], 'roh' => $alt['roh']] + fassung_inhalt($alt));
    foreach (array_slice(fassungen($alt), FASSUNGEN_MAX) as $n) unlink("$dir/$n.json");
}
// Entfernte Datei aufheben statt löschen
function datei_aufheben(array $i, string $name): void {
    $pfad = content_dir(alle()[$i['id']]['dir'])."/$name";
    if (!is_file($pfad)) return;
    $dir = fassungen_dir($i, 'dateien');
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    rename($pfad, "$dir/".time()."-$name");
    @unlink("$pfad.txt");
}
// Aufgehobene Datei zurückholen; true, wenn sie danach wieder da ist
function datei_zurueck(array $i, string $name): bool {
    $pfad = content_dir(alle()[$i['id']]['dir'])."/$name";
    if (is_file($pfad)) return true;
    $treffer = array_filter(glob(fassungen_dir($i, 'dateien').'/*') ?: [], fn($f) => preg_replace('/^\d+-/', '', basename($f)) === $name);
    natsort($treffer);
    return $treffer && rename(end($treffer), $pfad);
}
// Liste der Fassungen, Ansehen (?zeigen=…) und Wiederherstellen
function admin_fassungen(array $u, array $i, bool $post): never {
    global $base;
    if ($post) {
        locked(function () use ($u, $i) {
            $neu = item_get($i['id']);
            if ((int)($_POST['version'] ?? 0) !== $neu['version']) { http_response_code(409); exit('Jemand anderes hat inzwischen gespeichert. Bitte die Seite neu laden.'); }
            $f = fassung_lesen($neu, (string)($_POST['fassung'] ?? '')) ?? not_found();
            $bisher = $neu; $vorher = adressen($neu['id']);
            fassung_merken($neu);   // so lässt sich auch das Wiederherstellen zurücknehmen
            foreach (['title', 'html', 'bloecke', 'felder', 'distribute', 'images'] as $k) $neu[$k] = $f[$k];
            $neu['images'] = array_values(array_filter($f['images'], fn($b) => datei_zurueck($neu, basename($b['file']))));
            foreach ($f['dateien'] as $d) datei_zurueck($neu, basename($d['file']));
            $titel = array_column($f['dateien'], 'title', 'file');
            $neu['dateien'] = array_map(fn($d) => ['title' => $titel[$d['file']] ?? $d['title']] + $d, dateien_lesen(content_dir($neu['dir'])));
            $neu['roh'] = [];
            $neu['sonst']['bearbeiter'] = $u['anzeige'] ?? $u['name'];
            $neu['version']++;
            item_put($neu);
            melden('wiederhergestellt', $neu['id'], $bisher, $neu, $vorher);
        });
        redirect('admin/edit/'.$i['id']);
    }
    if (isset($_GET['zeigen'])) {
        $f = fassung_lesen($i, (string)$_GET['zeigen']) ?? not_found();
        $alt = array_intersect_key($f, fassung_inhalt($i));
        // Dateititel kommen aus der Fassung, die übrigen Angaben vom heutigen Stand
        $titel = array_column($alt['dateien'], 'title', 'file');
        $alt['dateien'] = array_map(fn($d) => ['title' => $titel[$d['file']] ?? $d['title']] + $d, $i['dateien']);
        render_item($alt + $i);
        exit;
    }
    $zeilen = '';
    foreach (fassungen($i) as $n) {
        if (!($f = fassung_lesen($i, $n))) continue;
        $text = mb_substr(trim(html_entity_decode(strip_tags(str_replace('<', ' <', $f['html'])))), 0, 140);
        $zeilen .= '<section class="karte fassung"><h2>'.e(date('d.m.Y, H:i', $f['zeit'])).' Uhr</h2><p class="leise">'.e($f['von']).'</p><p><b>'.e($f['title']).'</b><br>'.e($text).'</p>'
            .'<form method="post" action="'.$base.'admin/fassungen/'.e($i['id']).'" class="knoepfe" data-confirm="'
            .($i['status'] === 'online' ? 'Diese Fassung ist danach sofort öffentlich. Wiederherstellen?' : 'Diese Fassung wiederherstellen?').'">'.csrf_field()
            .'<input type="hidden" name="version" value="'.$i['version'].'"><input type="hidden" name="fassung" value="'.e($n).'">'
            .'<a class="knopf" target="_blank" href="'.$base.'admin/fassungen/'.e($i['id']).'?zeigen='.e($n).'">Ansehen</a><button>Wiederherstellen</button></form></section>';
    }
    admin_page('Frühere Fassungen', '<h1>Frühere Fassungen</h1><p><a href="'.$base.'admin/edit/'.e($i['id']).'">← Zurück zu „'.e($i['title']).'“</a></p>'
        .($zeilen ?: '<p class="leise">Noch keine. Ab dem nächsten geänderten Speichern stehen hier bis zu '.FASSUNGEN_MAX.' frühere Stände.</p>'), $u, $i['type'] === 'page' ? $i['id'] : 'artikel');
}
