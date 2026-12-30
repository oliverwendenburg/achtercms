# Code-Referenz

<!-- erzeugt aus den Kommentaren im Quelltext -->

Alle benannten Funktionen mit Zeile und dem Kommentar darüber. Aufbau und Abläufe: [architektur.md](architektur.md), [ablaeufe.md](ablaeufe.md).

## core/admin-baum.php

Seitenbaum im Backend: Bereiche, neue Seiten, Verschieben

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `area(array $m): string` | 5 | Bereich einer Seite: menu, footer oder none |
| `admin_areas(string $active): string` | 8 | Seitenbaum in den drei Bereichen |
| `admin_node(array $m, string $active, int $depth): string` | 18 | Ein Knoten des Seitenbaums samt Unterseiten |
| `admin_new_page(array $u): never` | 33 | Neue Seite, optional unter einer Elternseite |
| `admin_move(array $u): never` | 40 | Verschieben im Baum: vor, nach oder in eine andere Seite, oder in einen Bereich |
| `page_options(string $self, string $selected, string $parent = '', int $depth = 0): string` | 79 | Auswahlliste möglicher Elternseiten |

## core/admin-editor.php

Editorseite: Symbole, Werkzeugleiste, Formular, Speichern, Hochladen

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `icon(string $name): string` | 31 | SVG-Symbol der Werkzeugleiste |
| `toolbar(): string` | 35 | Werkzeugleiste samt Kontextleisten für Tabelle und Bild |
| `admin_edit(array $u, array $i): never` | 59 | Editorseite eines Eintrags |
| `eintrag_uebernehmen(array $i, array $in, array $u): array\|string` | 110 | Übernimmt die Eingaben des Editors in den Eintrag: Titel, Bilder, Lage im Baum, Felder, Blöcke, Status. Gibt den geänderten Eintrag zurück oder eine Meldung, wenn etwas nicht stimmt; geschrieben wird hier nichts. |
| `admin_save(array $u, array $old): never` | 176 | Speichert aus dem Editor: Sperre, Prüfung der Fassung, Schreiben. Den Inhalt prüft eintrag_uebernehmen. |
| `admin_upload(array $i): never` | 199 | Nimmt ein Bild oder PDF zu einem Eintrag an |
| `admin_teil(array $i): never` | 204 | Nimmt ein Stück einer großen Datei an |

## core/admin-konten.php

Einrichtung, Konten und Einstellungen samt Logo der Website

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `logo_file(): ?string` | 7 | Pfad des hochgeladenen Logos oder null |
| `logo_url(): string` | 12 | Adresse des Logos, ersatzweise das Zeichen des CMS |
| `logo_serve(): never` | 14 | Liefert das Logo aus, ohne Skripte darin auszuführen |
| `logo_save(array $f): string` | 24 | Speichert das hochgeladene Logo; Rückgabe ist die Fehlermeldung oder '' |
| `admin_settings(array $u, bool $post): never` | 36 | Seite "Einstellungen" (Logo) |
| `admin_setup(bool $post): never` | 53 | Ersteinrichtung nur vom eigenen Rechner, sonst könnte sich jeder zum Admin machen. |
| `admin_users(array $u, bool $post): never` | 73 | Konten und Rechte verwalten |

## core/admin.php

Backend: Seitengerüst, Verteiler, Helfer und Artikelliste. Dazu gehören admin-baum.php, admin-editor.php und admin-konten.php.

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `admin_modules(array $u): array` | 5 | Module dürfen eigene Seiten im Backend mitbringen: modules/&lt;name>/admin.php gibt titel, darf($u) und seite($u, $arg, $post) zurück |
| `admin_module_links(array $u, string $active): string` | 16 | Menüeinträge der Module in der Seitenleiste |
| `backend_datei(string $name): string` | 23 | Adresse einer Backend-Datei (BACKEND_DATEIEN in app.php). Die Änderungszeit verhindert veraltete Fassungen im Browser. |
| `admin_page(string $title, string $body, ?array $u = null, string $active = ''): never` | 25 | Gerüst jeder Backend-Seite samt Sicherheitsheadern |
| `gast_kopf(): string` | 49 | Kopf der Anmelde- und Einrichtungsseite: Logo, Name der Website, Hinweis aufs Backend |
| `nur_wenn(bool $erlaubt): void` | 54 | Bricht mit 403 ab, wenn die Bedingung nicht gilt |
| `csrf_field(): string` | 56 | Verstecktes Formularfeld mit CSRF-Schlüssel |
| `redirect(string $to): never` | 58 | Weiterleitung 303 relativ zur Website |
| `json_out(array $d, int $code = 200): never` | 60 | JSON antworten und beenden |
| `need(array $u, ?array $item): array` | 62 | Eintrag muss existieren, lesbar und bearbeitbar sein. Nicht Lesbares sieht aus wie nicht vorhanden. |
| `field(string $label, string $name, string $type = 'text', string $extra = ''): string` | 68 | Pflichtfeld für Anmelde- und Kontoformulare |
| `admin_route(string $path): void` | 73 | Verteiler für alle Adressen unter /admin |
| `admin_ziele(array $u): never` | 124 | Seiten und Artikel, auf die der Editor verlinken kann: nur, was die Person lesen darf |
| `admin_list(array $u): never` | 137 | Artikelliste mit Suche, Statusfilter und Blättern |
| `new_item(array $u, string $type, array $more = []): never` | 169 | Leeren Entwurf anlegen und in den Editor wechseln |
| `admin_new(array $u): never` | 176 | Neuer Artikel |

## core/andocken.php

