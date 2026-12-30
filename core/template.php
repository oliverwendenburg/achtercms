<?php
/* Template-Engine. Vorlagen sind normales PHP mit einer Zusatzregel: <?= … ?> maskiert immer. */
// Ausgenommen ist nur fertiges HTML: was der Kern als Html liefert oder was die Vorlage mit html(…) kennzeichnet.
//   theme/layouts/     Seitengerüst (standard.php)
//   theme/templates/   je Seitentyp eine Vorlage
//   theme/snippets/    wiederverwendete Teile
//   theme/assets/      CSS, JS, Bilder (öffentlich)
//   theme/theme.php    Einstellungen und Daten des Themes (optional)
// Was im Theme der Website fehlt, kommt einzeln aus core/theme/.
final class Html {
    // Fertiges, nicht mehr zu maskierendes HTML
    public function __construct(private string $html) {}
    // Das HTML als Zeichenkette
    public function __toString(): string { return $this->html; }
}
// Kennzeichnet eine Zeichenkette als fertiges HTML
function html(string|Html|null $s): Html { return $s instanceof Html ? $s : new Html($s ?? ''); }
// Maskiert alles außer Html-Objekten; Ziel jeder Kurzausgabe in Vorlagen
function out(mixed ...$values): string {
    $s = '';
    foreach ($values as $v) $s .= $v instanceof Html ? $v : htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return $s;
}

// Datei aus dem Theme der Website, sonst aus einem andockenden Modul, aus core/theme oder theme/ eines anderen Moduls
function theme_file(string $rel): ?string {
    global $config;
    // Module mit andocken.php dürfen Vorlagen des Kerns ersetzen, die übrigen ergänzen nur
    $vor = array_keys(andocken());
    $ordner = fn(array $namen) => array_map(fn($m) => module_dir($m).'/theme/', $namen);
    foreach ([SITE.'/theme/', ...$ordner($vor), __DIR__.'/theme/', ...$ordner(array_diff($config['modules'] ?? [], $vor))] as $dir) if (is_file($dir.$rel)) return $dir.$rel;
    return null;
}
// Einstellungen aus theme/theme.php
function theme(): array {
    static $theme = null;
    return $theme ??= is_file(SITE.'/theme/theme.php') ? require SITE.'/theme/theme.php' : [];
}
/* Aus <?= $x ?> wird <?= out($x) ?>. Zeilennummern bleiben gleich, Fehlermeldungen passen also zur Vorlage. */
function template_compile(string $src, string $name): string {
    $out = ''; $echo = false;
    foreach (PhpToken::tokenize($src) as $t) {
        if ($t->is([T_ECHO, T_PRINT])) throw new RuntimeException("$name, Zeile $t->line: echo und print umgehen das Escaping, bitte <?= … ?> verwenden.");
        if ($t->is(T_OPEN_TAG_WITH_ECHO)) { $out .= '<?= out('; $echo = true; }
        elseif ($echo && $t->is(T_CLOSE_TAG)) { $out = preg_replace('/;\s*$/', '', $out).')'.$t->text; $echo = false; }
        elseif ($echo && $t->is([T_COMMENT, T_DOC_COMMENT])) $out .= str_repeat("\n", substr_count($t->text, "\n"));
        else $out .= $t->text;
    }
    return $out.($echo ? ') ?>' : '');
}
// include 'vorlage:///pfad/seite.php' übersetzt beim Lesen. Kein Zwischenspeicher: rund 0,05 ms je Einbindung lohnen keinen.
// Fehlermeldungen nennen dadurch die echte Datei und Zeile.
final class TemplateStream {
    public $context;
    private string $code = '';
    private int $pos = 0;
    // Liest und übersetzt eine Vorlage
    public function stream_open(string $path): bool {
        $file = substr($path, strlen('vorlage://'));
        $this->code = template_compile(file_get_contents($file), $file);
        return true;
    }
    // Stream-Schnittstelle: lesen
    public function stream_read(int $n): string { $s = substr($this->code, $this->pos, $n); $this->pos += strlen($s); return $s; }
    // Stream-Schnittstelle: Ende
    public function stream_eof(): bool { return $this->pos >= strlen($this->code); }
    // Stream-Schnittstelle: ohne Angaben
    public function stream_stat(): array { return []; }
    // Stream-Schnittstelle: keine Optionen
    public function stream_set_option(): bool { return false; }
}
stream_wrapper_register('vorlage', TemplateStream::class);

