<?php
// Andockstellen: modules/<name>/andocken.php gibt ein Array zurück, mit dem ein Modul den Kern erweitert.
// Schlüssel: zugang, konto, darf, seitentypen, eigenschaften, geaendert, backend, dashboard (docs/entwicklung/architektur.md).
// Alles ist freiwillig. Ein Fehler in zugang, konto oder darf beendet den Aufruf, es wird nichts gezeigt.

const ANDOCKSTELLEN = ['zugang', 'konto', 'darf', 'seitentypen', 'eigenschaften', 'geaendert', 'backend', 'dashboard'];

// Die Andockungen der eingetragenen Module, nach Modulname. Fehlt ein Modul, wird nichts ausgeliefert.
function andocken(): array {
    global $config;
    static $alle = null;
    if ($alle !== null) return $alle;
    $da = [];
    foreach ($config['modules'] ?? [] as $name) {
        $dir = module_dir($name);
        if (!is_file("$dir/module.php") && !is_file("$dir/andocken.php")) throw new RuntimeException("Modul $name fehlt.");
        if (!is_file("$dir/andocken.php")) continue;
        $a = require "$dir/andocken.php";
        // ein vertippter Schlüssel darf nicht still eine Prüfung abschalten
        if (!is_array($a) || array_diff(array_keys($a), ANDOCKSTELLEN)) throw new RuntimeException("Modul $name: andocken.php ist ungültig.");
        $da[$name] = $a;
    }
    return $alle = $da;
}
// Die Beiträge aller Module zu einer Andockstelle, nach Modulname
function haken(string $stelle): array {
    return array_filter(array_map(fn($a) => $a[$stelle] ?? null, andocken()), fn($w) => $w !== null);
}
// Regelt ein Modul den Zugang oder die Rechte? Dann ist nichts öffentlich zwischenzuspeichern.
function geschlossen(): bool { return haken('zugang') !== [] || haken('darf') !== []; }
// Lässt Module den Aufruf umleiten oder abweisen
function zugang_pruefen(string $path): void { foreach (haken('zugang') as $f) $f($path); }

// Konto, das ein Modul bestätigt, sonst null. Der Name bekommt den Modulnamen vorangestellt,
// damit er nie mit einem lokalen Konto zusammenfällt. Ohne Angabe der Rolle hat es keine Rechte.
function modul_konto(): ?array {
    foreach (haken('konto') as $modul => $f) {
        if (($k = $f()) === null) continue;
        if (!is_array($k) || !is_string($k['name'] ?? null) || $k['name'] === '') throw new RuntimeException("Modul $modul: ungültiges Konto.");
        return ['name' => "$modul:$k[name]", 'anzeige' => (string)($k['anzeige'] ?? $k['name']), 'role' => (string)($k['role'] ?? 'extern'), 'modul' => $modul];
    }
    return null;
}
// Die angemeldete Person dieser Anfrage, nur einmal ermittelt. Wer weder ein Sitzungs-Cookie hat noch von einem
// Modul angemeldet werden kann, bekommt dafür keines: Besucher bleiben ohne Cookie und in der Statistik.
function wer(): ?array {
    if (!array_key_exists('wer', $GLOBALS)) $GLOBALS['wer'] = haken('konto') || isset($_COOKIE['achter']) || session_status() === PHP_SESSION_ACTIVE ? user() : null;
    return $GLOBALS['wer'];
}