Andockstellen: modules/<name>/andocken.php gibt ein Array zurück, mit dem ein Modul den Kern erweitert. Schlüssel: zugang, konto, darf, seitentypen, eigenschaften, geaendert, backend (docs/entwicklung/architektur.md). Alles ist freiwillig. Ein Fehler in zugang, konto oder darf beendet den Aufruf, es wird nichts gezeigt.

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `andocken(): array` | 9 | Die Andockungen der eingetragenen Module, nach Modulname. Fehlt ein Modul, wird nichts ausgeliefert. |
| `haken(string $stelle): array` | 26 | Die Beiträge aller Module zu einer Andockstelle, nach Modulname |
| `geschlossen(): bool` | 30 | Regelt ein Modul den Zugang oder die Rechte? Dann ist nichts öffentlich zwischenzuspeichern. |
| `zugang_pruefen(string $path): void` | 32 | Lässt Module den Aufruf umleiten oder abweisen |
| `modul_konto(): ?array` | 36 | Konto, das ein Modul bestätigt, sonst null. Der Name bekommt den Modulnamen vorangestellt, damit er nie mit einem lokalen Konto zusammenfällt. Ohne Angabe der Rolle hat es keine Rechte. |
| `wer(): ?array` | 46 | Die angemeldete Person dieser Anfrage, nur einmal ermittelt. Wer weder ein Sitzungs-Cookie hat noch von einem Modul angemeldet werden kann, bekommt dafür keines: Besucher bleiben ohne Cookie und in der Statistik. |
| `modul_urteil(?array $u, string $was, array $meta): ?bool` | 52 | Was die Module zu einer Frage sagen: false, sobald eines ablehnt, sonst true, wenn eines erlaubt, sonst null |
| `kern_darf(?array $u, string $was, array $meta): bool` | 63 | Die Regeln des Kerns, wenn kein Modul entscheidet |
| `darf(?array $u, string $was, array $meta): bool` | 74 | Darf die Person den Eintrag $was ("lesen", "bearbeiten", "anlegen", "verschieben", "loeschen")? Beim Anlegen beschreibt $meta den neuen Eintrag mit type und parent. Ändern setzt Lesen voraus. |
| `lesen_erlaubt(?array $u, array $meta): bool` | 88 | Lesen gilt nur, wenn auch alle übergeordneten Seiten lesbar sind |
| `lesbar(array $meta): bool` | 100 | Darf die angemeldete Person den Eintrag sehen? |
| `backend_offen(array $u): bool` | 103 | Hat das Konto im Backend überhaupt etwas zu tun? Lokale Konten immer. |
| `darf_seiten(array $u): bool` | 109 | Gehört der Seitenbaum ins Backend dieses Kontos? |
| `modul_dateien(): array` | 116 | Skripte und Stile der Module fürs Backend: Adresse "modul/&lt;name>/&lt;datei>" => Pfad |
| `modul_kopf(): string` | 123 | Einbindung dieser Dateien, nach denen des Kerns |
| `eigenschaften_html(array $u, array $i): string` | 134 | Bereiche, die Module im Editor zu den Eigenschaften eines Eintrags beitragen |
| `eigenschaften_pruefen(array $u, array $alt, array $neu, array $eingabe): array\|string` | 142 | Prüft die gesendeten Eigenschaften. $alt ist der gespeicherte, $neu der geänderte Eintrag. Gibt die neuen Werte aller Module zurück oder eine Meldung. |
| `adressen(string $id): array` | 155 | Adressen eines Eintrags und aller Seiten darunter, vor einer Änderung zu merken |
| `melden(string $was, string $id, ?array $alt, ?array $neu, array $vorher): void` | 168 | Sagt den Modulen nach dem Schreiben, was sich geändert hat: "gespeichert", "verschoben", "wiederhergestellt" oder "geloescht", dazu "verschoben" für jede Unterseite mit neuer Adresse. Fehler nehmen nichts zurück. |

## core/app.php

AchterCMS: Einstieg. Die Site-index.php setzt SITE und bindet diese Datei ein.

Keine eigenen Funktionen: siehe Kopfkommentar und [architektur.md](architektur.md).

## core/auth.php

Benutzer, Rollen, Anmeldung. data/users.php ist PHP, damit es nie als Text ausgeliefert wird.

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `users(): array` | 3 | Benutzer, Rollen, Anmeldung. data/users.php ist PHP, damit es nie als Text ausgeliefert wird. |
| `users_save(array $u): void` | 5 | Konten nach data/users.php schreiben |
| `roles(): array` | 11 | Rechte der Rollen (data/roles.json, sonst Vorgabe) |
| `session_boot(): void` | 15 | Sitzung starten, Cookie "achter", CSRF-Schlüssel |
| `siegel(array $u): string` | 25 | Prüfwert zum Konto: ändert sich das Passwort, endet die Sitzung |
| `session_login(string $name): void` | 27 | Sitzung für ein Konto neu aufbauen |
| `user(): ?array` | 33 | Angemeldetes Konto oder null: ein lokales, sonst eines, das ein Modul bestätigt |
| `csrf_check(): void` | 43 | Bricht mit 403 ab, wenn der CSRF-Schlüssel fehlt oder falsch ist |
| `login(string $name, string $pass): string` | 48 | Anmeldung mit Sperre nach Fehlversuchen; Rückgabe ist die Fehlermeldung oder "" |
| `can_edit(array $u, array $item): bool` | 73 | Darf das Konto diesen Eintrag bearbeiten? |

## core/bloecke.php

