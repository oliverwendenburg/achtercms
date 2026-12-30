<?php
// Seitentypen mit festen Feldern. Ein Theme beschreibt sie in theme.php:
//   'seitentypen' => ['termine' => ['titel' => 'Termine', 'felder' => [
//       'termine' => ['typ' => 'liste', 'label' => 'Termine', 'felder' => ['titel' => ['typ' => 'text', 'pflicht' => true], 'datum' => 'datum']],
//   ]]]
// Kurzform 'name' => 'typ'. Werte liegen als JSON im Feld "Felder" der Textdatei.
const FELDTYPEN = ['text', 'mehrzeilig', 'zahl', 'datum', 'zeit', 'auswahl', 'haken', 'link', 'email', 'bild', 'bilder', 'datei', 'dateien', 'html', 'liste'];

// Vollständige Beschreibung: typ, label, pflicht, optionen, felder. Unbekannte Typen gelten als Text.
function felder_normal(array $felder, bool $liste = true): array {
    $aus = [];
    foreach ($felder as $name => $d) {
        $d = (is_string($d) ? ['typ' => $d] : $d) + ['typ' => 'text', 'label' => ucfirst($name), 'pflicht' => false];
        if (!in_array($d['typ'], FELDTYPEN, true) || (!$liste && $d['typ'] === 'liste')) $d['typ'] = 'text';
        if ($d['typ'] === 'liste') $d['felder'] = felder_normal($d['felder'] ?? [], false);   // Listen nicht verschachteln
        if ($d['typ'] === 'auswahl') $d['optionen'] = array_values($d['optionen'] ?? []);
        $aus[$name] = $d;
    }
    return $aus;
}
// Die Beschreibungen aus Theme und Modulen. Bei gleichem Namen geht das Theme vor.
function typ_angaben(): array {
    $alle = theme()['seitentypen'] ?? [];
    foreach (haken('seitentypen') as $typen) foreach ($typen as $name => $t) {
        $da = $alle[$name] ?? [];
        foreach (['felder', 'bloecke'] as $k) if (isset($da[$k]) || isset($t[$k])) $da[$k] = ($da[$k] ?? []) + ($t[$k] ?? []);
        $alle[$name] = $da + $t;
    }
    return $alle;
}
// Vererbung: "seite" ist die Basis. "artikel" und eigene Typen erben ihre Felder und Blöcke ("erbt" nennt den Elterntyp).
function seitentyp(string $name, array $gesehen = []): array {
    $t = typ_angaben()[$name] ?? [];
    $eltern = $name === 'seite' || isset($gesehen[$name]) ? ['felder' => [], 'bloecke' => BLOCKARTEN] : seitentyp($t['erbt'] ?? 'seite', $gesehen + [$name => true]);
    $bloecke = ($t['bloecke'] ?? []) + $eltern['bloecke'];
    return ['titel' => $t['titel'] ?? ucfirst($name), 'felder' => felder_normal(($t['felder'] ?? []) + $eltern['felder']),
        'bloecke' => array_map(fn($b) => ['titel' => $b['titel'] ?? 'Block', 'innen' => !empty($b['innen']), 'felder' => felder_normal($b['felder'] ?? [])], $bloecke)];
}
// Die wählbaren Seitentypen des Themes
function seitentypen(): array {
    $namen = array_diff(array_keys(typ_angaben()), ['seite', 'artikel']);
    return array_combine($namen, array_map(fn($n) => seitentyp($n), $namen));
}
// Typ eines Eintrags
function item_typ(array $i): string {
    if ($i['type'] === 'article') return 'artikel';
    return isset(seitentypen()[$i['template'] ?? '']) ? $i['template'] : 'seite';
}
// Ein Eingabewert passend zum Typ, ungültige Werte werden leer
function feld_wert(array $d, mixed $w, array $bilder, array $dateien = []): string|array {
    if ($d['typ'] === 'bilder' || $d['typ'] === 'dateien') {   // Auswahl mehrerer vorhandener Dateien
        return array_values(array_unique(array_intersect(array_filter((array)$w, 'is_string'), $d['typ'] === 'bilder' ? $bilder : $dateien)));
    }
    $w = is_scalar($w) ? trim(str_replace("\r", '', (string)$w)) : '';
    // Links dürfen ohne https:// oder mailto: eingegeben werden
    if ($d['typ'] === 'link' && preg_match('~^[^\s/@:]+@[^\s/@]+\.[a-z]{2,}$~i', $w)) $w = "mailto:$w";
    elseif ($d['typ'] === 'link' && !preg_match('~^[^/]*\.(jpe?g|png|gif|webp|pdf|docx?|xlsx?|pptx?|txt|zip|mp[34])$~i', $w) && preg_match('~^[\p{L}\d-]+(\.[\p{L}\d-]+)*\.[a-z]{2,}(/\S*)?$~iu', $w)) $w = "https://$w";
    $ok = match ($d['typ']) {
        'zahl' => is_numeric(str_replace(',', '.', $w)),
        'datum' => preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $w, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]),
        'zeit' => (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $w),
        'auswahl' => in_array($w, $d['optionen'], true),
        'haken' => $w === '1',
        'link' => (bool)preg_match('~^(https?://|mailto:|/|#)[^\s"<>]*$~i', $w),
        'email' => (bool)filter_var($w, FILTER_VALIDATE_EMAIL),
        'bild' => in_array($w, $bilder, true),
        'datei' => in_array($w, $dateien, true),
        default => true,
    };
    return $ok ? ($d['typ'] === 'mehrzeilig' ? $w : str_replace("\n", ' ', $w)) : '';
}
// Warum eine Eingabe nicht übernommen werden kann, sonst ''. Nichts wird still geleert oder gekürzt.
function feld_fehler(array $d, mixed $roh, string|array $wert): string {
    // Verweise auf inzwischen entfernte Dateien fallen ohne Meldung weg
    if (in_array($d['typ'], ['bild', 'bilder', 'datei', 'dateien'], true) || !is_scalar($roh) || trim((string)$roh) === '') return '';
    if ($wert === '') return "„{$d['label']}“ ist ungültig: ".mb_substr(trim((string)$roh), 0, 60);
    $max = $d['typ'] === 'mehrzeilig' ? 5000 : 500;
    return mb_strlen($wert) > $max ? "„{$d['label']}“ ist länger als $max Zeichen." : '';
}
// Prüft die Eingaben eines Seitentyps. Nicht gesendete Felder und Felder anderer Typen bleiben erhalten.
// Gibt die neuen Werte oder eine Fehlermeldung zurück.
function felder_pruefen(array $schema, array $eingabe, array $alt, array $bilder, array $dateien = []): array|string {
    $zeile = function (array $felder, array $werte, string $wo) use ($bilder, $dateien): array|string {
        $z = [];
        foreach ($felder as $n => $d) {
            $z[$n] = feld_wert($d, $werte[$n] ?? '', $bilder, $dateien);
            if ($f = feld_fehler($d, $werte[$n] ?? '', $z[$n])) return "$wo: $f";
        }
        if (!array_filter($z, fn($w) => $w !== '' && $w !== [])) return [];   // leere Einträge fallen weg
        foreach ($felder as $n => $d) if ($d['pflicht'] && $z[$n] === '') return "$wo: „{$d['label']}“ fehlt oder ist ungültig.";
        return $z;
    };
    foreach ($schema as $name => $d) {
        if (!array_key_exists($name, $eingabe)) continue;
        if ($d['typ'] !== 'liste') {
            $w = feld_wert($d, $eingabe[$name], $bilder, $dateien);
            if ($f = feld_fehler($d, $eingabe[$name], $w)) return $f;
            if ($d['pflicht'] && ($w === '' || $w === [])) return "„{$d['label']}“ fehlt oder ist ungültig.";
            $alt[$name] = $w; continue;
        }
        $liste = [];
        if (count((array)$eingabe[$name]) > 1000) return "{$d['label']}: höchstens 1000 Einträge.";
        foreach (array_values((array)$eingabe[$name]) as $i => $werte) {
            $z = $zeile($d['felder'], (array)$werte, $d['label'].', Eintrag '.($i + 1));
            if (is_string($z)) return $z;
            if ($z) $liste[] = $z;
        }
        $alt[$name] = $liste;
    }
    return $alt;
}
// Für Themes: die Einträge einer Liste
function eintraege(?array $item, string $name): array { return is_array($w = $item['felder'][$name] ?? null) ? $w : []; }
// Alle Werte als Fließtext, für die Suche
function felder_text(string $json): string {
    $werte = json_decode($json, true) ?: [];
    $aus = [];
    array_walk_recursive($werte, function ($w) use (&$aus) { $aus[] = $w; });
    return implode(' ', $aus);
}