// Was die Module zu einer Frage sagen: false, sobald eines ablehnt, sonst true, wenn eines erlaubt, sonst null
function modul_urteil(?array $u, string $was, array $meta): ?bool {
    $urteil = null;
    foreach (haken('darf') as $modul => $f) {
        $a = $f($u, $was, $meta);
        if ($a === false) return false;
        if ($a === true) $urteil = true;
        elseif ($a !== null) throw new RuntimeException("Modul $modul: darf muss true, false oder null liefern.");
    }
    return $urteil;
}
// Die Regeln des Kerns, wenn kein Modul entscheidet
function kern_darf(?array $u, string $was, array $meta): bool {
    if ($was === 'lesen') return true;
    if (!$u) return false;
    if ($u['role'] === 'admin') return true;
    if (isset($u['modul'])) return false;   // fremde Konten brauchen eine ausdrückliche Erlaubnis
    $r = roles()[$u['role']] ?? ['edit' => 'own', 'pages' => false];
    if (($meta['type'] ?? '') === 'page') return (bool)$r['pages'];
    return $was === 'anlegen' || $r['edit'] === 'all' || ($meta['author'] ?? '') === $u['name'];
}
// Darf die Person den Eintrag $was ("lesen", "bearbeiten", "anlegen", "verschieben", "loeschen")?
// Beim Anlegen beschreibt $meta den neuen Eintrag mit type und parent. Ändern setzt Lesen voraus.
function darf(?array $u, string $was, array $meta): bool {
    if (!haken('darf')) return kern_darf($u, $was, $meta);
    $id = $meta['id'] ?? null;
    $key = $id === null ? null : ($u['name'] ?? '')."\0$was\0$id";
    if ($key !== null && isset($GLOBALS['urteile'][$key])) return $GLOBALS['urteile'][$key];
    $oben = $was === 'anlegen' ? ($meta['parent'] ?? '') : '';
    if ($was !== 'lesen' && $was !== 'anlegen' && $id !== null && !darf($u, 'lesen', $meta)) $ja = false;
    elseif ($oben !== '' && !(isset(alle()[$oben]) && darf($u, 'lesen', alle()[$oben]))) $ja = false;
    elseif ($was === 'lesen') $ja = lesen_erlaubt($u, $meta);
    else $ja = modul_urteil($u, $was, $meta) ?? kern_darf($u, $was, $meta);
    if ($key !== null) $GLOBALS['urteile'][$key] = $ja;
    return $ja;
}
// Lesen gilt nur, wenn auch alle übergeordneten Seiten lesbar sind
function lesen_erlaubt(?array $u, array $meta): bool {
    $all = alle();
    for ($n = 0; $meta && $n < 20; $n++) {
        // unlesbare Eigenschaften könnten eine Sperre enthalten: dann nur noch für Admins
        if (!empty($meta['defekt']) && ($u['role'] ?? '') !== 'admin') return false;
        if (modul_urteil($u, 'lesen', $meta) === false) return false;
        if (($meta['parent'] ?? '') === '') return true;
        $meta = $all[$meta['parent']] ?? null;
    }
    return false;
}
// Darf die angemeldete Person den Eintrag sehen?
function lesbar(array $meta): bool { return !haken('darf') || darf(wer(), 'lesen', $meta); }

// Hat das Konto im Backend überhaupt etwas zu tun? Lokale Konten immer.
function backend_offen(array $u): bool {
    if (!isset($u['modul']) || $u['role'] === 'admin' || darf_seiten($u)) return true;
    if (artikel_an()) {
        if (darf($u, 'anlegen', ['type' => 'article', 'parent' => ''])) return true;
        foreach (alle('article') as $m) if (darf($u, 'bearbeiten', $m)) return true;
    }
    return (bool)admin_modules($u);
}
// Gehört der Seitenbaum ins Backend dieses Kontos?
function darf_seiten(array $u): bool {
    if (kern_darf($u, 'bearbeiten', ['type' => 'page']) || darf($u, 'anlegen', ['type' => 'page', 'parent' => ''])) return true;
    if (haken('darf')) foreach (alle('page') as $m) if (darf($u, 'bearbeiten', $m)) return true;
    return false;
}

// Steht auf der Startseite des Backends etwas anderes als die Artikelliste?
function eigenes_dashboard(): bool { return haken('dashboard') !== [] || !artikel_an(); }
// Das Dashboard eines Moduls als ['titel', 'html']. Ohne Artikel gilt sonst die Seitenstruktur, sonst null.
function dashboard(array $u): ?array {
    foreach (haken('dashboard') as $f) if (($d = $f($u)) !== null) return $d;
    return artikel_an() ? null : ['titel' => 'Übersicht', 'html' => struktur_html($u)];
}