Blöcke: Eine Seite besteht aus frei sortierbaren Abschnitten. Jede Blockart ist nur eine Feldbeschreibung (core/felder.php) und eine Vorlage snippets/block-<art>.php. Themes ergänzen eigene Arten über die Seitentypen. Ohne gespeicherte Blöcke gilt wie bisher: ein Textblock und darunter die Seitengalerie. Layout: Blöcke mit "breite" stehen nebeneinander, ein Block mit "innen" enthält unter "bloecke" weitere Blöcke.

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `bloecke_flach(array $bloecke, bool $ganz = false): array` | 25 | Alle Blöcke hintereinander, auch die in Abschnitten. $ganz: Abschnitte samt ihrem Inhalt |
| `bloecke_texte(array $bloecke, callable $f): array` | 31 | Wendet $f auf jeden Text der Blöcke an, auch in Abschnitten |
| `bloecke(array $item): array` | 39 | Die Blöcke eines Eintrags, auch für Seiten ohne gespeicherte Blöcke |
| `bloecke_pruefen(array $arten, array $eingabe, array $bilder, array $dateien, callable $html, array $alt = []): array\|string` | 43 | Prüft die Blöcke aus dem Editor. $html säubert Textfelder. Gibt Fehlermeldung oder Liste zurück. |
| `bloecke_ebene(array $arten, array $eingabe, array $bilder, array $dateien, callable $html, array &$alt, int $tiefe): array\|string` | 48 | Eine Ebene davon. $alt sind die noch nicht zugeordneten gespeicherten Blöcke. |
| `bloecke_noetig(array $bloecke): bool` | 81 | Braucht es das Feld "Bloecke"? Ein Textblock mit Seitengalerie am Ende ist der Normalfall ohne. |
| `werte_flach(array $daten): array` | 84 | Alle Werte aus Blöcken oder Feldern, außer Blockart und Text. Darunter sind die ausgewählten Dateien, egal wie ein Theme seine Felder nennt. |
| `datei_verwendet(array $item, string $file): bool` | 93 | Ist die Datei auf der veröffentlichten Seite zu sehen? |
| `bloecke_text(string $json): string` | 103 | Text der Blöcke außerhalb der Textfelder, für die Suche |
| `bloecke_html(array $item): string` | 112 | Alle Blöcke als HTML |
| `tabelle_zahlen(string $html): string` | 154 | Datentabelle: Spalten, in denen nur Zahlen stehen, bekommen die Klasse "zahl" |

## core/dateien.php

Dateien neben Bildern: Downloads, Video und Ton. Endung => [MIME-Typ, Kurzname, im Browser anzeigen]

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `datei_endung(string $file): string` | 16 | Endung in Kleinbuchstaben |
| `datei_enthaelt(string $pfad, string $muster): bool` | 18 | Durchsucht auch große Dateien, ohne sie ganz in den Speicher zu laden |
| `datei_pruefen(string $pfad, string $endung): bool` | 28 | Passt der Inhalt zur Endung? Office-Dateien mit Makros werden abgelehnt. |
| `dateien_lesen(string $dir): array` | 42 | Alle Dateien eines Ordners außer Bildern, mit Titel aus der kleinen Textdatei daneben |
| `groesse(int $b): string` | 52 | Dateigröße lesbar |
| `datei_senden(string $src, bool $public): never` | 54 | Ausliefern mit Teilabrufen, sonst spielt Safari keine Videos ab |

## core/fassungen.php

Frühere Fassungen. Je Eintrag liegen sie in <Ordner>/.fassungen/ und ziehen mit ihm um. Dort liegen auch entfernte Dateien, damit eine Wiederherstellung sie zurückholen kann.

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `fassungen_dir(array $i, string $sub = ''): string` | 7 | Verzeichnis der Fassungen eines Eintrags |
| `fassung_inhalt(array $i): array` | 9 | Der Teil eines Eintrags, den eine Fassung festhält |
| `fassungen(array $i): array` | 15 | Namen der Fassungen, neueste zuerst |
| `fassung_lesen(array $i, string $name): ?array` | 21 | Eine Fassung lesen oder null |
| `fassung_merken(array $alt): void` | 25 | Den bisherigen Stand festhalten, bevor er überschrieben wird |
| `datei_aufheben(array $i, string $name): void` | 36 | Entfernte Datei aufheben statt löschen |
| `datei_zurueck(array $i, string $name): bool` | 45 | Aufgehobene Datei zurückholen; true, wenn sie danach wieder da ist |
| `admin_fassungen(array $u, array $i, bool $post): never` | 53 | Liste der Fassungen, Ansehen (?zeigen=…) und Wiederherstellen |

## core/felder.php

Seitentypen mit festen Feldern. Ein Theme beschreibt sie in theme.php: 'seitentypen' => ['termine' => ['titel' => 'Termine', 'felder' => [ 'termine' => ['typ' => 'liste', 'label' => 'Termine', 'felder' => ['titel' => ['typ' => 'text', 'pflicht' => true], 'datum' => 'datum']], ]]] Kurzform 'name' => 'typ'. Werte liegen als JSON im Feld "Felder" der Textdatei.

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `felder_normal(array $felder, bool $liste = true): array` | 10 | Vollständige Beschreibung: typ, label, pflicht, optionen, felder. Unbekannte Typen gelten als Text. |
| `typ_angaben(): array` | 22 | Die Beschreibungen aus Theme und Modulen. Bei gleichem Namen geht das Theme vor. |
| `seitentyp(string $name, array $gesehen = []): array` | 32 | Vererbung: "seite" ist die Basis. "artikel" und eigene Typen erben ihre Felder und Blöcke ("erbt" nennt den Elterntyp). |
| `seitentypen(): array` | 40 | Die wählbaren Seitentypen des Themes |
| `item_typ(array $i): string` | 45 | Typ eines Eintrags |
| `feld_wert(array $d, mixed $w, array $bilder, array $dateien = []): string\|array` | 50 | Ein Eingabewert passend zum Typ, ungültige Werte werden leer |
| `feld_fehler(array $d, mixed $roh, string\|array $wert): string` | 73 | Warum eine Eingabe nicht übernommen werden kann, sonst ''. Nichts wird still geleert oder gekürzt. |
| `felder_pruefen(array $schema, array $eingabe, array $alt, array $bilder, array $dateien = []): array\|string` | 82 | Prüft die Eingaben eines Seitentyps. Nicht gesendete Felder und Felder anderer Typen bleiben erhalten. Gibt die neuen Werte oder eine Fehlermeldung zurück. |
| `eintraege(?array $item, string $name): array` | 113 | Für Themes: die Einträge einer Liste |
| `felder_text(string $json): string` | 115 | Alle Werte als Fließtext, für die Suche |

