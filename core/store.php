<?php
// Ablage wie bei Kirby: ein Ordner je Eintrag, Text und Bilder zusammen.
//   content/1_unser-verein/seite.txt            Seite (Zahl = Platz im Menü)
//   content/1_unser-verein/2_vorstand/seite.txt Unterseite
//   content/artikel/2026/20261020_titel/        Artikel
//   …/_drafts/…                                 Entwürfe
// data/content-index-v4.json ist nur ein Zwischenspeicher und jederzeit neu aufbaubar.
// v4 = Format des Index. Bei neuen Feldern hochzählen, dann entsteht er überall neu.
function data_dir(string $sub = ''): string {
    $root = SITE.'/data';
    if (!is_dir($root)) { mkdir($root, 0770, true); file_put_contents("$root/.htaccess", "Require all denied\n"); }
    $d = $root.($sub ? "/$sub" : '');
    if (!is_dir($d)) mkdir($d, 0770, true);
    return $d;
}
// Pfad in content/; legt den Ordner samt Zugriffssperre bei Bedarf an
function content_dir(string $rel = ''): string {
    $root = SITE.'/content';
    if (!is_dir($root)) { mkdir($root, 0775, true); file_put_contents("$root/.htaccess", "Require all denied\n"); }
    return $rel === '' ? $root : "$root/$rel";
}
// Atomar schreiben: erst Zwischendatei, dann umbenennen
function write_file(string $file, string $text): void {
    $tmp = $file.'.'.bin2hex(random_bytes(4));
    // Volle Platte: lieber abbrechen und die alte Datei behalten, als eine gekürzte zu übernehmen
    if (@file_put_contents($tmp, $text) !== strlen($text) || !rename($tmp, $file)) {
        @unlink($tmp);
        throw new RuntimeException('Schreiben fehlgeschlagen: '.basename($file));
    }
}
// JSON-Datei lesen, sonst Vorgabewert
function json_read(string $file, array $default = []): array {
    return is_file($file) ? (json_decode(file_get_contents($file), true) ?? $default) : $default;
}
// JSON atomar speichern
function json_write(string $file, array $data): void {
    write_file($file, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
}
// Feldformat wie Kirby: "Name: Wert", getrennt durch ----
function fields_read(string $file): array {
    $out = [];
    foreach (preg_split('/\n----[ \t]*\n/', str_replace("\r", '', (string)@file_get_contents($file))) as $block) {
        if (preg_match('/^\s*([A-Za-z]+):(.*)$/s', $block, $m)) $out[strtolower($m[1])] = trim(preg_replace('/^\\\\----/m', '----', $m[2]));
    }
    return $out;
}
// Felder im Textformat speichern ("----" im Inhalt wird maskiert)
function fields_write(string $file, array $fields): void {
    $blocks = [];
    foreach ($fields as $k => $v) {
        $v = preg_replace('/^----/m', '\\\\----', str_replace("\r", '', (string)$v));
        $blocks[] = ucfirst($k).':'.(str_contains($v, "\n") || $k === 'text' ? "\n\n" : ' ').$v;
    }
    write_file($file, implode("\n\n----\n\n", $blocks)."\n");
}
// Führt die Funktion unter einer exklusiven Dateisperre aus (gegen gleichzeitiges Speichern)
function locked(callable $fn): mixed {
    $h = fopen(data_dir().'/.lock', 'c'); flock($h, LOCK_EX);
    unset($GLOBALS['index']);   // ein anderer Aufruf kann inzwischen gespeichert haben
    try { return $fn(); } finally { flock($h, LOCK_UN); fclose($h); }
}
// Alles über einen Eintrag steht im Ordnernamen (Platz, Entwurf) und in der Textdatei.
function item_read(string $rel): ?array {
    $type = is_file(content_dir("$rel/artikel.txt")) ? 'article' : (is_file(content_dir("$rel/seite.txt")) ? 'page' : '');
    if ($type === '') return null;
    $f = fields_read(content_dir($rel).'/'.($type === 'article' ? 'artikel' : 'seite').'.txt');
    $id = $f['id'] ?? substr(sha1($rel), 0, 16);   // von Hand angelegte Ordner
    $name = basename($rel);
    $draft = basename(dirname($rel)) === '_drafts';
    preg_match($type === 'article' ? '/^\d{8}_(.+)$/' : '/^(\d+)_(.+)$/', $name, $m);
    $parent = '';
    if ($type === 'page') {
        for ($p = dirname($rel); $p !== '.' && $p !== ''; $p = dirname($p)) {
            if (is_file(content_dir("$p/seite.txt"))) { $parent = fields_read(content_dir("$p/seite.txt"))['id'] ?? substr(sha1($p), 0, 16); break; }
        }
    }
    $images = [];
    foreach (glob(content_dir($rel).'/*.{jpg,jpeg,png,gif,webp,JPG,JPEG,PNG,GIF,WEBP}.txt', GLOB_BRACE) as $t) {
        $meta = fields_read($t);
        $images[] = ['file' => basename($t, '.txt'), 'caption' => $meta['caption'] ?? '', 'focus' => $meta['focus'] ?? '', 'sort' => (int)($meta['sort'] ?? 9999)];
    }
    usort($images, fn($a, $b) => [$a['sort'], $a['file']] <=> [$b['sort'], $b['file']]);
    // Im Text und in Blöcken stehen nur Dateinamen, die Adresse kommt beim Lesen dazu
    $endungen = 'jpe?g|png|gif|webp|'.implode('|', array_keys(DATEITYPEN));
    $adresse = fn($h) => preg_replace(['~(\ssrc=")([^"/:]+")~', '~(\shref=")([^"/:#?]+\.(?:'.$endungen.')")~i'], "\$1media/$id/\$2", $h);
    $html = $adresse($f['text'] ?? '');
    $bloecke = json_decode($f['bloecke'] ?? '', true) ?: [];
    $bloecke = bloecke_texte($bloecke, $adresse);
    // Unlesbares JSON (von Hand geändert) wird unverändert aufbewahrt statt verworfen
    $roh = [];
    foreach (['bloecke', 'felder', 'eigenschaften'] as $k) if (($f[$k] ?? '') !== '' && !is_array(json_decode($f[$k], true))) $roh[$k] = $f[$k];
    $item = [
        'roh' => $roh, 'sonst' => array_diff_key($f, array_flip(['title', 'id', 'date', 'author', 'version', 'published', 'distribute', 'sort', 'menu', 'footer', 'template', 'parent', 'felder', 'eigenschaften', 'bloecke', 'text'])),
        'id' => $id, 'dir' => $rel, 'template' => $f['template'] ?? '', 'footer' => !empty($f['footer']), 'type' => $type, 'title' => $f['title'] ?? $name,
        'slug' => $type === 'article' ? ($m[1] ?? $name) : ($m[2] ?? $name),
        'date' => $f['date'] ?? date('Y-m-d H:i', filemtime(content_dir($rel))), 'status' => $draft ? 'draft' : 'online',
        'author' => $f['author'] ?? '', 'published' => !empty($f['published']), 'distribute' => !empty($f['distribute']),
        'version' => (int)($f['version'] ?? 1), 'parent' => $parent,
        'menu' => $type === 'page' && (isset($m[2]) || ($draft && !empty($f['menu']))),
        'order' => (int)($type === 'page' && isset($m[2]) ? $m[1] : ($f['sort'] ?? 999)),
        'html' => $html, 'images' => $images, 'dateien' => dateien_lesen(content_dir($rel)), 'bloecke' => $bloecke, 'felder' => json_decode($f['felder'] ?? '', true) ?: [],
        'eigenschaften' => json_decode($f['eigenschaften'] ?? '', true) ?: [],
    ];
    // Die Artikelübersicht liegt fest in content/artikel; Platz und Elternseite stehen daher in der Textdatei
    if ($item['template'] === 'artikel') {
        $item = ['slug' => 'artikel', 'status' => 'online', 'parent' => $f['parent'] ?? '', 'menu' => !empty($f['menu']), 'order' => (int)($f['sort'] ?? 999)] + $item;
    }
    return $item;
}
// Legt die Artikelübersicht an, falls sie fehlt (Modul Archiv)
function ensure_archive(): void {
    if (archive_page()) return;
    locked(function () {
        index_rebuild();
        if (archive_page()) return;
        item_put(['id' => 'archiv', 'type' => 'page', 'template' => 'artikel', 'title' => 'Archiv', 'slug' => 'artikel', 'date' => date('Y-m-d H:i'),
            'status' => 'online', 'author' => '', 'html' => '', 'images' => [], 'version' => 1, 'parent' => '', 'menu' => true, 'footer' => false, 'order' => 2]);
    });
}
// Die Seite mit Vorlage "artikel" oder null
function archive_page(): ?array { return current(array_filter(alle(), fn($m) => ($m['template'] ?? '') === 'artikel')) ?: null; }
// Eintrag samt Text und Bildern zu einer Id
function item_get(string $id): ?array {
    $m = alle()[$id] ?? null;
    return $m ? item_read($m['dir']) : null;
}
// Kurzfassung eines Eintrags für den Index
function item_meta(array $i): array {
    // Verweise auf Dateien anderer Einträge, damit diese öffentlich bleiben
    preg_match_all('~"media/([a-z0-9-]+)/([^"/]+)"~i', $i['html'] ?? '', $m, PREG_SET_ORDER);
    $fremd = [];
    foreach ($m as $t) if ($t[1] !== $i['id']) $fremd[] = $t[1].'/'.rawurldecode(html_entity_decode($t[2]));
    $eigen = empty($i['eigenschaften']) ? [] : ['eigenschaften' => $i['eigenschaften']];
    if (isset($i['roh']['eigenschaften'])) $eigen['defekt'] = true;
    return ($fremd ? ['fremd' => $fremd] : []) + $eigen + array_intersect_key($i, array_flip(['id', 'dir', 'type', 'title', 'slug', 'date', 'status', 'author', 'parent', 'order', 'menu', 'footer', 'template']))
        + ['cover' => $i['images'][0]['file'] ?? '', 'teaser' => mb_substr(trim(html_entity_decode(strip_tags(preg_replace('~</(?:p|h[1-6]|li|td|th|blockquote)>|<br\b[^>]*>~', ' $0', $i['html'] ?? '')))), 0, 200)];
}
// Liest einen Ordnerbaum in den Index ein
function index_scan(string $rel, array &$all): void {
    if ($rel !== '' && ($i = item_read($rel))) $all[$i['id']] = item_meta($i);
    foreach (scandir(content_dir($rel)) as $n) {
        if ($n[0] !== '.' && $n !== '_trash' && is_dir(content_dir(ltrim("$rel/$n", '/')))) index_scan(ltrim("$rel/$n", '/'), $all);
    }
}
// Index speichern und die Suche als veraltet markieren
function index_save(array $all): void {
    json_write(data_dir().'/content-index-v4.json', $all); $GLOBALS['index'] = $all;
    unset($GLOBALS['urteile']);
    @unlink(data_dir().'/content-index-v3.json');   // sonst läse ein zurückgespielter alter Kern einen veralteten Stand
    @unlink(data_dir().'/suche.stand');   // Modul Suche gleicht beim nächsten Aufruf ab
}
// Öffentlich sichtbar: selbst online und alle übergeordneten Seiten auch
function visible(array $meta): bool {
    if (abgeschaltet($meta)) return false;
    $all = alle();
    for ($n = 0; $meta && $meta['status'] === 'online' && $n < 20; $n++) {
        if (($meta['parent'] ?? '') === '') return true;
        $meta = $all[$meta['parent']] ?? null;
    }
    return false;
}
// Index vollständig aus content/ neu aufbauen
function index_rebuild(): array { $all = []; index_scan('', $all); index_save($all); return $all; }
// Die Einträge, die die angemeldete Person sehen darf, neueste zuerst. Für Vorlagen und Ausgaben.
function items(?string $type = null): array {
    $all = alle($type);
    if (!artikel_an()) $all = array_filter($all, fn($m) => !abgeschaltet($m));
    return haken('darf') ? array_filter($all, 'lesbar') : $all;
}
// Abschaltbare Funktionen ("artikel", "seitengalerie"): unter Einstellungen, sonst gilt der Wert in config.php
function funktion_an(string $name): bool {
    global $config;
    return (bool)(json_read(data_dir().'/einstellungen.json')[$name] ?? $config[$name] ?? true);
}
function artikel_an(): bool { return funktion_an('artikel'); }
// Gehört der Eintrag zu den abgeschalteten Artikeln? Er bleibt gespeichert, wird aber nirgends gezeigt.
function abgeschaltet(array $meta): bool { return (($meta['type'] ?? '') === 'article' || ($meta['template'] ?? '') === 'artikel') && !artikel_an(); }
// Alle Einträge aus dem Index ohne Rücksicht auf Rechte, neueste zuerst. Zum Schreiben und Prüfen, nie zum Anzeigen.
function alle(?string $type = null): array {
    if (!isset($GLOBALS['index'])) {
        $f = data_dir().'/content-index-v4.json';
        $GLOBALS['index'] = is_file($f) ? json_read($f) : index_rebuild();
    }
    $all = $GLOBALS['index'];
    if ($type) $all = array_filter($all, fn($m) => $m['type'] === $type);
    uasort($all, fn($a, $b) => strcmp($b['date'], $a['date']));
    return $all;
}
// Wohin gehört der Ordner?
function item_path(array $i): string {
    $draft = $i['status'] !== 'online';
    if (($i['template'] ?? '') === 'artikel') return 'artikel';
    if ($i['type'] === 'article') {
        return $draft ? "artikel/_drafts/{$i['slug']}"
            : 'artikel/'.substr($i['date'], 0, 4).'/'.str_replace('-', '', substr($i['date'], 0, 10))."_{$i['slug']}";
    }
    $base = ($i['parent'] ?? '') !== '' ? (alle()[$i['parent']]['dir'] ?? '') : '';
    $name = !$draft && !empty($i['menu']) ? max(1, (int)$i['order'])."_{$i['slug']}" : $i['slug'];
    return ltrim($base.($draft ? '/_drafts' : '')."/$name", '/');
}
// Eintrag speichern: Ordner anlegen oder verschieben, Textdateien und Index schreiben
function item_put(array $i): void {
    try { item_schreiben($i); }
    catch (Throwable $e) {   // der Ordner kann schon verschoben sein: Index beim nächsten Aufruf neu aufbauen
        @unlink(data_dir().'/content-index-v4.json'); unset($GLOBALS['index'], $GLOBALS['urteile']);
        throw $e;
    }
}
// Die eigentliche Arbeit von item_put
function item_schreiben(array $i): void {
    $all = alle();
    $old = $all[$i['id']]['dir'] ?? null;
    $new = item_path($i);
    if (($i['template'] ?? '') === 'artikel') {
        if (!is_dir(content_dir($new))) mkdir(content_dir($new), 0775, true);
    } elseif ($old !== $new) {
        for ($n = 2, $try = $new; is_dir(content_dir($try)); $n++) $try = "$new-$n";
        $new = $try;
        if (!is_dir(content_dir(dirname($new)))) mkdir(content_dir(dirname($new)), 0775, true);
        if ($old === null) mkdir(content_dir($new), 0775);
        else {
            rename(content_dir($old), content_dir($new));
            foreach ($all as &$m) if (str_starts_with($m['dir'], "$old/")) $m['dir'] = $new.substr($m['dir'], strlen($old));
            unset($m);
        }
    }
    $i['dir'] = $new;
    $dir = content_dir($new);
    $f = ['title' => $i['title'], 'id' => $i['id'], 'date' => $i['date'], 'author' => $i['author'] ?? '', 'version' => $i['version']];
    if (!empty($i['published'])) $f['published'] = '1';
    if (!empty($i['distribute'])) $f['distribute'] = '1';
    if ($i['type'] === 'page') $f += ['sort' => (int)$i['order']] + array_filter(['menu' => !empty($i['menu']) ? '1' : '',
        'footer' => !empty($i['footer']) ? '1' : '', 'template' => $i['template'] ?? '',
        'parent' => ($i['template'] ?? '') === 'artikel' ? $i['parent'] : '']);
    if (!empty($i['felder'])) $f['felder'] = json_encode($i['felder'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    if (!empty($i['eigenschaften'])) $f['eigenschaften'] = json_encode($i['eigenschaften'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    $kurz = fn($h) => str_replace("\"media/{$i['id']}/", '"', $h);
    if (!empty($i['bloecke'])) $f['bloecke'] = json_encode(bloecke_texte($i['bloecke'], $kurz),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    foreach ($i['roh'] ?? [] as $k => $v) $f[$k] ??= $v;
    $f += $i['sonst'] ?? [];   // von Hand ergänzte Felder bleiben
    $f['text'] = $kurz($i['html']);
    fields_write($dir.'/'.($i['type'] === 'article' ? 'artikel' : 'seite').'.txt', $f);
    // je Galeriebild eine kleine Textdatei mit Unterschrift und Reihenfolge
    $keep = [];
    foreach (array_values($i['images']) as $n => $img) {
        fields_write("$dir/{$img['file']}.txt", ['caption' => $img['caption'], 'sort' => $n + 1] + (($img['focus'] ?? '') !== '' ? ['focus' => $img['focus']] : []));
        $keep["{$img['file']}.txt"] = true;
    }
    foreach ($i['dateien'] ?? [] as $d) if (is_file("$dir/{$d['file']}")) fields_write("$dir/{$d['file']}.txt", ['caption' => $d['title']]);
    foreach (scandir($dir) as $file) {
        if (preg_match('/\.(jpe?g|png|gif|webp)\.txt$/i', $file) && !isset($keep[$file])) unlink("$dir/$file");
    }
    $all[$i['id']] = item_meta($i);
    index_save($all);
}
// Eintrag in den Papierkorb content/_trash verschieben
function item_delete(string $id): void {
    // In den Papierkorb, nicht löschen
    $dir = alle()[$id]['dir'];
    if (!is_dir(content_dir('_trash'))) mkdir(content_dir('_trash'), 0775);
    rename(content_dir($dir), content_dir('_trash/'.time().'-'.basename($dir)));
    index_rebuild();
}
// Titel zu Adressbestandteil (Umlaute ausgeschrieben)
function slugify(string $t): string {
    $t = strtr(mb_strtolower($t), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);
    return trim(preg_replace('/[^a-z0-9]+/', '-', $t), '-') ?: 'eintrag';
}
// Artikel: eindeutig unter allen Artikeln. Seiten: eindeutig unter den Geschwistern.
function unique_slug(string $title, array $item): string {
    $base = $slug = slugify($title); $n = 2;
    $same = fn($m) => $m['id'] !== $item['id'] && $m['type'] === $item['type']
        && ($item['type'] === 'article' || ($m['parent'] ?? '') === ($item['parent'] ?? ''));
    $used = array_column(array_filter(alle(), $same), 'slug');
    if ($item['type'] === 'page' && ($item['parent'] ?? '') === '') array_push($used, 'admin', 'artikel', 'media', 'theme', 'data', 'core', 'modules', 'suche', 'logo', 'einladung', 'anmeldung');
    while (in_array($slug, $used, true)) $slug = $base.'-'.$n++;
    return $slug;
}
// Kinder einer Seite ('' = oberste Ebene) in Menüreihenfolge
function children(string $parent): array { return in_menue_folge(items('page'), $parent); }
// Ebenso, auch die nicht lesbaren. Zum Schreiben und Prüfen.
function kinder_alle(string $parent): array { return in_menue_folge(alle('page'), $parent); }
// Die Seiten unter $parent in Menüreihenfolge
function in_menue_folge(array $pages, string $parent): array {
    $c = array_filter($pages, fn($m) => ($m['parent'] ?? '') === $parent);
    uasort($c, fn($a, $b) => [$a['order'] ?? 999, $a['title']] <=> [$b['order'] ?? 999, $b['title']]);
    return $c;
}
// Adresse einer Seite aus den Kurznamen ihrer Elternseiten
function page_path(array $m): string {
    if (($m['template'] ?? '') === 'artikel') return 'artikel';
    $all = alle('page'); $parts = []; $seen = [];
    while ($m && !isset($seen[$m['id']])) { $seen[$m['id']] = true; array_unshift($parts, $m['slug']); $m = $all[$m['parent'] ?? ''] ?? null; }
    return implode('/', $parts);
}
// HTML maskieren
function e(?string $s): string { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
// Antwortet mit 404 und beendet
function not_found(): never { http_response_code(404); exit('<!doctype html><meta charset="utf-8"><p>Seite nicht gefunden.</p>'); }
// Öffentliche Adresse eines Eintrags
function item_url(array $m): string {
    global $base;
    if ($m['type'] !== 'article') return $base.($m['slug'] === 'startseite' ? '' : page_path($m).'/');
    return $base.'artikel/'.date('Y/n/j', strtotime($m['date'])).'/'.$m['slug'].'/';
}
