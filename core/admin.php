<?php
// Backend: Seitengerüst, Verteiler, Helfer und Artikelliste. Dazu gehören admin-baum.php, admin-editor.php und admin-konten.php.

// Module dürfen eigene Seiten im Backend mitbringen: modules/<name>/admin.php gibt titel, darf($u) und seite($u, $arg, $post) zurück
function admin_modules(array $u): array {
    global $config;
    static $alle = null;
    if ($alle === null) {
        $alle = [];
        foreach ($config['modules'] ?? [] as $name) if (is_file($f = module_dir($name).'/admin.php')) $alle[$name] = require $f;
    }
    // Konten aus Modulen sehen nur Seiten, die ausdrücklich dafür gedacht sind
    return array_filter($alle, fn($m) => (!isset($u['modul']) || $u['role'] === 'admin' || !empty($m['fremdkonten'])) && $m['darf']($u));
}
// Menüeinträge der Module in der Seitenleiste
function admin_module_links(array $u, string $active): string {
    global $base;
    $out = '';
    foreach (admin_modules($u) as $name => $m) $out .= '<a class="eintrag"'.($active === $name ? ' aria-current="page"' : '').' href="'.$base.'admin/'.$name.'">'.e($m['titel']).'</a>';
    return $out === '' ? '' : admin_gruppe('module', $out);
}
// Klappbare Gruppe der Seitenleiste; mit der gerade gezeigten Seite darin steht sie immer offen
function admin_gruppe(string $key, string $links): string {
    $zu = klappe_modus($key) !== 'offen' && !str_contains($links, 'aria-current');
    return '<div class="klappgruppe'.($zu ? ' zu' : '').'"><h3>'.klappe_knopf($key, KLAPPEN[$key], !$zu).'</h3>'.$links.'</div>';
}
// Adresse einer Backend-Datei (BACKEND_DATEIEN in app.php). Die Änderungszeit verhindert veraltete Fassungen im Browser.
function backend_datei(string $name): string { global $base; return $base.$name.'?v='.filemtime(__DIR__."/$name"); }
// Gerüst jeder Backend-Seite samt Sicherheitsheadern
function admin_page(string $title, string $body, ?array $u = null, string $active = ''): never {
    global $base, $config;
    header("Content-Security-Policy: default-src 'self'; img-src 'self' blob: data:; style-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
    header('Cache-Control: no-store');
    echo '<!doctype html><html lang="de"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        .'<meta name="csrf" content="'.e($_SESSION['csrf']).'"><meta name="base" content="'.e($base).'"><title>'.e($title).' – AchterCMS</title>'
        .'<link rel="icon" href="'.$base.'icon.svg?v=3"><link rel="stylesheet" href="'.backend_datei('admin.css').'">'.implode('', array_map(fn($n) => '<script src="'.backend_datei($n).'" defer></script>', array_keys(BACKEND_DATEIEN, 'text/javascript'))).modul_kopf();
    if (!$u) { echo '<main class="gast">'.$body.'</main></html>'; exit; }
    $link = fn($to, $text, $key) => '<a class="eintrag"'.($active === $key ? ' aria-current="page"' : '').' href="'.$base.'admin/'.$to.'">'.$text.'</a>';
    $pages = darf_seiten($u);
    echo '<header class="kopf"><button type="button" id="menue" aria-label="Menü">☰</button><a class="marke" href="'.$base.'admin/"><img src="'.$base.'icon.svg?v=3" alt="AchterCMS" width="28" height="28"> '.e($config['name']).'</a>'
        .'<nav><a href="'.$base.'" target="_blank">Website ↗</a><span class="wer">'.e($u['anzeige'] ?? $u['name']).'</span>'
        .'<form method="post" action="'.$base.'admin/logout">'.csrf_field().'<button class="link">Abmelden</button></form></nav></header>'
        .'<div class="rahmen"><aside class="seitenleiste">'
        .(eigenes_dashboard() ? $link('', 'Übersicht', 'uebersicht') : '')
        .(artikel_an() && darf($u, 'anlegen', ['type' => 'article', 'parent' => '']) ? '<form method="post" action="'.$base.'admin/neu">'.csrf_field().'<button class="haupt breit">＋ Neuer Artikel</button></form>' : '')
        .($pages ? '<div id="baum">'.admin_areas($active).'</div>'
            .(darf($u, 'anlegen', ['type' => 'page', 'parent' => '']) ? '<form method="post" action="'.$base.'admin/neu-seite">'.csrf_field().'<button class="breit">＋ Neue Seite</button></form>' : '')
            : (artikel_an() && !eigenes_dashboard() ? $link('', 'Artikel', 'artikel') : ''))
        .(artikel_an() && eigenes_dashboard() && (!$pages || !archive_page()) ? $link('artikel', 'Artikel', 'artikel') : '')
        .admin_module_links($u, $active)
        .($u['role'] === 'admin' ? admin_gruppe('verwaltung', $link('benutzer', 'Benutzer und Rechte', 'benutzer').$link('einstellungen', 'Einstellungen', 'einstellungen')) : '')
        .'</aside><main>'.$body.'</main></div></html>';
    exit;
}
// Kopf der Anmelde- und Einrichtungsseite: Logo, Name der Website, Hinweis aufs Backend
function gast_kopf(): string {
    global $config;
    return '<img class="logo" src="'.e(logo_url()).'" alt=""><h1>'.e($config['name']).'</h1><p class="backend"><span>Backend</span></p>';
}
// Bricht mit 403 ab, wenn die Bedingung nicht gilt
function nur_wenn(bool $erlaubt): void { if (!$erlaubt) { http_response_code(403); exit('Keine Berechtigung.'); } }
// Verstecktes Formularfeld mit CSRF-Schlüssel
function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">'; }
// Weiterleitung 303 relativ zur Website
function redirect(string $to): never { global $base; header('Location: '.$base.$to, true, 303); exit; }
// JSON antworten und beenden
function json_out(array $d, int $code = 200): never { http_response_code($code); header('Content-Type: application/json'); echo json_encode($d); exit; }
// Eintrag muss existieren, lesbar und bearbeitbar sein. Nicht Lesbares sieht aus wie nicht vorhanden.
function need(array $u, ?array $item): array {
    if (!$item || !darf($u, 'lesen', item_meta($item))) not_found();
    if (abgeschaltet($item)) not_found();
    nur_wenn(can_edit($u, alle()[$item['id']]));
    return $item;
}
// Pflichtfeld für Anmelde- und Kontoformulare
function field(string $label, string $name, string $type = 'text', string $extra = ''): string {
    return "<label>$label<input type=\"$type\" name=\"$name\" required $extra></label>";
}

// Vor allem anderen: Wer ein neues Passwort wählen muss, sieht nur dieses Formular
function admin_wechsel(array $k, string $action, bool $post): never {
    global $base;
    if ($action === 'wach') json_out(['error' => 'abgemeldet'], 401);
    $msg = '';
    if ($post) {
        csrf_check();
        if ($action === 'logout') { $_SESSION = []; session_destroy(); redirect('admin/'); }
        $msg = passwort_wechseln($k['name'], (string)($_POST['neu'] ?? ''), (string)($_POST['nochmal'] ?? ''));
        if ($msg === '') redirect('admin/');
    }
    admin_page('Neues Passwort', '<form class="karte schmal anmeldung" method="post" action="'.$base.'admin/">'.gast_kopf().'<h2>Neues Passwort</h2>'
        .'<p>Bevor es weitergeht, wähle bitte ein neues Passwort mit mindestens 10 Zeichen.</p>'
        .($msg ? '<p class="fehler">'.e($msg).'</p>' : '').csrf_field()
        .'<input type="text" name="konto" value="'.e($k['name']).'" autocomplete="username" hidden>'
        .field('Neues Passwort', 'neu', 'password', 'minlength="10" autocomplete="new-password"')
        .field('Noch einmal', 'nochmal', 'password', 'minlength="10" autocomplete="new-password"')
        .'<button class="haupt">Speichern</button></form>'
        .'<form class="zurueck" method="post" action="'.$base.'admin/logout">'.csrf_field().'<button class="link">Abmelden</button></form>');
}
// Verteiler für alle Adressen unter /admin
function admin_route(string $path): void {
    global $base;
    session_boot();
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    [$action, $arg] = explode('/', trim($path, '/').'/') + ['', ''];
    if (!users()) admin_setup($post);
    $k = sitzungs_konto();
    if ($k && !empty($k['wechsel'])) admin_wechsel($k, $action, $post);
    $u = user();
    // Lebenszeichen des Editors: hält die Sitzung wach und liefert nach neuer Anmeldung den neuen Schlüssel
    if ($action === 'wach') json_out($u ? ['csrf' => $_SESSION['csrf']] : ['error' => 'abgemeldet'], $u ? 200 : 401);
    if (!$u) {
        $msg = '';
        if ($post) { csrf_check(); $msg = login((string)($_POST['name'] ?? ''), (string)($_POST['pass'] ?? '')); if ($msg === '') redirect('admin/'); }
        admin_page('Anmelden', '<form class="karte schmal anmeldung" method="post" action="'.$base.'admin/">'.gast_kopf()
            .($msg ? '<p class="fehler">'.e($msg).'</p>' : '').csrf_field()
            .field('E-Mail', 'name', 'text', 'inputmode="email" autocomplete="username" autocapitalize="none" spellcheck="false"')
            .field('Passwort', 'pass', 'password', 'autocomplete="current-password"').'<button class="haupt">Anmelden</button></form><p class="zurueck"><a href="'.$base.'">← Zur Website</a></p>');
    }
    if ($post) csrf_check();
    if ($action !== 'logout') nur_wenn(backend_offen($u));
    match (true) {
        $action === '' => admin_start($u),
        $action === 'artikel' && artikel_an() => admin_list($u),
        $action === 'logout' && $post => (function () { $_SESSION = []; session_destroy(); redirect('admin/'); })(),
        $action === 'neu' && $post && artikel_an() => admin_new($u),
        $action === 'neu-seite' && $post => admin_new_page($u),
        $action === 'tree' && $post => admin_move($u),
        $action === 'index' && $post && $u['role'] === 'admin' => (function () { locked(fn() => index_rebuild()); redirect('admin/'); })(),
        $action === 'fassungen' => admin_fassungen($u, need($u, item_get($arg)), $post),
        $action === 'edit' => admin_edit($u, need($u, item_get($arg))),
        $action === 'ziele' => admin_ziele($u),
        $action === 'save' && $post => admin_save($u, need($u, item_get($arg))),
        $action === 'upload' && $post => admin_upload(need($u, item_get($arg))),
        $action === 'teil' && $post => admin_teil(need($u, item_get($arg))),
        $action === 'delete' && $post => (function () use ($u, $arg) {
            need($u, item_get($arg));
            nur_wenn(darf($u, 'loeschen', alle()[$arg]));
            if ((item_get($arg)['template'] ?? '') === 'artikel') { http_response_code(409); exit('Die Artikelübersicht kann nicht gelöscht werden.'); }
            // Seiten in zwei Schritten: erst offline nehmen, dann löschen
            $target = item_get($arg);
            if ($target['type'] === 'page' && $target['status'] === 'online') { http_response_code(409); exit('Bitte die Seite zuerst offline nehmen (als Entwurf speichern), dann löschen.'); }
            if (kinder_alle($arg)) { http_response_code(409); exit('Die Seite hat Unterseiten. Bitte diese zuerst verschieben oder löschen.'); }
            locked(function () use ($arg, $target) { $vorher = adressen($arg); item_delete($arg); melden('geloescht', $arg, $target, null, $vorher); });
            redirect($target['type'] === 'article' ? artikel_liste_url() : 'admin/');
        })(),
        $action === 'vorschau' => (function () use ($u, $arg) { render_item(need($u, item_get($arg))); exit; })(),
        $action === 'benutzer' && $u['role'] === 'admin' => admin_users($u, $post),
        $action === 'einstellungen' && $u['role'] === 'admin' => admin_settings($u, $post),
        isset(admin_modules($u)[$action]) => admin_modules($u)[$action]['seite']($u, $arg, $post),
        default => not_found(),
    };
}
// Seiten und Artikel, auf die der Editor verlinken kann: nur, was die Person lesen darf
function admin_ziele(array $u): never {
    $seiten = alle('page'); $aus = [];
    foreach (['page', 'article'] as $art) foreach (items($art) as $m) {
        if (!darf($u, 'lesen', $m)) continue;
        $weg = [];
        for ($x = $m['parent'] ?? '', $n = 0; $art === 'page' && isset($seiten[$x]) && $n < 20; $x = $seiten[$x]['parent'] ?? '', $n++) array_unshift($weg, $seiten[$x]['title']);
        $aus[] = ['href' => 'seite:'.$m['id'], 'titel' => $m['title'] ?: 'Ohne Titel', 'entwurf' => !visible($m),
            'ort' => $art === 'article' ? 'Artikel vom '.date_de($m['date'], 'j. F Y') : implode(' › ', $weg)];
    }
    header('Cache-Control: no-store');
    json_out($aus);
}
// Startseite des Backends: ein Dashboard, sonst die Artikelliste
function admin_start(array $u): never {
    $d = dashboard($u);
    if (!$d) admin_list($u);
    admin_page($d['titel'], $d['html'], $u, 'uebersicht');
}
// Adresse der Artikelliste
function artikel_liste_url(): string { return eigenes_dashboard() ? 'admin/artikel' : 'admin/'; }
// Artikelliste mit Suche, Statusfilter und Blättern
function admin_list(array $u): never {
    global $base;
    $q = trim((string)($_GET['q'] ?? ''));
    $filter = (string)($_GET['status'] ?? '');
    $arts = array_filter(items('article'), fn($m) => can_edit($u, $m) && ($q === '' || str_contains(mb_strtolower($m['title']), mb_strtolower($q)))
        && ($filter === '' || $m['status'] === $filter));
    $per = 40; $pages = max(1, (int)ceil(count($arts) / $per)); $p = min($pages, max(1, (int)($_GET['p'] ?? 1)));
    $rows = [];
    foreach (array_slice($arts, ($p - 1) * $per, $per) as $m) {
        $link = $base.'admin/edit/'.e($m['id']);
        $rows[] = [
            'bild' => $m['cover'] ? '<img loading="lazy" alt="" src="'.e(media_url($m['id'], $m['cover'], 400)).'">' : '',
            'titel' => '<a href="'.$link.'">'.e($m['title'] ?: 'Ohne Titel').'</a>',
            'datum' => date('d.m.Y', strtotime($m['date'])), 'autor' => e(preg_replace('/^[\w-]+:/', '', $m['author'])),
            'status' => '<span class="status '.($m['status'] === 'online' ? 'online">Online' : 'entwurf">Entwurf').'</span>',
            'tun' => '<a class="knopf klein" href="'.$link.'">Bearbeiten</a>',
        ];
    }
    $url = fn($n) => '?'.e(http_build_query(['q' => $q, 'status' => $filter, 'p' => $n]));
    $opt = '';
    foreach (['' => 'Alle', 'online' => 'Online', 'draft' => 'Entwürfe'] as $k => $t) $opt .= "<option value=\"$k\"".($k === $filter ? ' selected' : '').">$t</option>";
    $arch = archive_page();
    $title = $arch['title'] ?? 'Artikel';
    $aktionen = ($arch && can_edit($u, $arch) ? '<a class="knopf" href="'.$base.'admin/edit/'.e($arch['id']).'">Seite einstellen</a>' : '')
        .'<form class="suche"><input type="search" name="q" value="'.e($q).'" placeholder="Titel suchen" aria-label="Titel suchen" autocomplete="off"><select name="status" aria-label="Status">'.$opt.'</select></form>';
    admin_page($title, liste_kopf($title, count($arts).' Artikel', $aktionen)
        .'<div id="ergebnis" aria-live="polite">'.liste(['bild' => ['', 'bild'], 'titel' => ['Titel', ''], 'datum' => ['Datum', 'leise'], 'autor' => ['Autor', 'leise neben'],
            'status' => ['Status', ''], 'tun' => ['', 'tun neben']], $rows, 'Keine Artikel gefunden.')
        .'<nav class="blaettern">'.($p > 1 ? '<a class="knopf" href="'.$url($p - 1).'">← Neuere</a>' : '')."<span>Seite $p von $pages</span>"
        .($p < $pages ? '<a class="knopf" href="'.$url($p + 1).'">Ältere →</a>' : '').'</nav></div>', $u, 'artikel');
}
// Leeren Entwurf anlegen und in den Editor wechseln
function new_item(array $u, string $type, array $more = []): never {
    $id = date('Ymd-His').'-'.bin2hex(random_bytes(3));
    locked(fn() => item_put(['id' => $id, 'type' => $type, 'title' => '', 'slug' => $id, 'date' => date('Y-m-d H:i'),
        'status' => 'draft', 'author' => $u['name'], 'html' => '', 'images' => [], 'dateien' => [], 'bloecke' => [], 'felder' => [], 'distribute' => false, 'version' => 1] + $more));
    redirect("admin/edit/$id");
}
// Neuer Artikel
function admin_new(array $u): never { nur_wenn(darf($u, 'anlegen', ['type' => 'article', 'parent' => ''])); new_item($u, 'article'); }