// Vorlage mit Daten füllen
function template(string $rel, array $data): Html {
    $file = theme_file("$rel.php") ?? throw new RuntimeException("Vorlage $rel.php fehlt.");
    return (static function () {
        extract(func_get_arg(1), EXTR_SKIP);
        ob_start();
        try { include 'vorlage://'.func_get_arg(0); } catch (Throwable $e) { ob_end_clean(); throw $e; }
        return new Html(ob_get_clean());
    })($file, $data);
}
/* Teil einbinden: <?= snippet('kopf') ?>. Kennt alle Daten der Seite, eigene Werte gehen vor. */
function snippet(string $name, array $data = []): Html {
    $data += $GLOBALS['view'] ?? [];
    // Bei Seiten mit Blöcken bestimmen die Blöcke, wo welche Bilder stehen; die Galerie der Vorlage entfällt
    if ($name === 'galerie' && (!funktion_an('seitengalerie') || (!empty($data['page']['bloecke']) && empty($data['imblock'])))) return html('');
    return template("snippets/$name", $data);
}
/* In einer Vorlage: <?php layout('breit') ?> wählt theme/layouts/breit.php statt standard.php */
function layout(string $name): void { $GLOBALS['layout'] = $name; }

// Seite ausgeben: Daten ergänzen, Vorlage füllen, in das Layout setzen
function view(string $name, array $data = []): void {
    global $config, $base;
    $data += ['page' => null];
    $data += ['title' => $data['page']['title'] ?? ''];
    $data['template'] = $name;
    $data['site'] = ['name' => $config['name'], 'url' => $base, 'search' => in_array('suche', $config['modules'] ?? [], true)];
    foreach (['*', $name] as $key) if (isset(theme()['daten'][$key])) $data = theme()['daten'][$key]($data) + $data;
    $GLOBALS['view'] = $data; $GLOBALS['layout'] = 'standard';
    $data['content'] = template("templates/$name", $data);
    header('Content-Type: text/html; charset=utf-8');
    if (geschlossen()) header('Cache-Control: private, no-store');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'self'");
    $seite = (string)template('layouts/'.$GLOBALS['layout'], $data);
    if (!empty($data['page']['bloecke'])) $seite = str_replace('</head>', '<link rel="stylesheet" href="'.e(asset('bloecke.css')).'">'."\n</head>", $seite);
    print $seite;
}
// Für Module, die fertiges HTML liefern
function theme_page(string $title, string $html): void { view('html', ['title' => $title, 'html' => html($html)]); }

// Adresse einer Datei aus theme/assets/. Die Änderungszeit verhindert veraltete Fassungen im Browser.
function asset(string $file): string {
    global $base;
    $path = theme_file("assets/$file");
    return $base."theme/assets/$file".($path ? '?v='.filemtime($path) : '');
}
// Für Dateien aus core/theme/assets/. Eigene liefert der Webserver direkt aus.
function asset_serve(string $path): never {
    $types = ['css' => 'text/css; charset=utf-8', 'js' => 'text/javascript; charset=utf-8', 'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'woff2' => 'font/woff2'];
    $file = preg_match('~^theme/(assets/[\w-]+(?:[/.][\w-]+)*\.(\w+))$~', $path, $m) && isset($types[$m[2]]) ? theme_file($m[1]) : null;
    if (!$file) not_found();
    header('Content-Type: '.$types[$m[2]]);
    header('Cache-Control: max-age=86400');
    readfile($file); exit;
}