## core/frontend.php

Öffentliche Seiten: Adresse auflösen und Daten bereitstellen. Das Aussehen steht in den Vorlagen (template.php).

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `frontend_route(string $path): void` | 3 | Öffentliche Seiten: Adresse auflösen und Daten bereitstellen. Das Aussehen steht in den Vorlagen (template.php). |
| `module_dir(string $name): string` | 9 | Ordner eines Moduls: zuerst modules/ der Website (für eigene und interne Module), sonst neben dem Kern |
| `run_modules(string $path): bool` | 13 | Fragt die Module der Reihe nach, ob sie die Adresse bedienen |
| `show(string $type, string $slug): void` | 19 | Sichtbaren Eintrag zur Adresse ausgeben, sonst 404 |
| `render_item(array $item): void` | 33 | Auch für die Vorschau im Admin-Bereich |
| `published(): array` | 41 | Alle veröffentlichten Artikel |
| `text(array $item): Html` | 46 | Text der Seite als fertiges HTML, leer wenn nichts Sichtbares darin steht |
| `first_paragraph(array $item): Html` | 51 | Erster Absatz mit Text (Links und Fettschrift bleiben), sonst der Anfang des Textes |
| `words(string $text, int $n): string` | 59 | Die ersten n Wörter |
| `date_de(string $date, string $format = 'd. F Y'): string` | 64 | Datum mit deutschen Monatsnamen |
| `cover_url(array $item, int\|string $size): ?string` | 69 | Adresse des ersten Galeriebilds oder null. Größe 400, 900, 1600 oder ein Zuschnitt aus CROPS, z. B. '1280x600' |
| `figure(array $item, array $image, int $size = 900, string $class = ''): Html` | 78 | Bild mit Unterschrift über die Vorlage "bild" |
| `trail(?array $item): array` | 82 | Weg von der obersten Ebene bis zur Seite. Artikel gehören zur Artikelübersicht. |
| `menu(string $parent = '', int $levels = 9): array` | 90 | Seiten im Menü unterhalb von $parent: title, url, state (current, section oder link), children |
| `footer_menu(): array` | 100 | Seiten der Fußzeile |
| `menu_entry(array $m, array $trail): array` | 105 | Menüpunkt mit Zustand current, section oder link |
| `paging(array $list, int $per): array` | 109 | Liste in Seiten teilen (?seite=2) |
| `pager(int $page, int $pages, array $query = [], string $param = 'seite'): array` | 115 | Links zum Blättern. $query: weitere Angaben, die erhalten bleiben; $param: Name der Seitenzahl in der Adresse |
| `interne_links(string $html): string` | 128 | Links mit href="seite:&lt;Id>" zeigen auf die heutige Adresse des Ziels. Fehlt es, ist es Entwurf oder nicht lesbar, bleibt nur der Text; dann erscheint weder Adresse noch Id. |
| `text_html(array $item, string $quelle): string` | 137 | Ein Stück Editor-HTML für die Website aufbereiten: Bilder einsetzen, Links und Tabellen anpassen |
| `body_html(array $item): string` | 153 | Inhalt einer Seite: die Blöcke, ohne gespeicherte Blöcke nur der Text |

## core/html.php

Erlaubnisliste für den Text aus dem Editor. Alles andere wird entfernt oder ausgepackt.

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `clean_html(string $html): string` | 15 | Filtert Editor-HTML auf die Erlaubnisliste |
| `clean_node(DOMNode $node): void` | 28 | Prüft rekursiv Elemente und Attribute |

## core/liste.php

Wiederverwendbare Liste für den Admin-Bereich (Artikel, Benutzer, Module).

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `liste_kopf(string $titel, string $zahl, string $aktionen = ''): string` | 5 | Kopf über einer Liste: Titel, Anzahl und rechts Schaltflächen oder Suche |
| `liste(array $spalten, array $zeilen, string $leer = 'Noch keine Einträge.'): string` | 12 | $spalten: Schlüssel => ['Überschrift', 'CSS-Klasse']   Klassen: bild, kuerzel (Vorspalte), leise, tun (Aktionen rechts), neben (am Handy ausgeblendet) $zeilen:  je Zeile Schlüssel => fertiges HTML, dazu 'offen' => true für die gerade bearbeitete |

## core/media.php

Originale liegen beim Eintrag in content/, verkleinerte Fassungen in data/cache/. Die Adressen media/… gibt es nur nach außen; jedes Bild läuft durch media_serve().

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `image_resize(string $src, string $dst, int $max): bool` | 4 | Originale liegen beim Eintrag in content/, verkleinerte Fassungen in data/cache/. Die Adressen media/… gibt es nur nach außen; jedes Bild läuft durch media_serve(). |
| `image_crop(string $src, string $dst, int $w, int $h, int $fx, int $fy): bool` | 24 | Zuschnitt um den Fokuspunkt erzeugen |
| `media_crop_url(string $id, array $img, string $size): string` | 38 | $img ist ein Eintrag aus $item['images'] |
| `media_serve(string $path): never` | 43 | media/&lt;id>/name.jpg oder media/&lt;id>/_900/name.jpg |
| `media_datei(string $id, string $file): never` | 74 | Andere Dateien liegen wie Bilder beim Eintrag. Öffentlich sind sie nur, wenn Text oder Blöcke sie verwenden. |
| `media_url(string $id, string $file, int $size): string` | 83 | Adresse einer verkleinerten Fassung |
| `upload_limit(): int` | 87 | Größte Datei, die der Server annimmt (php.ini) |
| `upload_max(): int` | 92 | Größte Datei insgesamt. Über der PHP-Grenze lädt der Browser in Stücken (config.php: 'max_upload' in MB). |
| `media_teil(string $id, array $f, string $token, int $offset, int $total, string $name): array` | 94 | Nimmt ein Stück einer großen Datei an und hängt es an. Fertig: Dateiname in 'file', sonst bisher angekommene Bytes. |
| `media_upload(string $id, array $f): ?string` | 116 | Bilder werden neu kodiert (keine versteckten Inhalte, kein GPS), andere Dateien nach Endung und Inhalt geprüft. |

