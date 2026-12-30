<?php
// Volltextsuche für Besucher. Schnittstelle fürs Theme: suche() liefert Daten, suche_formular() das Formular.
//
// data/suche-index.php: je veröffentlichtem Eintrag eine Zeile "id TAB Stand TAB Titel TAB Text" (normalisiert).
// data/suche.stand:     "ok" = Index aktuell. index_save() im Kern löscht die Datei bei jedem Speichern,
//                       Löschen und Neuaufbau; die nächste Suche gleicht dann nur die geänderten Einträge ab.

// Klein, Umlaute ausgeschrieben, ohne Akzente und Satzzeichen: " wort wort "
function suche_norm(string $s): string {
    $s = strtr(mb_strtolower(mb_scrub($s)), ["\u{AD}" => '', "a\u{308}" => 'ae', "o\u{308}" => 'oe', "u\u{308}" => 'ue',
        'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'à' => 'a', 'á' => 'a', 'â' => 'a', 'ç' => 'c', 'č' => 'c', 'ć' => 'c',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ñ' => 'n', 'ó' => 'o', 'ô' => 'o',
        'š' => 's', 'ú' => 'u', 'û' => 'u', 'ž' => 'z']);
    return ' '.trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $s)).' ';
}
// HTML aus dem Editor zu reinem Text
function suche_text(string $html): string {
    $html = preg_replace('~<(?:/?(?:p|h[1-6]|li|ul|ol|tr|td|th|table|blockquote)|br|hr)\b[^>]*>~i', ' ', $html);
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = strtr(mb_scrub($text), ["\u{AD}" => '', "a\u{308}" => 'ä', "o\u{308}" => 'ö', "u\u{308}" => 'ü',
        "A\u{308}" => 'Ä', "O\u{308}" => 'Ö', "U\u{308}" => 'Ü']);
    return trim(preg_replace('/[\s\x{A0}]+/u', ' ', $text));
}
// Text samt den Werten der Seitentyp-Felder
function suche_inhalt(string $datei): string {
    $f = fields_read($datei);
    return trim(suche_text($f['text'] ?? '').' '.felder_text($f['felder'] ?? '').' '.bloecke_text($f['bloecke'] ?? ''));
}
// Pfad der Textdatei zu einem Eintrag des Index
function suche_datei(array $m): string { return content_dir($m['dir']).'/'.($m['type'] === 'article' ? 'artikel' : 'seite').'.txt'; }

// Was Besucher sehen dürfen: online, bei Seiten auch alle übergeordneten
function suche_sichtbar(): array {
    $all = alle(); $out = [];
    foreach ($all as $id => $m) {
        $x = $m; $n = 0;
        while ($x && $x['status'] === 'online' && ($x['parent'] ?? '') !== '' && $n++ < 20) $x = $all[$x['parent']] ?? null;
        if ($x && $x['status'] === 'online') $out[$id] = $m;
    }
    return $out;
}
// Liefert den Pfad der aktuellen Indexdatei, gleicht sie bei Bedarf ab
function suche_index(): string {
    $file = data_dir().'/suche-index.php'; $stand = data_dir().'/suche.stand';
    $aktuell = function () use ($file, $stand) { clearstatcache(); return is_file($file) && @file_get_contents($stand) === 'ok'; };
    if ($aktuell()) return $file;
    $lock = fopen(data_dir().'/.suche.lock', 'c'); flock($lock, LOCK_EX);
    if (!$aktuell()) {
        $marke = bin2hex(random_bytes(8));
        file_put_contents($stand, $marke);
        unset($GLOBALS['index']);   // Stand nach dem Setzen der Marke lesen
        $alt = [];
        foreach (is_file($file) ? file($file) : [] as $zeile) {
            $f = explode("\t", $zeile, 3);
            if (count($f) === 3) $alt[$f[0]] = $zeile;
        }
        $neu = "<?php exit; ?>\n";
        foreach (suche_sichtbar() as $id => $m) {
            $roh = @file_get_contents(suche_datei($m));
            if ($roh === false) continue;
            $hash = hash('xxh128', $roh);
            if (isset($alt[$id]) && str_starts_with($alt[$id], "$id\t$hash\t")) { $neu .= $alt[$id]; continue; }
            $neu .= "$id\t$hash\t".suche_norm($m['title'])."\t".suche_norm(suche_inhalt(suche_datei($m)))."\n";
        }
        write_file($file, $neu);
        // Wurde währenddessen gespeichert, ist die Marke weg: beim nächsten Mal erneut abgleichen
        if (@file_get_contents($stand) === $marke) file_put_contents($stand, 'ok');
    }
    flock($lock, LOCK_UN); fclose($lock);
    return $file;
}
// Suchwörter (normalisiert). Kurze Wörter zählen nur am Wortanfang, einzelne Buchstaben gar nicht.
function suche_woerter(string $q): array {
    $w = array_filter(explode(' ', trim(suche_norm(mb_substr($q, 0, 100)))), fn($x) => mb_strlen($x) >= 2);
    return array_slice(array_values(array_unique($w)), 0, 8);
}
// Kurze Wörter nur am Wortanfang suchen
function suche_nadel(string $w): string { return mb_strlen($w) < 3 ? " $w" : $w; }

