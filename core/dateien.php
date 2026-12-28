<?php
// Dateien neben Bildern: Downloads, Video und Ton. Endung => [MIME-Typ, Kurzname, im Browser anzeigen]
const DATEITYPEN = [
    'pdf' => ['application/pdf', 'PDF', true],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'Word', false],
    'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Excel', false],
    'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'PowerPoint', false],
    'odt' => ['application/vnd.oasis.opendocument.text', 'Text', false],
    'ods' => ['application/vnd.oasis.opendocument.spreadsheet', 'Tabelle', false],
    'odp' => ['application/vnd.oasis.opendocument.presentation', 'Präsentation', false],
    'txt' => ['text/plain; charset=utf-8', 'Textdatei', false], 'csv' => ['text/csv; charset=utf-8', 'CSV', false],
    'mp4' => ['video/mp4', 'Video', true], 'webm' => ['video/webm', 'Video', true],
    'mp3' => ['audio/mpeg', 'Audio', true], 'm4a' => ['audio/mp4', 'Audio', true],
];
// Endung in Kleinbuchstaben
function datei_endung(string $file): string { return strtolower(pathinfo($file, PATHINFO_EXTENSION)); }
// Durchsucht auch große Dateien, ohne sie ganz in den Speicher zu laden
function datei_enthaelt(string $pfad, string $muster): bool {
    $h = fopen($pfad, 'rb'); $rest = '';
    while (!feof($h)) {
        $block = $rest.fread($h, 1048576);
        if (preg_match($muster, $block)) { fclose($h); return true; }
        $rest = substr($block, -64);   // Treffer über eine Blockgrenze
    }
    fclose($h); return false;
}
// Passt der Inhalt zur Endung? Office-Dateien mit Makros werden abgelehnt.
function datei_pruefen(string $pfad, string $endung): bool {
    if (!isset(DATEITYPEN[$endung])) return false;
    $kopf = (string)file_get_contents($pfad, false, null, 0, 4096);
    return match ($endung) {
        'pdf' => str_starts_with($kopf, '%PDF-'),
        'docx', 'xlsx', 'pptx', 'odt', 'ods', 'odp' => str_starts_with($kopf, "PK\x03\x04")
            && !datei_enthaelt($pfad, '~vbaProject|Basic/script~'),
        'txt', 'csv' => !str_contains($kopf, "\0"),
        'mp4', 'm4a' => substr($kopf, 4, 4) === 'ftyp',
        'webm' => str_starts_with($kopf, "\x1A\x45\xDF\xA3"),
        'mp3' => str_starts_with($kopf, 'ID3') || (strlen($kopf) > 1 && $kopf[0] === "\xFF" && (ord($kopf[1]) & 0xE0) === 0xE0),
    };
}
// Alle Dateien eines Ordners außer Bildern, mit Titel aus der kleinen Textdatei daneben
function dateien_lesen(string $dir): array {
    $out = [];
    foreach (is_dir($dir) ? scandir($dir) : [] as $f) {
        if ($f[0] === '.' || !isset(DATEITYPEN[$e = datei_endung($f)]) || $f === 'seite.txt' || $f === 'artikel.txt' || preg_match('/\.[a-z0-9]{3,4}\.txt$/i', $f)) continue;
        $meta = fields_read("$dir/$f.txt");
        $out[] = ['file' => $f, 'title' => $meta['caption'] ?? pathinfo($f, PATHINFO_FILENAME), 'art' => DATEITYPEN[$e][1], 'size' => (int)filesize("$dir/$f")];
    }
    return $out;
}
// Dateigröße lesbar
function groesse(int $b): string { return $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.').' MB' : max(1, (int)round($b / 1024)).' KB'; }
// Ausliefern mit Teilabrufen, sonst spielt Safari keine Videos ab
function datei_senden(string $src, bool $public): never {
    // Ein Video darf das Backend nicht sperren, solange es lädt
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    $e = datei_endung($src);
    [$mime, , $inline] = DATEITYPEN[$e];
    $size = filesize($src); $von = 0; $bis = $size - 1;
    header("Content-Type: $mime");
    header('Content-Disposition: '.($inline ? 'inline' : 'attachment').'; filename="'.str_replace(['"', "\r", "\n"], '', basename($src)).'"');
    header('Cache-Control: '.($public ? 'max-age=86400' : 'private, no-store'));
    header('Accept-Ranges: bytes');
    if (preg_match('/^bytes=(\d*)-(\d*)$/', $_SERVER['HTTP_RANGE'] ?? '', $m) && $m[1].$m[2] !== '') {
        if ($m[1] === '') $von = max(0, $size - (int)$m[2]);
        else { $von = (int)$m[1]; if ($m[2] !== '') $bis = min($bis, (int)$m[2]); }
        if ($von > $bis) { http_response_code(416); header("Content-Range: bytes */$size"); exit; }
        http_response_code(206); header("Content-Range: bytes $von-$bis/$size");
    }
    header('Content-Length: '.($bis - $von + 1));
    while (ob_get_level()) ob_end_clean();
    set_time_limit(0);
    $h = fopen($src, 'rb'); fseek($h, $von);
    for ($rest = $bis - $von + 1; $rest > 0 && !feof($h); $rest -= strlen($teil)) { $teil = (string)fread($h, min(65536, $rest)); print $teil; flush(); }
    exit;
}