## core/router.php

Nur zum lokalen Ausprobieren ohne Apache, bildet die .htaccess nach: php -S localhost:8000 -t meine-site achtercms/core/router.php

Keine eigenen Funktionen: siehe Kopfkommentar und [architektur.md](architektur.md).

## core/store.php

Ablage wie bei Kirby: ein Ordner je Eintrag, Text und Bilder zusammen. content/1_unser-verein/seite.txt            Seite (Zahl = Platz im Menü) content/1_unser-verein/2_vorstand/seite.txt Unterseite content/artikel/2026/20261020_titel/        Artikel …/_drafts/…                                 Entwürfe data/content-index-v4.json ist nur ein Zwischenspeicher und jederzeit neu aufbaubar. v4 = Format des Index. Bei neuen Feldern hochzählen, dann entsteht er überall neu.

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `data_dir(string $sub = ''): string` | 9 | Ablage wie bei Kirby: ein Ordner je Eintrag, Text und Bilder zusammen.   content/1_unser-verein/seite.txt            Seite (Zahl = Platz im Menü)   content/1_unser-verein/2_vorstand/seite.txt Unterseite   content/artikel/2026/20261020_titel/        Artikel   …/_drafts/…                                 Entwürfe data/content-index-v4.json ist nur ein Zwischenspeicher und jederzeit neu aufbaubar. v4 = Format des Index. Bei neuen Feldern hochzählen, dann entsteht er überall neu. |
| `content_dir(string $rel = ''): string` | 17 | Pfad in content/; legt den Ordner samt Zugriffssperre bei Bedarf an |
| `write_file(string $file, string $text): void` | 23 | Atomar schreiben: erst Zwischendatei, dann umbenennen |
| `json_read(string $file, array $default = []): array` | 32 | JSON-Datei lesen, sonst Vorgabewert |
| `json_write(string $file, array $data): void` | 36 | JSON atomar speichern |
| `fields_read(string $file): array` | 40 | Feldformat wie Kirby: "Name: Wert", getrennt durch ---- |
| `fields_write(string $file, array $fields): void` | 48 | Felder im Textformat speichern ("----" im Inhalt wird maskiert) |
| `locked(callable $fn): mixed` | 57 | Führt die Funktion unter einer exklusiven Dateisperre aus (gegen gleichzeitiges Speichern) |
| `item_read(string $rel): ?array` | 63 | Alles über einen Eintrag steht im Ordnernamen (Platz, Entwurf) und in der Textdatei. |
| `ensure_archive(): void` | 111 | Legt die Artikelübersicht an, falls sie fehlt (Modul Archiv) |
| `archive_page(): ?array` | 121 | Die Seite mit Vorlage "artikel" oder null |
| `item_get(string $id): ?array` | 123 | Eintrag samt Text und Bildern zu einer Id |
| `item_meta(array $i): array` | 128 | Kurzfassung eines Eintrags für den Index |
| `index_scan(string $rel, array &$all): void` | 139 | Liest einen Ordnerbaum in den Index ein |
| `index_save(array $all): void` | 146 | Index speichern und die Suche als veraltet markieren |
| `visible(array $meta): bool` | 153 | Öffentlich sichtbar: selbst online und alle übergeordneten Seiten auch |
| `index_rebuild(): array` | 162 | Index vollständig aus content/ neu aufbauen |
| `items(?string $type = null): array` | 164 | Die Einträge, die die angemeldete Person sehen darf, neueste zuerst. Für Vorlagen und Ausgaben. |
| `alle(?string $type = null): array` | 169 | Alle Einträge aus dem Index ohne Rücksicht auf Rechte, neueste zuerst. Zum Schreiben und Prüfen, nie zum Anzeigen. |
| `item_path(array $i): string` | 180 | Wohin gehört der Ordner? |
| `item_put(array $i): void` | 192 | Eintrag speichern: Ordner anlegen oder verschieben, Textdateien und Index schreiben |
| `item_schreiben(array $i): void` | 200 | Die eigentliche Arbeit von item_put |
| `item_delete(string $id): void` | 248 | Eintrag in den Papierkorb content/_trash verschieben |
| `slugify(string $t): string` | 256 | Titel zu Adressbestandteil (Umlaute ausgeschrieben) |
| `unique_slug(string $title, array $item): string` | 261 | Artikel: eindeutig unter allen Artikeln. Seiten: eindeutig unter den Geschwistern. |
| `children(string $parent): array` | 271 | Kinder einer Seite ('' = oberste Ebene) in Menüreihenfolge |
| `kinder_alle(string $parent): array` | 273 | Ebenso, auch die nicht lesbaren. Zum Schreiben und Prüfen. |
| `in_menue_folge(array $pages, string $parent): array` | 275 | Die Seiten unter $parent in Menüreihenfolge |
| `page_path(array $m): string` | 281 | Adresse einer Seite aus den Kurznamen ihrer Elternseiten |
| `e(?string $s): string` | 288 | HTML maskieren |
| `not_found(): never` | 290 | Antwortet mit 404 und beendet |
| `item_url(array $m): string` | 292 | Öffentliche Adresse eines Eintrags |

## core/template.php