// Skripte und Stile der Module fürs Backend: Adresse "modul/<name>/<datei>" => Pfad
function modul_dateien(): array {
    $aus = [];
    foreach (haken('backend') as $modul => $dateien)
        foreach ((array)$dateien as $f) if (preg_match('/^[\w-]+\.(js|css)$/', $f) && is_file($pfad = module_dir($modul)."/$f")) $aus["modul/$modul/$f"] = $pfad;
    return $aus;
}
// Einbindung dieser Dateien, nach denen des Kerns
function modul_kopf(): string {
    global $base;
    $aus = '';
    foreach (modul_dateien() as $adresse => $pfad) {
        $url = e($base.$adresse.'?v='.filemtime($pfad));
        $aus .= str_ends_with($pfad, '.js') ? '<script src="'.$url.'" defer></script>' : '<link rel="stylesheet" href="'.$url.'">';
    }
    return $aus;
}

// Bereiche, die Module im Editor zu den Eigenschaften eines Eintrags beitragen
function eigenschaften_html(array $u, array $i): string {
    $aus = '';
    foreach (haken('eigenschaften') as $modul => $e)
        if (($h = (string)$e['zeigen']($u, $i)) !== '') $aus .= '<section data-eigenschaften="'.e($modul).'">'.$h.'</section>';
    return $aus;
}
// Prüft die gesendeten Eigenschaften. $alt ist der gespeicherte, $neu der geänderte Eintrag.
// Gibt die neuen Werte aller Module zurück oder eine Meldung.
function eigenschaften_pruefen(array $u, array $alt, array $neu, array $eingabe): array|string {
    $werte = $alt['eigenschaften'] ?? [];
    foreach (haken('eigenschaften') as $modul => $e) {
        if (!array_key_exists($modul, $eingabe)) continue;   // nicht gesendet: bleibt, wie es ist
        $w = $e['pruefen']($u, $alt, (array)$eingabe[$modul], $neu);
        if (is_string($w)) return $w;
        if (!is_array($w)) throw new RuntimeException("Modul $modul: pruefen muss Werte oder eine Meldung liefern.");
        if ($w) $werte[$modul] = $w; else unset($werte[$modul]);
    }
    return $werte;
}

// Adressen eines Eintrags und aller Seiten darunter, vor einer Änderung zu merken
function adressen(string $id): array {
    if (!haken('geaendert')) return [];
    $all = alle(); $aus = []; $offen = [$id];
    while ($offen && count($aus) <= count($all)) {
        $x = array_shift($offen);
        if (!isset($all[$x]) || isset($aus[$x])) continue;
        $aus[$x] = $all[$x] + ['url' => item_url($all[$x])];
        foreach ($all as $k => $m) if (($m['parent'] ?? '') === $x) $offen[] = $k;
    }
    return $aus;
}
// Sagt den Modulen nach dem Schreiben, was sich geändert hat: "gespeichert", "verschoben", "wiederhergestellt"
// oder "geloescht", dazu "verschoben" für jede Unterseite mit neuer Adresse. Fehler nehmen nichts zurück.
function melden(string $was, string $id, ?array $alt, ?array $neu, array $vorher): void {
    if (!haken('geaendert')) return;
    $nachher = adressen($id);
    $meldungen = [[$was, $alt ? $alt + ['url' => $vorher[$id]['url'] ?? ''] : null, $neu && isset($nachher[$id]) ? $neu + ['url' => $nachher[$id]['url']] : null]];
    foreach ($nachher as $k => $m) if ($k !== $id && isset($vorher[$k]) && $vorher[$k]['url'] !== $m['url']) $meldungen[] = ['verschoben', $vorher[$k], $m];
    foreach (haken('geaendert') as $modul => $f) foreach ($meldungen as $meldung) {
        try { $f(...$meldung); } catch (Throwable $e) { error_log("Modul $modul: ".$e); }
    }
}
