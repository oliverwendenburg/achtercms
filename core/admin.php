<?php
// Module dürfen eigene Seiten im Backend mitbringen: modules/<name>/admin.php gibt titel, darf($u) und seite($u, $arg, $post) zurück
function admin_modules(array $u): array {
    global $config;
    static $alle = null;
    if ($alle === null) {
        $alle = [];
        foreach ($config['modules'] ?? [] as $name) if (is_file($f = module_dir($name).'/admin.php')) $alle[$name] = require $f;
    }
    return array_filter($alle, fn($m) => $m['darf']($u));
}
// Menüeinträge der Module in der Seitenleiste
function admin_module_links(array $u, string $active): string {
    global $base;
    $out = '';
    foreach (admin_modules($u) as $name => $m) $out .= '<a class="eintrag"'.($active === $name ? ' aria-current="page"' : '').' href="'.$base.'admin/'.$name.'">'.e($m['titel']).'</a>';
    return $out === '' ? '' : '<h3>Module</h3>'.$out;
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
        .'<link rel="icon" href="'.$base.'icon.svg?v=3"><link rel="stylesheet" href="'.backend_datei('admin.css').'">'.implode('', array_map(fn($n) => '<script src="'.backend_datei($n).'" defer></script>', array_keys(BACKEND_DATEIEN, 'text/javascript')));
    if (!$u) { echo '<main class="gast">'.$body.'</main></html>'; exit; }
    $link = fn($to, $text, $key) => '<a class="eintrag"'.($active === $key ? ' aria-current="page"' : '').' href="'.$base.'admin/'.$to.'">'.$text.'</a>';
    $pages = (roles()[$u['role']]['pages'] ?? false) || $u['role'] === 'admin';
    echo '<header class="kopf"><button type="button" id="menue" aria-label="Menü">☰</button><a class="marke" href="'.$base.'admin/"><img src="'.$base.'icon.svg?v=3" alt="AchterCMS" width="28" height="28"> '.e($config['name']).'</a>'
        .'<nav><a href="'.$base.'" target="_blank">Website ↗</a><span class="wer">'.e($u['name']).'</span>'
        .'<form method="post" action="'.$base.'admin/logout">'.csrf_field().'<button class="link">Abmelden</button></form></nav></header>'
        .'<div class="rahmen"><aside class="seitenleiste">'
        .'<form method="post" action="'.$base.'admin/neu">'.csrf_field().'<button class="haupt breit">＋ Neuer Artikel</button></form>'
        .($pages ? '<div id="baum">'.admin_areas($active).'</div>'
            .'<form method="post" action="'.$base.'admin/neu-seite">'.csrf_field().'<button class="breit">＋ Neue Seite</button></form>'
            : $link('', 'Artikel', 'artikel'))
        .admin_module_links($u, $active)
        .($u['role'] === 'admin' ? '<h3>Verwaltung</h3>'.$link('benutzer', 'Benutzer und Rechte', 'benutzer').$link('einstellungen', 'Einstellungen', 'einstellungen') : '')
        .'</aside><main>'.$body.'</main></div></html>';
    exit;
}
// Kopf der Anmelde- und Einrichtungsseite: Logo, Name der Website, Hinweis aufs Backend
function gast_kopf(): string {
    global $config;
    return '<img class="logo" src="'.e(logo_url()).'" alt=""><h1>'.e($config['name']).'</h1><p class="backend"><span>Backend</span></p>';
}
// Logo der Website: liegt als data/logo.<Endung>, ohne eigenes gilt das Zeichen des CMS
const LOGO_TYPEN = ['svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp'];
// Pfad des hochgeladenen Logos oder null
function logo_file(): ?string {
    foreach (array_keys(LOGO_TYPEN) as $x) if (is_file($f = data_dir()."/logo.$x")) return $f;
    return null;
}
// Adresse des Logos, ersatzweise das Zeichen des CMS
function logo_url(): string { global $base; $f = logo_file(); return $f ? $base.'logo?v='.filemtime($f) : $base.'icon.svg?v=3'; }
// Liefert das Logo aus, ohne Skripte darin auszuführen
function logo_serve(): never {
    $f = logo_file() ?? not_found();
    header('Content-Type: '.LOGO_TYPEN[pathinfo($f, PATHINFO_EXTENSION)]);
    // Ein SVG kann Skripte enthalten: beim direkten Aufruf darf nichts davon laufen
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox");
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: max-age=86400');
    readfile($f); exit;
}
// Speichert das hochgeladene Logo; Rückgabe ist die Fehlermeldung oder ''
function logo_save(array $f): string {
    if (($f['error'] ?? 1) !== UPLOAD_ERR_OK) return 'Bitte eine Datei auswählen.';
    if ($f['size'] > 1_048_576) return 'Die Datei ist größer als 1 MB.';
    $typ = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'][@getimagesize($f['tmp_name'])[2] ?? 0] ?? '';
    if ($typ === '' && preg_match('/\.svg$/i', $f['name']) && str_contains((string)file_get_contents($f['tmp_name']), '<svg')) $typ = 'svg';
    if ($typ === '') return 'Erlaubt sind SVG, PNG, JPG, GIF und WebP.';
    $alt = logo_file(); $neu = data_dir()."/logo.$typ";
    if (!move_uploaded_file($f['tmp_name'], $neu)) return 'Die Datei konnte nicht gespeichert werden.';
    if ($alt && $alt !== $neu) unlink($alt);
    return '';
}
// Seite "Einstellungen" (Logo)
function admin_settings(array $u, bool $post): never {
    global $base;
    $error = '';
    if ($post) {
        if (isset($_POST['entfernen'])) { if ($f = logo_file()) unlink($f); }
        else $error = logo_save($_FILES['logo'] ?? []);
        if ($error === '') redirect('admin/einstellungen');
    }
    admin_page('Einstellungen', liste_kopf('Einstellungen', '')
        .($error ? '<p class="hinweis fehler">'.e($error).'</p>' : '')
        .'<form class="karte konto" method="post" enctype="multipart/form-data" action="'.$base.'admin/einstellungen">'.csrf_field().'<h2>Logo</h2>'
        .'<p class="leise">Erscheint auf der Anmeldeseite. SVG, PNG, JPG, GIF oder WebP, höchstens 1 MB.</p>'
        .'<img class="logo-probe" src="'.e(logo_url()).'" alt="Aktuelles Logo">'
        .'<label>Neue Datei<input type="file" name="logo" accept=".svg,.png,.jpg,.jpeg,.gif,.webp"></label>'
        .'<div class="knoepfe"><button class="haupt">Speichern</button>'.(logo_file() ? '<button name="entfernen" value="1">Logo entfernen</button>' : '').'</div></form>', $u, 'einstellungen');
}
// Bereich einer Seite: menu, footer oder none
function area(array $m): string { return !empty($m['menu']) ? 'menu' : (!empty($m['footer']) ? 'footer' : 'none'); }
const AREAS = ['menu' => 'Hauptmenü', 'footer' => 'Fußzeile', 'none' => 'Nicht verlinkt'];
// Seitenbaum in den drei Bereichen
function admin_areas(string $active): string {
    $out = '';
    foreach (AREAS as $key => $label) {
        $nodes = '';
        foreach (children('') as $m) if (area($m) === $key) $nodes .= admin_node($m, $active, 0);
        $out .= '<ul><li class="bereich" data-area="'.$key.'"><div class="zeile">'.$label.'</div></li>'.$nodes.'</ul>';
    }
    return $out;
}
// Ein Knoten des Seitenbaums samt Unterseiten
function admin_node(array $m, string $active, int $depth): string {
    global $base;
    $list = ($m['template'] ?? '') === 'artikel';
    $sub = '';
    if ($depth < 8) foreach (children($m['id']) as $c) $sub .= admin_node($c, $active, $depth + 1);
    $current = $active === $m['id'] || ($list && $active === 'artikel');
    return '<li data-id="'.e($m['id']).'"><div class="zeile"><span class="griff" title="Ziehen zum Verschieben">⠿</span>'
        .'<a'.($current ? ' aria-current="page"' : '').' href="'.$base.($list ? 'admin/' : 'admin/edit/'.e($m['id'])).'">'.e($m['title'] ?: 'Ohne Titel').'</a>'
        .($list ? '<em class="marker typ">Artikel</em>' : ($m['status'] !== 'online' ? '<em class="marker">Entwurf</em>' : ($depth && empty($m['menu']) ? '<em class="marker aus">versteckt</em>' : '')))
        .($list ? '' : '<form method="post" action="'.$base.'admin/neu-seite">'.csrf_field().'<button name="parent" value="'.e($m['id']).'" title="Unterseite anlegen">＋</button></form>')
        .'</div>'.($sub ? "<ul>$sub</ul>" : '').'</li>';
}
// Bricht ab, wenn das Konto keine Seiten ändern darf
function may_pages(array $u): void { if (!can_edit($u, ['type' => 'page'])) { http_response_code(403); exit('Keine Berechtigung.'); } }
// Verstecktes Formularfeld mit CSRF-Schlüssel
function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">'; }
// Weiterleitung 303 relativ zur Website
function redirect(string $to): never { global $base; header('Location: '.$base.$to, true, 303); exit; }
// JSON antworten und beenden
function json_out(array $d, int $code = 200): never { http_response_code($code); header('Content-Type: application/json'); echo json_encode($d); exit; }
// Eintrag muss existieren und bearbeitbar sein
function need(array $u, ?array $item): array {
    if (!$item) not_found();
    if (!can_edit($u, $item)) { http_response_code(403); exit('Keine Berechtigung.'); }
    return $item;
}
// Pflichtfeld für Anmelde- und Kontoformulare
function field(string $label, string $name, string $type = 'text', string $extra = ''): string {
    return "<label>$label<input type=\"$type\" name=\"$name\" required $extra></label>";
}