Ausgenommen ist nur fertiges HTML: was der Kern als Html liefert oder was die Vorlage mit html(…) kennzeichnet. theme/layouts/     Seitengerüst (standard.php) theme/templates/   je Seitentyp eine Vorlage theme/snippets/    wiederverwendete Teile theme/assets/      CSS, JS, Bilder (öffentlich) theme/theme.php    Einstellungen und Daten des Themes (optional) Was im Theme der Website fehlt, kommt einzeln aus core/theme/.

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `__construct(private string $html)` | 12 | Fertiges, nicht mehr zu maskierendes HTML |
| `__toString(): string` | 14 | Das HTML als Zeichenkette |
| `html(string\|Html\|null $s): Html` | 17 | Kennzeichnet eine Zeichenkette als fertiges HTML |
| `out(mixed ...$values): string` | 19 | Maskiert alles außer Html-Objekten; Ziel jeder Kurzausgabe in Vorlagen |
| `theme_file(string $rel): ?string` | 26 | Datei aus dem Theme der Website, sonst aus einem andockenden Modul, aus core/theme oder theme/ eines anderen Moduls |
| `theme(): array` | 35 | Einstellungen aus theme/theme.php |
| `template_compile(string $src, string $name): string` | 40 | Aus &lt;?= $x ?> wird &lt;?= out($x) ?>. Zeilennummern bleiben gleich, Fehlermeldungen passen also zur Vorlage. |
| `stream_open(string $path): bool` | 58 | Liest und übersetzt eine Vorlage |
| `stream_read(int $n): string` | 64 | Stream-Schnittstelle: lesen |
| `stream_eof(): bool` | 66 | Stream-Schnittstelle: Ende |
| `stream_stat(): array` | 68 | Stream-Schnittstelle: ohne Angaben |
| `stream_set_option(): bool` | 70 | Stream-Schnittstelle: keine Optionen |
| `template(string $rel, array $data): Html` | 75 | Vorlage mit Daten füllen |
| `snippet(string $name, array $data = []): Html` | 85 | Teil einbinden: &lt;?= snippet('kopf') ?>. Kennt alle Daten der Seite, eigene Werte gehen vor. |
| `layout(string $name): void` | 92 | In einer Vorlage: &lt;?php layout('breit') ?> wählt theme/layouts/breit.php statt standard.php |
| `view(string $name, array $data = []): void` | 95 | Seite ausgeben: Daten ergänzen, Vorlage füllen, in das Layout setzen |
| `theme_page(string $title, string $html): void` | 112 | Für Module, die fertiges HTML liefern |
| `asset(string $file): string` | 115 | Adresse einer Datei aus theme/assets/. Die Änderungszeit verhindert veraltete Fassungen im Browser. |
| `asset_serve(string $path): never` | 121 | Für Dateien aus core/theme/assets/. Eigene liefert der Webserver direkt aus. |

## core/admin.js

Grundlage jeder Backend-Seite: Senden, Menüs, Auswahllisten, Ziehen, Seitenbaum, Artikelliste. Den Editor bilden felder.js, dateien.js, schreiben.js und editor.js; geladen wird in der Reihenfolge aus app.php.

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `send(url, options)` | 11 | POST an das Backend mit CSRF-Kopf |
| `wach()` | 24 | Fragt nach, ob die Anmeldung noch gilt, und holt den aktuellen Schlüssel |
| `el(tag, props = {}, ...kids)` | 32 | DOM-Element erzeugen |
| `button(label, title, fn)` | 38 | Schaltfläche erzeugen |
| `sortable(root, { item, handle, where, drop })` | 41 | Ziehen mit Maus und Finger. where(ziel, x, y) liefert 'before' \| 'after' \| 'inside'. |
| `auswahl(select)` | 86 | Eigene Auswahllisten statt der Listen des Betriebssystems. Das &lt;select> bleibt für Wert und Formular erhalten. |
| `pick(value)` | 106 | Auswahl übernehmen (Auswahlfeld bzw. angeklicktes Bild) |
| `filtern(suche)` | 131 | Artikelliste: filtert beim Tippen und Auswählen, ohne die Seite neu zu laden |
| `laden(query)` | 135 | Trefferliste nachladen, ohne die Seite zu wechseln |
| `entry(label, fn, extra = '')` | 174 | Menüeintrag |
| `wahl(label, an, fn)` | 182 | Menüeintrag, der die geltende Wahl mit einem Haken zeigt |
| `mitSymbol(symbol, label, fn)` | 184 | Menüeintrag mit vorangestelltem Symbol |
| `aufklappen(e, ...teile)` | 186 | Menü an einem Knopf öffnen |

## core/dateien.js

Bilder und Dateien eines Eintrags: Liste, Bilddialog mit Fokuspunkt, Verkleinern und Hochladen. Kennt ed.item, ed.holder, ed.msg, ed.geaendert, ed.src, ed.karten und setzt über ed.text in den Text ein.

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `dateien(ed)` | 4 | Bilder und Dateien eines Eintrags: Liste, Bilddialog mit Fokuspunkt, Verkleinern und Hochladen. Kennt ed.item, ed.holder, ed.msg, ed.geaendert, ed.src, ed.karten und setzt über ed.text in den Text ein. |
| `reorder(from, to)` | 11 | Galeriebild verschieben |
| `ohne(daten, file)` | 19 | Nimmt eine entfernte Datei aus allen Auswahlen |
| `verwendet(file)` | 28 | Alle Blöcke, die eine Datei verwenden, sowie Bilder im Text |
| `austragen(file)` | 40 | Datei aus allen Blöcken und Texten nehmen |
| `removeImage(b)` | 47 | Bild aus der Liste, den Blöcken und dem Text entfernen |
| `removeDatei(d)` | 55 | Andere Datei löschen (sie wandert beim Speichern in den Papierkorb) |
| `draw()` | 65 | Dateiliste neu zeichnen, samt den Auswahlen in den Blöcken |
| `detail(b)` | 93 | Bilddialog mit Fokuspunkt und Unterschrift |
| `shrink(file)` | 160 | Nur sehr große Fotos im Browser verkleinern (Qualität geht vor); alles andere geht unverändert an den Server |
| `senden(blob, name, fortschritt)` | 176 | Eine Datei senden. Was nicht in eine Anfrage passt, geht in Stücken; bei Störungen wird dort weitergemacht. |
| `upload(files, at = null)` | 204 | Dateien nacheinander hochladen |

