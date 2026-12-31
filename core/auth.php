<?php
// Benutzer, Rollen, Anmeldung. data/users.php ist PHP, damit es nie als Text ausgeliefert wird.
function users(): array { $f = data_dir().'/users.php'; return is_file($f) ? include $f : []; }
// Konten nach data/users.php schreiben
function users_save(array $u): void {
    $f = data_dir().'/users.php';
    write_file($f, "<?php\nreturn ".var_export($u, true).";\n");
    if (function_exists('opcache_invalidate')) opcache_invalidate($f, true);
}
// Rechte der Rollen (data/roles.json, sonst Vorgabe)
function roles(): array {
    return json_read(data_dir().'/roles.json') + ['redakteur' => ['edit' => 'all', 'pages' => true]];
}
// Sitzung starten, Cookie "achter", CSRF-Schlüssel
function session_boot(): void {
    global $base;
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.gc_maxlifetime', '28800');
    session_name('achter');
    session_set_cookie_params(['path' => $base, 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}
// Prüfwert zum Konto: ändert sich das Passwort, endet die Sitzung
function siegel(array $u): string { return hash('sha256', SITE.$u['hash']); }
// Sitzung für ein Konto neu aufbauen
function session_login(string $name): void {
    session_regenerate_id(true);
    $_SESSION = ['user' => $name, 'siegel' => siegel(users()[$name]), 'csrf' => bin2hex(random_bytes(16))];
    unset($GLOBALS['wer'], $GLOBALS['urteile']);
}
// Lokales Konto der Sitzung oder null, auch wenn erst noch ein neues Passwort fällig ist
function sitzungs_konto(): ?array {
    session_boot();
    $name = $_SESSION['user'] ?? '';
    $u = users()[$name] ?? null;
    return $u && hash_equals(siegel($u), $_SESSION['siegel'] ?? '') ? $u + ['name' => $name] : null;
}
// Angemeldetes Konto oder null: ein lokales, sonst eines, das ein Modul bestätigt.
// Solange ein Passwortwechsel aussteht, gilt das lokale Konto nirgends als angemeldet.
function user(): ?array {
    $u = sitzungs_konto();
    if ($u) return empty($u['wechsel']) ? $u : null;
    $k = modul_konto();
    if ($k) $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    return $k;
}
// Bricht mit 403 ab, wenn der CSRF-Schlüssel fehlt oder falsch ist
function csrf_check(): void {
    $t = $_SERVER['HTTP_X_CSRF'] ?? $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'], (string)$t)) { http_response_code(403); exit('Sitzung abgelaufen, bitte neu anmelden.'); }
}
// Passwort gegen den gespeicherten Prüfwert. "sha1$<Salt>$<Hex>" stammt aus einem übernommenen SilverStripe 2.
function passwort_passt(string $pass, string $hash): bool {
    if (!str_starts_with($hash, 'sha1$')) return password_verify($pass, $hash);
    [, $salt, $soll] = explode('$', $hash, 3) + [1 => '', 2 => ''];
    return hash_equals($soll, sha1($pass.$salt));
}
// Anmeldung mit Sperre nach Fehlversuchen; Rückgabe ist die Fehlermeldung oder ""
function login(string $name, string $pass): string {
    return locked(function () use ($name, $pass) {
        $f = data_dir().'/throttle.json';
        $name = trim($name);
        $fails = array_filter(json_read($f), fn($x) => $x[1] > time() - 900);
        // Zwei Zähler: 8 je Adresse und E-Mail, 30 je Adresse. Bei IPv6 zählt das ganze /64-Netz.
        $ip = $_SERVER['REMOTE_ADDR'] ?? ''; $bin = @inet_pton($ip);
        if ($bin !== false && strlen($bin) === 16) $ip = bin2hex(substr($bin, 0, 8));
        $key = hash('sha256', $ip.'|'.mb_strtolower($name)); $netz = hash('sha256', $ip);
        if (($fails[$key][0] ?? 0) >= 8 || ($fails[$netz][0] ?? 0) >= 30) return 'Zu viele Versuche. Bitte in 15 Minuten erneut.';
        // Anmeldename ist die E-Mail-Adresse, Groß- und Kleinschreibung egal
        $all = users(); $name = trim($name);
        foreach (array_keys($all) as $k) if (strcasecmp((string)$k, $name) === 0) { $name = (string)$k; break; }
        $u = $all[$name] ?? null;
        if (passwort_passt($pass, $u['hash'] ?? '$2y$'.(PHP_VERSION_ID >= 80400 ? 12 : 10).'$abcdefghijklmnopqrstuuW1rEbFQhA8a8cYxk0h0x6vP0zq0m8cS') && $u) {
            unset($fails[$key]); json_write($f, $fails);
            // Übernommene Prüfwerte beim ersten Anmelden ersetzen und ein neues Passwort verlangen
            if (str_starts_with($u['hash'], 'sha1$')) { $all[$name] = ['hash' => password_hash($pass, PASSWORD_DEFAULT), 'wechsel' => true] + $u; users_save($all); }
            session_login($name);
            return '';
        }
        foreach ([$key, $netz] as $k) $fails[$k] = [($fails[$k][0] ?? 0) + 1, time()];
        json_write($f, $fails);
        return 'E-Mail oder Passwort stimmt nicht.';
    });
}
// Fälligen Passwortwechsel ausführen; Rückgabe ist die Fehlermeldung oder ""
function passwort_wechseln(string $name, string $neu, string $nochmal): string {
    return locked(function () use ($name, $neu, $nochmal) {
        $all = users();
        if (!isset($all[$name])) return 'Dieses Konto gibt es nicht mehr.';
        if (strlen($neu) < 10) return 'Das Passwort braucht mindestens 10 Zeichen.';
        if ($neu !== $nochmal) return 'Die beiden Eingaben stimmen nicht überein.';
        if (passwort_passt($neu, $all[$name]['hash'])) return 'Bitte ein anderes als das bisherige Passwort wählen.';
        $all[$name]['hash'] = password_hash($neu, PASSWORD_DEFAULT);
        unset($all[$name]['wechsel']);
        users_save($all);
        session_login($name);
        return '';
    });
}
// Darf das Konto diesen Eintrag bearbeiten?
function can_edit(array $u, array $item): bool { return darf($u, 'bearbeiten', $item); }