// Verteiler für alle Adressen unter /admin
function admin_route(string $path): void {
    global $base;
    session_boot();
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    [$action, $arg] = explode('/', trim($path, '/').'/') + ['', ''];
    if (!users()) admin_setup($post);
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
    match (true) {
        $action === '' => admin_list($u),
        $action === 'logout' && $post => (function () { $_SESSION = []; session_destroy(); redirect('admin/'); })(),
        $action === 'neu' && $post => admin_new($u),
        $action === 'neu-seite' && $post => admin_new_page($u),
        $action === 'tree' && $post => admin_move($u),
        $action === 'index' && $post && $u['role'] === 'admin' => (function () { locked(fn() => index_rebuild()); redirect('admin/'); })(),
        $action === 'fassungen' => admin_fassungen($u, need($u, item_get($arg)), $post),
        $action === 'edit' => admin_edit($u, need($u, item_get($arg))),
        $action === 'save' && $post => admin_save($u, need($u, item_get($arg))),
        $action === 'upload' && $post => admin_upload(need($u, item_get($arg))),
        $action === 'teil' && $post => admin_teil(need($u, item_get($arg))),
        $action === 'delete' && $post => (function () use ($u, $arg) {
            if ((need($u, item_get($arg))['template'] ?? '') === 'artikel') { http_response_code(409); exit('Die Artikelübersicht kann nicht gelöscht werden.'); }
            // Seiten in zwei Schritten: erst offline nehmen, dann löschen
            $target = item_get($arg);
            if ($target['type'] === 'page' && $target['status'] === 'online') { http_response_code(409); exit('Bitte die Seite zuerst offline nehmen (als Entwurf speichern), dann löschen.'); }
            if (children($arg)) { http_response_code(409); exit('Die Seite hat Unterseiten. Bitte diese zuerst verschieben oder löschen.'); }
            locked(fn() => item_delete($arg)); redirect('admin/');
        })(),
        $action === 'vorschau' => (function () use ($u, $arg) { render_item(need($u, item_get($arg))); exit; })(),
        $action === 'benutzer' && $u['role'] === 'admin' => admin_users($u, $post),
        $action === 'einstellungen' && $u['role'] === 'admin' => admin_settings($u, $post),
        isset(admin_modules($u)[$action]) => admin_modules($u)[$action]['seite']($u, $arg, $post),
        default => not_found(),
    };
}
// Ersteinrichtung nur vom eigenen Rechner, sonst könnte sich jeder zum Admin machen.
function admin_setup(bool $post): never {
    global $base;
    if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) || isset($_SERVER['HTTP_X_FORWARDED_FOR']) || isset($_SERVER['HTTP_FORWARDED']) || isset($_SERVER['HTTP_X_REAL_IP']))
        admin_page('Einrichtung', '<p>Noch kein Konto. Die Ersteinrichtung geht nur lokal; danach data/users.php hochladen.</p>');
    $msg = '';
    if ($post) {
        csrf_check();
        $name = trim((string)($_POST['name'] ?? '')); $pass = (string)($_POST['pass'] ?? '');
        $name = strtolower($name);
        if (filter_var($name, FILTER_VALIDATE_EMAIL) && strlen($pass) >= 10) {
            users_save([$name => ['role' => 'admin', 'hash' => password_hash($pass, PASSWORD_DEFAULT)]]);
            session_login($name); redirect('admin/');
        }
        $msg = 'Bitte eine gültige E-Mail-Adresse und ein Passwort mit mindestens 10 Zeichen eingeben.';
    }
    admin_page('Einrichtung', '<form class="karte schmal anmeldung" method="post" action="'.$base.'admin/">'.gast_kopf().'<h2>Admin-Konto anlegen</h2>'
        .($msg ? '<p class="fehler">'.e($msg).'</p>' : '').csrf_field().field('E-Mail', 'name', 'email', 'autocomplete="username" autocapitalize="none"')
        .field('Passwort', 'pass', 'password', 'autocomplete="new-password"').'<button class="haupt">Anlegen</button></form>');
}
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
            'datum' => date('d.m.Y', strtotime($m['date'])), 'autor' => e($m['author']),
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
function admin_new(array $u): never { new_item($u, 'article'); }
// Neue Seite, optional unter einer Elternseite
function admin_new_page(array $u): never {
    may_pages($u);
    $parent = (string)($_POST['parent'] ?? '');
    if (!isset(items('page')[$parent]) || $parent === (archive_page()['id'] ?? '')) $parent = '';
    new_item($u, 'page', ['parent' => $parent, 'order' => max([0, ...array_column(children($parent), 'order')]) + 1, 'menu' => true]);
}
// Verschieben im Baum: vor, nach oder in eine andere Seite, oder in einen Bereich
function admin_move(array $u): never {
    may_pages($u);
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    locked(function () use ($in) {
        $all = items('page');
        $id = (string)($in['id'] ?? ''); $to = (string)($in['target'] ?? ''); $pos = (string)($in['pos'] ?? ''); $area = (string)($in['area'] ?? '');
        if (!isset($all[$id])) json_out(['error' => 'Ungültig'], 400);
        if (isset(AREAS[$area])) { $parent = ''; $to = ''; }
        else {
            if (!isset($all[$to]) || $id === $to || !in_array($pos, ['before', 'after', 'inside'], true)) json_out(['error' => 'Ungültig'], 400);
            if ($pos === 'inside' && ($all[$to]['template'] ?? '') === 'artikel') json_out(['error' => 'Unter der Artikelübersicht können keine Seiten liegen.'], 400);
            $parent = $pos === 'inside' ? $to : ($all[$to]['parent'] ?? '');
            $area = $parent === '' ? area($all[$to]) : '';
        }
        for ($x = $parent, $n = 0; $x !== '' && $n < 50; $x = $all[$x]['parent'] ?? '', $n++)
            if ($x === $id) json_out(['error' => 'Eine Seite kann nicht unter sich selbst liegen.'], 400);
        $ids = array_values(array_diff(array_keys(children($parent)), [$id]));
        $at = $to === '' || $pos === 'inside' ? count($ids) : array_search($to, $ids, true) + ($pos === 'after' ? 1 : 0);
        array_splice($ids, $at, 0, [$id]);
        foreach ($ids as $order => $pid) {
            $page = item_get($pid);
            if ($pid === $id) {
                $moved = ($page['parent'] ?? '') !== $parent;
                $page['parent'] = $parent;
                if ($area !== '') { $page['menu'] = $area === 'menu'; $page['footer'] = $area === 'footer'; }
                elseif ($moved) { $page['menu'] = true; $page['footer'] = false; }
                if ($moved && $page['template'] !== 'artikel') $page['slug'] = unique_slug($page['slug'], $page);
                $page['version']++;
            }
            $page['order'] = $order + 1;
            item_put($page);
        }
        json_out(['ok' => true]);
    });
    exit;
}
// Auswahlliste möglicher Elternseiten
function page_options(string $self, string $selected, string $parent = '', int $depth = 0): string {
    if ($depth > 8) return '';
    $out = '';
    foreach (children($parent) as $m) {
        if ($m['id'] === $self || ($m['template'] ?? '') === 'artikel') continue;   // samt Unterseiten auslassen
        $out .= '<option value="'.e($m['id']).'"'.($m['id'] === $selected ? ' selected' : '').'>'.str_repeat('— ', $depth).e($m['title']).'</option>'
            .page_options($self, $selected, $m['id'], $depth + 1);
    }
    return $out;
}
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
        .$g('gruppe', $b('bold', 'bold', 'Fett (⌘B)'), $b('italic', 'italic', 'Kursiv (⌘I)'), $b('link', 'link', 'Link einfügen oder ändern'))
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
    foreach ($typ['bloecke'] as $k => $a) $arten[$k] = $a + ['symbol' => icon(BLOCKSYMBOLE[$k] ?? 'block')];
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
            .'<label>Übergeordnete Seite<select name="parent"><option value="">(oberste Ebene)</option>'.page_options($i['id'], $i['parent'] ?? '').'</select></label>'
            .'<label>Verlinkt in<select name="area">'.$opts.'</select></label>'
            .($on ? '<p class="leise">Adresse: <a target="_blank" href="'.e(item_url(item_meta($i))).'">'.e(item_url(item_meta($i))).'</a></p>' : '')
            .($list ? '<a class="knopf breit" href="'.$base.'admin/">Artikel verwalten</a>' : '');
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
        .'<div class="rand"><section><h2>Eigenschaften</h2>'.$props.'<p><a href="'.$base.'admin/fassungen/'.e($i['id']).'">Frühere Fassungen</a></p></section>'
        .'<section id="ablage"><h2>Dateien</h2><label class="knopf breit">＋ Dateien hochladen<input type="file" id="files" accept="image/*,'.implode(',', array_map(fn($e) => '.'.$e, array_keys(DATEITYPEN))).'" multiple hidden></label>'
        .'<p class="leise">Bilder, Dokumente, Video und Audio bis '.groesse(upload_max()).' je Datei. Auch zum Hierherziehen.</p><div id="bilder"></div><ul id="dateiliste"></ul></section></div></div></form>'
        .($list ? '' : ($page && $on ? '<div class="loeschzone"><button type="button" class="gefahr" disabled>Seite löschen</button><p class="leise">Erst offline nehmen, dann lässt sich die Seite löschen.</p></div>' : '<form method="post" action="'.$base.'admin/delete/'.e($i['id']).'" class="loeschzone" data-confirm="'.($page ? 'Seite' : 'Artikel').' wirklich löschen?">'.csrf_field()
        .'<button class="gefahr">'.($page ? 'Seite' : 'Artikel').' löschen</button></form>')), $u, $page ? $i['id'] : 'artikel');
}
// Speichert aus dem Editor: Versionsprüfung, HTML-Filter, Adresse, Status
function admin_save(array $u, array $old): never {
    $in = json_decode(file_get_contents('php://input'), true);
    if (!is_array($in)) json_out(['error' => 'Ungültige Daten'], 400);
    locked(function () use ($u, $in, $old) {
        global $base;
        $i = item_get($old['id']);
        $bisher = $i;
        if ((int)($in['version'] ?? 0) !== $i['version']) json_out(['error' => 'Jemand anderes hat inzwischen gespeichert. Bitte Text kopieren und die Seite neu laden.'], 409);
        if ($i['roh']) json_out(['error' => 'Die Textdatei enthält beschädigte Daten ('.implode(', ', array_keys($i['roh'])).'). Speichern würde sie verlieren; bitte die Administration fragen.'], 409);
        $title = trim((string)($in['title'] ?? ''));
        if ($title === '') json_out(['error' => 'Bitte einen Titel eingeben.'], 400);
        $images = [];
        foreach ((array)($in['images'] ?? []) as $img) {
            $file = basename((string)($img['file'] ?? ''));
            if (preg_match('/\.(jpe?g|png|gif|webp)$/i', $file) && is_file(content_dir($i['dir'])."/$file")) $images[] = ['file' => $file, 'caption' => trim((string)($img['caption'] ?? '')),
                'focus' => preg_match('/^(100|\d\d?) (100|\d\d?)$/', (string)($img['focus'] ?? '')) ? $img['focus'] : ''];
        }
        // Adresse bleibt nach dem ersten Veröffentlichen stabil
        if ($i['type'] === 'page') {
            $parent = (string)($in['parent'] ?? '');
            $pages = items('page');
            for ($x = $parent, $n = 0; $x !== '' && $n < 50; $x = $pages[$x]['parent'] ?? '', $n++)
                if ($x === $i['id'] || !isset($pages[$x])) json_out(['error' => 'Diese übergeordnete Seite ist nicht möglich.'], 400);
            $moved = $parent !== ($i['parent'] ?? '');
            $area = (string)($in['area'] ?? '');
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
            if (is_string($werte)) json_out(['error' => $werte], 400);
            $i['felder'] = $werte;
        }
        $i['title'] = $title;
        $date = str_replace('T', ' ', (string)($in['date'] ?? ''));
        if (preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d$/', $date)) $i['date'] = $date;
        $i['images'] = $images;
        // Zum Löschen vorgemerkte Dateien wandern in den Papierkorb
        $weg = array_map(fn($f) => basename((string)$f), (array)($in['loeschen'] ?? []));
        $titel = [];
        foreach ((array)($in['dateien'] ?? []) as $d) $titel[(string)($d['file'] ?? '')] = mb_substr(trim(str_replace(["\r", "\n"], ' ', (string)($d['title'] ?? ''))), 0, 200);
        $dateien = [];
        foreach ($i['dateien'] as $d) if (!in_array($d['file'], $weg, true)) $dateien[] = ['title' => ($titel[$d['file']] ?? '') ?: $d['title']] + $d;
        // Text säubern, Adressen zurück auf media/…
        $saeubern = fn(string $h) => clean_html(str_replace(['src="'.$base.'media/', 'href="'.$base.'media/'], ['src="media/', 'href="media/'], $h));
        $arten = seitentyp(item_typ($i))['bloecke'];
        $bloecke = bloecke_pruefen($arten, (array)($in['bloecke'] ?? []), array_column($images, 'file'), array_column($dateien, 'file'), $saeubern, $i['bloecke']);
        if (is_string($bloecke)) json_out(['error' => $bloecke], 400);
        $i['html'] = implode("\n", array_filter(array_column(bloecke_flach($bloecke), 'html')));
        $galerie = array_values(array_filter($bloecke, fn($b) => $b['typ'] === 'seitengalerie'));
        $i['distribute'] = ($galerie[0]['verteilen'] ?? '') === '1';
        // Ein leerer Text mit Seitengalerie ist der Normalfall und braucht keine Blöcke
        if (array_column($bloecke, 'typ') === ['seitengalerie']) array_unshift($bloecke, ['typ' => 'text', 'html' => '']);
        $i['bloecke'] = bloecke_noetig($bloecke) ? $bloecke : [];
        $vorhanden = array_column($i['dateien'], 'file');
        $i['dateien'] = $dateien;
        $i['status'] = ($in['status'] ?? '') === 'online' ? 'online' : 'draft';
        if ($i['status'] === 'online') $i['published'] = true;
        $i['version']++; $i['updated'] = date('Y-m-d H:i');
        $geaendert = fassung_inhalt($bisher) != fassung_inhalt($i);
        if ($geaendert) { fassung_merken($bisher); $i['sonst']['bearbeiter'] = $u['name']; }
        item_put($i);
        // erst nach dem gelungenen Speichern, sonst fehlten die Dateien im alten Stand
        foreach ($weg as $f) if (in_array($f, $vorhanden, true)) datei_aufheben($i, $f);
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
// Konten und Rechte verwalten
function admin_users(array $u, bool $post): never {
    global $base;
    $all = users(); $msg = ''; $error = '';
    $open = (string)($_GET['konto'] ?? '');   // Name eines Kontos oder "+" für ein neues
    if ($post) {
        if (isset($_POST['edit'])) {
            json_write(data_dir().'/roles.json', ['redakteur' => ['edit' => $_POST['edit'] === 'own' ? 'own' : 'all', 'pages' => !empty($_POST['pages'])]]);
            $msg = 'Rechte gespeichert.';
        } elseif (isset($_POST['remove'])) {
            $n = (string)$_POST['remove'];
            if ($n !== $u['name'] && isset($all[$n])) { unset($all[$n]); users_save($all); $msg = "Konto „{$n}“ gelöscht."; }
            $open = '';
        } elseif (isset($_POST['konto'])) {
            $old = (string)$_POST['konto']; $new = $old === '+';
            $name = $new ? strtolower(trim((string)($_POST['name'] ?? ''))) : $old; $pass = (string)($_POST['pass'] ?? '');
            $role = ($_POST['role'] ?? '') === 'admin' || $name === $u['name'] ? 'admin' : 'redakteur';
            if ($new && !filter_var($name, FILTER_VALIDATE_EMAIL)) $error = 'Bitte eine gültige E-Mail-Adresse eingeben.';
            elseif ($new && isset($all[$name])) $error = 'Zu dieser E-Mail gibt es schon ein Konto.';
            elseif (!$new && !isset($all[$name])) $error = 'Dieses Konto gibt es nicht mehr.';
            elseif (($new || $pass !== '') && strlen($pass) < 10) $error = 'Das Passwort braucht mindestens 10 Zeichen.';
            else {
                $all[$name] = ['role' => $role] + ($pass !== '' ? ['hash' => password_hash($pass, PASSWORD_DEFAULT)] : []) + ($all[$name] ?? []);
                users_save($all); $msg = "Konto „{$name}“ gespeichert."; $open = '';
                if ($name === $u['name']) session_login($name);
            }
        }
    }
    $r = roles()['redakteur'];
    $rights = 'Artikel: '.($r['edit'] === 'own' ? 'nur eigene' : 'alle').' · Seiten: '.($r['pages'] ? 'ja' : 'nein');
    uksort($all, 'strnatcasecmp');
    $rows = [];
    foreach ($all as $n => $x) {
        $n = (string)$n; $admin = $x['role'] === 'admin'; $self = $n === $u['name'];
        $link = e($base.'admin/benutzer?konto='.rawurlencode($n));
        $rows[] = [
            'offen' => $open === $n,
            'kuerzel' => '<span>'.e(strtoupper(substr($n, 0, 1))).'</span>',
            'name' => '<a href="'.$link.'">'.e($n).'</a>'.($self ? ' <small class="leise">(du)</small>' : ''),
            'rolle' => '<em class="rolle '.($admin ? 'admin' : '').'">'.($admin ? 'Admin' : 'Redakteur').'</em>',
            'darf' => $admin ? 'alles, auch Benutzer' : $rights,
            'tun' => '<a class="knopf klein" href="'.$link.'">Bearbeiten</a>'
                .($self ? '' : '<form method="post" action="'.$base.'admin/benutzer" data-confirm="Konto „'.e($n).'“ löschen?">'.csrf_field().'<button class="gefahr klein" name="remove" value="'.e($n).'">Löschen</button></form>'),
        ];
    }
    $form = '';
    if ($open === '+' || isset($all[$open])) {
        $new = $open === '+'; $role = $new ? 'redakteur' : $all[$open]['role'];
        $form = '<form class="karte konto" method="post" action="'.$base.'admin/benutzer'.($new ? '?konto=%2B' : '?konto='.rawurlencode($open)).'">'.csrf_field()
            .'<input type="hidden" name="konto" value="'.e($open).'"><h2>'.($new ? 'Neues Konto' : 'Konto „'.e($open).'“').'</h2>'
            .($new ? field('E-Mail', 'name', 'email', 'autocapitalize="none" autocomplete="off"') : '')
            .'<label>'.($new ? 'Passwort (mindestens 10 Zeichen)' : 'Neues Passwort (leer = unverändert)').'<input type="password" name="pass" minlength="10" autocomplete="new-password"'.($new ? ' required' : '').'></label>'
            .($open === $u['name'] ? '' : '<label>Rolle<select name="role"><option value="redakteur">Redakteur</option><option value="admin"'.($role === 'admin' ? ' selected' : '').'>Admin</option></select></label>')
            .'<div class="knoepfe"><button class="haupt">Speichern</button><a class="knopf" href="'.$base.'admin/benutzer">Abbrechen</a></div></form>';
    }
    admin_page('Benutzer', liste_kopf('Benutzer', count($all).' '.(count($all) === 1 ? 'Konto' : 'Konten'), '<a class="knopf haupt" href="'.$base.'admin/benutzer?konto=%2B">＋ Neues Konto</a>')
        .($msg ? '<p class="hinweis">'.e($msg).'</p>' : '').($error ? '<p class="hinweis fehler">'.e($error).'</p>' : '').$form
        .liste(['kuerzel' => ['', 'kuerzel neben'], 'name' => ['E-Mail', ''], 'rolle' => ['Rolle', ''], 'darf' => ['Darf', 'leise neben'], 'tun' => ['', 'tun']], $rows)
        .'<div class="zweier"><form class="karte" method="post" action="'.$base.'admin/benutzer">'.csrf_field().'<h2>Rechte der Redakteure</h2><label>Artikel bearbeiten<select name="edit">'
        .'<option value="all">alle</option><option value="own"'.($r['edit'] === 'own' ? ' selected' : '').'>nur eigene</option></select></label>'
        .'<label class="haken"><input type="checkbox" name="pages"'.($r['pages'] ? ' checked' : '').'> Seiten anlegen und ändern</label><button class="haupt">Rechte speichern</button></form>'
        .'<form class="karte" method="post" action="'.$base.'admin/index">'.csrf_field().'<h2>Inhaltsordner</h2><p class="leise">Nötig, wenn Ordner in content/ von Hand geändert wurden.</p><button>Index neu aufbauen</button></form></div>', $u, 'benutzer');
}