## core/editor.js

Der Editor eines Eintrags: Blöcke, Speichern und das Zusammenspiel mit schreiben.js und dateien.js

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `editor()` | 3 | Der Editor eines Eintrags: Blöcke, Speichern und das Zusammenspiel mit schreiben.js und dateien.js |
| `save(status)` | 37 | Eintrag als Entwurf oder online speichern |
| `karte({ bloecke: innen, ...daten })` | 81 | Karte eines Blocks mit Kopfzeile und den Feldern ihrer Art |
| `einfuegen(e, ebene, setzen, breite = '')` | 107 | Auswahl neuer Blöcke. setzen(karten) fügt sie ein, breite gilt neben einem schmaleren Block. |
| `dazu(ebene)` | 123 | Knopf am Ende einer Ebene; auf der Seite kommt Neues vor die Seitengalerie |
| `luecken(ebene)` | 130 | Freien Platz am Ende jeder Reihe mit einem ＋ füllen; ein Block, der dort entsteht, bekommt gleich die passende Breite |
| `beobachten(ebene)` | 150 | Lücken nach jedem Einfügen, Verschieben und Entfernen in einer Ebene neu bestimmen |
| `packen(k)` | 155 | Block in einen neuen Abschnitt setzen, der seine Breite übernimmt |
| `herausloesen(tab)` | 160 | Tabelle aus dem Text lösen: Der Text danach bekommt einen eigenen Block |
| `tabelleNach(k)` | 173 | Leere Tabelle als Block unter die Karte k setzen |
| `blockmenue(k)` | 178 | Menü eines Blocks |

## core/felder.js

Felder eines Seitentyps (core/felder.php). Die Werte stehen in item.felder und gehen beim Speichern mit.

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `feld(name, d, werte, geaendert, item)` | 3 | Felder eines Seitentyps (core/felder.php). Die Werte stehen in item.felder und gehen beim Speichern mit. |
| `dateiwahl(name, d, werte, geaendert, item)` | 22 | Vorhandene Dateien der Seite wählen oder direkt hier hochladen; sie stehen dann auch in der Dateiliste |
| `felderZeichnen(item, geaendert)` | 58 | Alle Felder des Seitentyps unter dem Editor aufbauen |
| `feldOderListe(name, d, ziel, geaendert, item)` | 62 | Ein Einzelfeld oder eine Liste von Einträgen |

## core/links.js

Dialog zum Setzen eines Links: Seiten und Artikel nach Titel finden oder eine Adresse nach außen eingeben.

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `adresse(t)` | 9 | Adresse nach außen oder auf der eigenen Website, sonst null |
| `ende(antwort)` | 15 | Antwort merken und schließen |
| `markiere(n)` | 21 | Treffer n hervorheben, am Ende wieder vorn |
| `suche()` | 28 | Treffer zur Eingabe zeigen |
| `bauen()` | 45 | Dialog beim ersten Aufruf anlegen |

## core/schreiben.js