// Punkte je Eintrag; 0 = nicht alle Wörter gefunden
function suche_punkte(string $titel, string $text, array $woerter): int {
    $punkte = 0;
    foreach ($woerter as $w) {
        $n = suche_nadel($w); $p = 0;
        if (str_contains($titel, $n)) $p += str_contains($titel, " $w ") ? 100 : (str_contains($titel, " $w") ? 60 : 40);
        if (str_contains($text, $n)) $p += (str_contains($text, " $w ") ? 10 : (str_contains($text, " $w") ? 6 : 2)) + min(5, substr_count($text, $n));
        if (!$p) return 0;
        $punkte += $p;
    }
    if (count($woerter) > 1) {   // Wörter direkt nacheinander
        $folge = ' '.implode(' ', $woerter);
        $punkte += (str_contains($titel, $folge) ? 80 : 0) + (str_contains($text, $folge) ? 30 : 0);
    }
    return $punkte;
}
// Muster, das im Originaltext dieselben Stellen findet wie die normalisierte Suche
function suche_muster(array $woerter): string {
    usort($woerter, fn($a, $b) => strlen($b) <=> strlen($a));
    $gleich = ['ae' => '(?:ae|ä)', 'oe' => '(?:oe|ö)', 'ue' => '(?:ue|ü)', 'ss' => '(?:ss|ß)',
        'a' => '[aàáâ]', 'c' => '[cçčć]', 'e' => '[eèéêë]', 'i' => '[iíîï]', 'n' => '[nñ]', 'o' => '[oóô]', 's' => '[sš]', 'u' => '[uúû]', 'z' => '[zž]'];
    $teile = array_map(function ($w) use ($gleich) {
        preg_match_all('/ae|oe|ue|ss|./u', $w, $m);
        return (mb_strlen($w) < 3 ? '(?<![\p{L}\p{N}])' : '').implode('', array_map(fn($z) => $gleich[$z] ?? preg_quote($z, '~'), $m[0]));
    }, $woerter);
    return '~('.implode('|', $teile).')~iu';
}
// Escapt und markiert in einem Schritt: ungerade Teile sind die Treffer
function suche_markiert(string $text, string $muster): string {
    $out = '';
    foreach (preg_split($muster, $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text] as $i => $teil)
        $out .= $i % 2 ? '<mark>'.e($teil).'</mark>' : e($teil);
    return $out;
}
// Ausschnitt um die Stelle mit den meisten verschiedenen Suchwörtern
function suche_ausschnitt(string $text, string $muster, int $laenge = 220): string {
    preg_match_all($muster, $text, $m, PREG_OFFSET_CAPTURE);
    $treffer = array_slice($m[0] ?? [], 0, 60); $pos = 0; $best = 0;
    foreach ($treffer as [, $p]) {
        $nah = [];
        foreach ($treffer as [$w, $o]) if ($o >= $p && $o < $p + $laenge - 80) $nah[mb_strtolower($w)] = true;
        if (count($nah) > $best) { $best = count($nah); $pos = $p; }
    }
    // an Leerzeichen schneiden, damit weder Wörter noch UTF-8-Zeichen zerteilt werden
    $von = $pos > 70 ? strpos($text, ' ', $pos - 70) : false;
    $von = $von === false || $von >= $pos ? 0 : $von + 1;
    $teil = mb_strcut($text, $von, $laenge + 1);
    if ($von + strlen($teil) < strlen($text)) {
        $ende = strrpos($teil, ' ');
        $teil = ($ende ? substr($teil, 0, $ende) : $teil).' …';
    }
    return ($von ? '… ' : '').suche_markiert($teil, $muster);
}
// Die Suche. Alle *_html-Felder sind fertig escapt, alle anderen Felder sind Rohtext.
function suche(string $q, int $seite = 1, int $je = 10): array {
    $q = trim(mb_substr(mb_scrub($q), 0, 100));
    $woerter = suche_woerter($q);
    $r = ['q' => $q, 'gueltig' => (bool)$woerter, 'gesamt' => 0, 'seite' => 1, 'seiten' => 1, 'treffer' => []];
    if (!$woerter) return $r;
    $datei = suche_index();
    // zweite Sicherung: nie etwas zeigen, das inzwischen offline ist. Der Index gilt für alle, gefiltert wird je Person.
    $sichtbar = array_filter(suche_sichtbar(), fn($m) => !abgeschaltet($m) && lesbar($m));
    $funde = [];
    $h = fopen($datei, 'r');
    $nadeln = array_map('suche_nadel', $woerter);
    while (($zeile = fgets($h)) !== false) {
        foreach ($nadeln as $n) if (!str_contains($zeile, $n)) continue 2;
        [$id, , $titel, $text] = explode("\t", $zeile, 4) + ['', '', '', ''];
        if (isset($sichtbar[$id]) && ($p = suche_punkte($titel, $text, $woerter))) $funde[$id] = [$p, $sichtbar[$id]['date']];
    }
    fclose($h);
    uasort($funde, fn($a, $b) => $b <=> $a);   // Punkte, bei Gleichstand das neuere Datum
    $r['gesamt'] = count($funde);
    $r['seiten'] = max(1, (int)ceil($r['gesamt'] / $je));
    $r['seite'] = min($r['seiten'], max(1, $seite));
    $muster = suche_muster($woerter);
    foreach (array_slice(array_keys($funde), ($r['seite'] - 1) * $je, $je) as $id) {
        $m = $sichtbar[$id];
        $r['treffer'][] = [
            'id' => (string)$id, 'typ' => $m['type'], 'url' => item_url($m), 'datum' => $m['date'], 'titel' => $m['title'], 'cover' => $m['cover'] ?? '',
            'titel_html' => suche_markiert($m['title'], $muster),
            'ausschnitt_html' => suche_ausschnitt(suche_inhalt(suche_datei($m)), $muster),
        ];
    }
    return $r;
}
// Suchformular als HTML
function suche_formular(string $q = ''): string {
    global $base;
    return '<form class="suche" role="search" action="'.e($base).'suche" method="get">'
        .'<input type="search" name="q" value="'.e($q).'" maxlength="100" placeholder="Suchen …" aria-label="Website durchsuchen">'
        .'<button>Suchen</button></form>';
}
// Standarddarstellung. Ein Theme ersetzt sie durch eine eigene Funktion theme_suche(array $r).
function suche_html(array $r): string {
    global $base;
    $out = '<h1>Suche</h1>'.suche_formular($r['q']);
    if ($r['q'] === '') return $out;
    if (!$r['gueltig']) return $out.'<p>Bitte mindestens zwei Zeichen eingeben.</p>';
    if (!$r['gesamt']) return $out.'<p>Nichts gefunden für „'.e($r['q']).'“.</p>';
    $out .= '<p>'.$r['gesamt'].' Treffer für „'.e($r['q']).'“</p><ol class="treffer">';
    foreach ($r['treffer'] as $t)
        $out .= '<li><h2><a href="'.e($t['url']).'">'.$t['titel_html'].'</a></h2>'
            .($t['typ'] === 'article' ? '<p class="datum">'.date('d.m.Y', strtotime($t['datum'])).'</p>' : '')
            .'<p>'.$t['ausschnitt_html'].'</p></li>';
    $out .= '</ol>';
    if ($r['seiten'] > 1) {
        $link = fn($n, $text) => '<a href="'.e($base.'suche?'.http_build_query(['q' => $r['q'], 's' => $n])).'">'.$text.'</a>';
        $out .= '<nav class="blaettern">'.($r['seite'] > 1 ? $link($r['seite'] - 1, '← Zurück') : '')
            .' <span>Seite '.$r['seite'].' von '.$r['seiten'].'</span> '
            .($r['seite'] < $r['seiten'] ? $link($r['seite'] + 1, 'Weiter →') : '').'</nav>';
    }
    return $out;
}