Schreiben im Editor: Textfelder, Verlauf, Formate, Tabellen, Quelltext und Rechtsklick. Kennt ed.item, ed.form, ed.holder, ed.geaendert, ed.src und ruft für Blöcke ed.herausloesen und ed.tabelleNach.

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `schreiben(ed)` | 4 | Schreiben im Editor: Textfelder, Verlauf, Formate, Tabellen, Quelltext und Rechtsklick. Kennt ed.item, ed.form, ed.holder, ed.geaendert, ed.src und ruft für Blöcke ed.herausloesen und ed.tabelleNach. |
| `state()` | 39 | Aktive Formate markieren und die Kontextleisten zeigen |
| `place(bar, target)` | 56 | Kontextleiste an Tabelle oder Bild setzen |
| `aktiv(k, n = k?.text)` | 75 | Den Block hervorheben und ihm die Werkzeuge in den Kopf setzen; n ist das Textfeld, in dem geschrieben wird |
| `parken()` | 99 | Werkzeuge aus dem Block nehmen, etwa bevor er verschwindet |
| `textfeld(html, ablegen, tabelle = false)` | 106 | Ein neues Textfeld mit allem, was zum Schreiben gehört. Im Tabellenblock steht darin genau eine Tabelle. |
| `restore()` | 151 | Gemerkte Textmarkierung wiederherstellen |
| `closest(selector)` | 160 | Nächstes passendes Element um die Schreibmarke |
| `blocks()` | 167 | Von der Markierung berührte Absätze |
| `span(cls)` | 171 | Klasse auf den markierten Text legen oder wieder wegnehmen |
| `zerlegen(t)` | 187 | Zellen aus Excel, Numbers oder einer Website: Spalten durch Tabulator, Zeilen durch Umbruch, Sonderfälle in "…" |
| `fuellen(z, t)` | 200 | Eingefügte Zellen ab der Zelle z eintragen, die Tabelle wächst bei Bedarf |
| `schreibeIn(n)` | 208 | Schreibmarke in ein Textfeld setzen, bei einer Tabelle in die erste Zelle |
| `table(cmd)` | 214 | Tabellenbefehle: Zeilen, Spalten, Kopfzeile |
| `pick(img)` | 240 | Auswahl übernehmen (Auswahlfeld bzw. angeklicktes Bild) |
| `command(cmd)` | 247 | Befehl der Werkzeugleiste ausführen |
| `verlinke(klammern = null)` | 274 | Link setzen, ändern oder entfernen. klammern: die getippten „[[“, die der Link ersetzt. |
| `klammern()` | 295 | „[[“ direkt vor der Schreibmarke: Bereich der beiden Klammern, sonst null |
| `toggleSource()` | 311 | Zwischen Text und HTML-Quelltext wechseln |
| `fill(img)` | 320 | Rechtsklick-Menü füllen |
| `rechtsklick(n, e)` | 346 | Rechtsklick in einem Textfeld |
| `toText(file, r)` | 364 | Galeriebild in den Text setzen |
| `linkFile(file, label, at)` | 377 | Datei als Link an eine Stelle im Text setzen |
| `stelle(x, y)` | 390 | Stelle im Text unter einem Punkt des Fensters |

## modules/archiv/module.php

Modul "Archiv": /artikel/, /artikel/JJJJ/ und /artikel/JJJJ/M/, je mit ?seite=2

Keine eigenen Funktionen: siehe Kopfkommentar und [architektur.md](architektur.md).

## modules/kalender/kalender.php

Kalenderdatei nach RFC 5545.

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `kalender_host(): string` | 3 | Kalenderdatei nach RFC 5545. |
| `kalender_url(string $schema = 'webcal'): string` | 5 | Adresse zum Abonnieren: webcal:// öffnet die Kalender-App, https:// dient zum Einfügen von Hand |
| `kalender_text(string $s): string` | 7 | Sonderzeichen maskieren |
| `kalender_zeile(string $z): string` | 9 | Zeilen auf 75 Byte umbrechen, ohne Umlaute zu zerteilen |
| `kalender_termin(array $t, string $host): array` | 15 | Mit Uhrzeit (HH:MM) zwei Stunden ab Beginn, ohne wird es ein ganztägiger Termin |
| `kalender_ics(array $termine, string $name, string $host): string` | 28 | Die ganze Datei |

## modules/kalender/module.php

Modul "Kalender": /termine.ics zum Abonnieren. Die Termine liefert das Theme: theme()['termine'] ist eine Funktion, die je Termin titel, datum (JJJJ-MM-TT), zeit (HH:MM), ort und hinweis zurückgibt.

Keine eigenen Funktionen: siehe Kopfkommentar und [architektur.md](architektur.md).

## modules/statistik/admin.php

Keine eigenen Funktionen: siehe Kopfkommentar und [architektur.md](architektur.md).

## modules/statistik/module.php

Modul "Statistik": zählt Aufrufe und Besucher öffentlicher Seiten. Ohne Cookies, IP-Adressen werden nicht gespeichert. In config.php als erstes Modul eintragen.

Keine eigenen Funktionen: siehe Kopfkommentar und [architektur.md](architektur.md).

## modules/statistik/statistik.php

Zählt einen Seitenaufruf nach Ausgabe der Seite

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `statistik_zaehlen(string $path): void` | 3 | Zählt einen Seitenaufruf nach Ausgabe der Seite |
| `statistik_tage(int $tage): array` | 37 | Tageswerte der letzten $tage Tage, älteste zuerst, Lücken mit Nullen |
| `statistik_diagramm(array $werte): string` | 47 | Säulendiagramm als SVG: $werte = [Beschriftung => [Aufrufe, Besucher]] |

## modules/suche/module.php

Modul "Suche": /suche?q=…&s=2 In config.php vor anderen Modulen eintragen, damit suche_formular() auch auf deren Seiten verfügbar ist.

Keine eigenen Funktionen: siehe Kopfkommentar und [architektur.md](architektur.md).

## modules/suche/suche.php

Volltextsuche für Besucher. Schnittstelle fürs Theme: suche() liefert Daten, suche_formular() das Formular.  data/suche-index.php: je veröffentlichtem Eintrag eine Zeile "id TAB Stand TAB Titel TAB Text" (normalisiert). data/suche.stand:     "ok" = Index aktuell. index_save() im Kern löscht die Datei bei jedem Speichern, Löschen und Neuaufbau; die nächste Suche gleicht dann nur die geänderten Einträge ab.

| Funktion | Zeile | Aufgabe |
|---|---:|---|
| `suche_norm(string $s): string` | 9 | Klein, Umlaute ausgeschrieben, ohne Akzente und Satzzeichen: " wort wort " |
| `suche_text(string $html): string` | 17 | HTML aus dem Editor zu reinem Text |
| `suche_inhalt(string $datei): string` | 25 | Text samt den Werten der Seitentyp-Felder |
| `suche_datei(array $m): string` | 30 | Pfad der Textdatei zu einem Eintrag des Index |
| `suche_sichtbar(): array` | 33 | Was Besucher sehen dürfen: online, bei Seiten auch alle übergeordneten |
| `suche_index(): string` | 43 | Liefert den Pfad der aktuellen Indexdatei, gleicht sie bei Bedarf ab |
| `suche_woerter(string $q): array` | 73 | Suchwörter (normalisiert). Kurze Wörter zählen nur am Wortanfang, einzelne Buchstaben gar nicht. |
| `suche_nadel(string $w): string` | 78 | Kurze Wörter nur am Wortanfang suchen |
| `suche_punkte(string $titel, string $text, array $woerter): int` | 81 | Punkte je Eintrag; 0 = nicht alle Wörter gefunden |
| `suche_muster(array $woerter): string` | 97 | Muster, das im Originaltext dieselben Stellen findet wie die normalisierte Suche |
| `suche_markiert(string $text, string $muster): string` | 108 | Escapt und markiert in einem Schritt: ungerade Teile sind die Treffer |
| `suche_ausschnitt(string $text, string $muster, int $laenge = 220): string` | 115 | Ausschnitt um die Stelle mit den meisten verschiedenen Suchwörtern |
| `suche(string $q, int $seite = 1, int $je = 10): array` | 134 | Die Suche. Alle *_html-Felder sind fertig escapt, alle anderen Felder sind Rohtext. |
| `suche_formular(string $q = ''): string` | 167 | Suchformular als HTML |
| `suche_html(array $r): string` | 174 | Standarddarstellung. Ein Theme ersetzt sie durch eine eigene Funktion theme_suche(array $r). |
