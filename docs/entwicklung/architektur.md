# Architektur

## Überblick

AchterCMS ist eine PHP-Anwendung ohne Datenbank, ohne Composer und ohne Build-Schritt. Eine `index.php` je Website setzt die Konstante `SITE` und bindet `core/app.php` ein.

```mermaid
flowchart LR
    B[Browser] --> I[index.php der Website]
    I --> A[core/app.php]
    A -->|theme/, logo| D[Datei ausliefern]
    A --> Z[Zugangsprüfung der Module]
    Z -->|media/| D
    Z -->|admin/...| AD[core/admin.php]
    Z -->|sonst| F[core/frontend.php]
    F --> M[modules/*/module.php]
    F --> T[core/template.php]
    T --> TH[theme/ der Website, ersatzweise core/theme/]
    AD --> S[core/store.php]
    F --> S
    M --> S
    S --> C[(content/)]
    S --> DA[(data/)]
```

## Ordner einer Website

| Ordner oder Datei | Inhalt | Beim Update |
|---|---|---|
| `index.php`, `.htaccess`, `favicon.ico` | Einstieg und Umschreibregeln | bleibt |
| `config.php` | Name der Website, Liste der Module | bleibt |
| `core/`, `modules/` | Programm | **wird ersetzt** |
| `theme/` | Aussehen der Website | bleibt |
| `content/` | Seiten und Artikel samt Bildern | bleibt |
| `data/` | Konten, Index, Zwischenspeicher, Moduldaten | bleibt |

## Bausteine im Kern

| Datei | Aufgabe |
|---|---|
| `app.php` | Adresse auswerten und verteilen |
| `store.php` | Lesen, Schreiben, Index, Adressen |
| `auth.php` | Konten, Sitzung, CSRF, Sperre |
| `andocken.php` | Andockstellen für Module, Rechteprüfung `darf()` |
| `admin.php` | Backend: Seitengerüst, Verteiler, Helfer, Artikelliste |
| `admin-baum.php` | Seitenbaum, neue Seiten, Verschieben |
| `admin-editor.php` | Editorseite, Werkzeugleiste, Speichern, Hochladen |
| `admin-konten.php` | Einrichtung, Konten, Einstellungen, Logo |
| `admin.css` | Stile des Backends, nach Bauteilen geordnet |
| `admin.js` | Grundlage jeder Backend-Seite: Senden, Menü, Auswahllisten, Ziehen, Seitenbaum |
| `editor.js` | Editor: Blöcke, Speichern, Start |
| `schreiben.js` | Textfelder, Verlauf, Formate, Tabellen, Quelltext, Rechtsklick |
| `dateien.js` | Bilder und Dateien eines Eintrags, Bilddialog, Hochladen |
| `links.js` | Dialog zum Setzen eines Links, Ziele aus `admin/ziele` |
| `felder.js` | Felder der Seitentypen |
| `liste.php` | Gemeinsame Tabelle für Listen im Backend |
| `html.php` | Erlaubnisliste für Editor-HTML |
| `media.php` | Upload, Größen, Zuschnitte, geschützte Auslieferung |
| `frontend.php` | Öffentliche Adressen und Helfer für Vorlagen |
| `template.php` | Vorlagen mit automatischem Maskieren |

Die Skripte des Backends sind einfache Dateien ohne Module. `app.php` nennt sie in `BACKEND_DATEIEN`, in dieser Reihenfolge lädt sie jede Backend-Seite; ein neues Skript muss dort eingetragen werden. Die drei Teile des Editors teilen sich das Objekt `ed`, das `editor.js` anlegt: Was ein Teil anderen anbietet, steht in seinem `return`, alles andere bleibt innen.

Beim Speichern prüft `eintrag_uebernehmen()` die Eingaben und gibt den geänderten Eintrag oder eine Meldung zurück. `admin_save()` kümmert sich um Sperre, Fassung und Schreiben.

`core/` immer vollständig hochladen: `app.php` bindet alle PHP-Dateien ein, fehlt eine, antwortet die ganze Website mit einem Fehler.

## Datenablage

```text
content/
  1_unser-verein/seite.txt          Zahl = Platz im Menü
    2_vorstand/seite.txt            Unterseite
  artikel/2026/20261020_titel/      artikel.txt, foto.jpg, foto.jpg.txt
  _drafts/  _trash/                 Entwürfe und Papierkorb
data/
  users.php, roles.json             Konten und Rechte
  content-index-v4.json             Index, jederzeit neu aufbaubar
  cache/                            verkleinerte Bilder
  suche-index.php, suche.stand      Modul Suche
  statistik/                        heute.json, JJJJ-MM.json
  throttle.json, .lock              Anmeldesperre, Schreibsperre
```

Eine Textdatei besteht aus Feldern `Name: Wert`, getrennt durch eine Zeile `----`. Geschrieben wird atomar (Zwischendatei, dann umbenennen), gleichzeitige Änderungen laufen über die Sperre `locked()`.

Seitentypen legen ihre Werte als JSON im Feld `Felder` ab. Blöcke stehen als JSON im Feld `Bloecke`; `Text` enthält dann die Texte aller Blöcke hintereinander (Anriss, Suche). Besteht ein Eintrag nur aus Text und Seitengalerie, gibt es kein Feld `Bloecke`. Dateien liegen im Ordner des Eintrags, ihr Name in `<datei>.txt`.

**Index:** Listen und Menüs lesen nur `content-index-v4.json`. Ordner, die von Hand angelegt werden, erscheinen erst nach "Index neu aufbauen". Ändert sich das Format, wird die Versionszahl im Dateinamen erhöht.

## Schnittstelle für Themes

- `theme/layouts/`, `theme/templates/`, `theme/snippets/`, `theme/assets/`, `theme/theme.php`
- Jede fehlende Datei kommt einzeln aus `core/theme/`, sonst aus `theme/` eines aktiven Moduls. Module mit `andocken.php` stehen zwischen Website und `core/theme/` und dürfen Vorlagen des Kerns ersetzen.
- `<?= $wert ?>` maskiert immer. Fertiges HTML wird mit `html()` gekennzeichnet. `echo` und `print` sind verboten.
- `theme()['daten'][<Vorlage>]` ergänzt Daten für eine Vorlage, `'*'` für alle.
- Die Zeile `Template: name` in `seite.txt` wählt `templates/name.php`.

Näheres: [Themes](../themes.html).

### Seitentypen mit Feldern

```php
// theme.php
'seitentypen' => [
    'termine' => ['titel' => 'Termine', 'felder' => [
        'termine' => ['typ' => 'liste', 'label' => 'Termine', 'felder' => [
            'titel' => ['typ' => 'text', 'pflicht' => true], 'datum' => 'datum', 'zeit' => 'zeit',
        ]],
    ]],
],
```

Feldtypen: `text`, `mehrzeilig`, `zahl`, `datum`, `zeit`, `auswahl` (mit `optionen`), `haken`, `link`, `email`, `bild` (ein Bild der Seite), `liste` (nicht verschachtelbar). Weitere Angaben: `label`, `pflicht`. Die Vorlage liest Werte mit `$page['felder']['name']`, Listen mit `eintraege($page, 'name')`. Weitere Feldtypen: `bilder`, `datei`, `dateien`, `html`. Beim Wechsel des Seitentyps bleiben vorhandene Werte gespeichert.

### Vererbung und Blöcke

`seite` ist der Basistyp, `artikel` und eigene Typen erben von ihm (`erbt` nennt einen anderen Elterntyp). Was ein Theme bei `seite` einträgt, gilt überall. Eingebaute Blockarten (`core/bloecke.php`): `text`, `bild`, `bildtext`, `tabelle`, `galerie`, `video`, `downloads`, `liste`, `abschnitt`, `seitengalerie`. Eine eigene Art ist eine Feldbeschreibung plus die Vorlage `snippets/block-<art>.php`:

```php
'seitentypen' => ['seite' => ['bloecke' => [
    'zitat' => ['titel' => 'Zitat', 'felder' => ['text' => 'mehrzeilig', 'von' => 'text']],
]]],
```

Die Vorlage erhält `$block`, `$page`, `$bilder`, `$dateien` und bei Textfeldern `$html`. Bei Seiten mit Blöcken bleibt `snippet('galerie')` in der Vorlage leer, weil die Blöcke die Bilder setzen. `assets/bloecke.css` liefert die Grundgestaltung.

Zweidimensionale Layouts brauchen nur zwei Angaben im JSON: `breite` (`1/4`, `1/3`, `1/2`, `2/3`, `3/4`; ohne Angabe volle Breite) und, bei Arten mit `'innen' => true`, `bloecke` mit den enthaltenen Blöcken. Aufeinanderfolgende Blöcke mit Breite umschließt der Kern mit `.raster > div > .breite-1-2`; ab 30rem verfügbarem Platz stehen sie nebeneinander. Die Vorlage einer Art mit `innen` erhält den fertigen Inhalt als `$inhalt`.

## Schnittstelle für Module

```php
// modules/<name>/module.php
return function (string $path): bool {
    if ($path !== 'meine-adresse') return false;   // nicht zuständig
    theme_page('Titel', '<p>Inhalt</p>');
    return true;
};

// modules/<name>/admin.php (optional)
return ['titel' => 'Name', 'darf' => fn(array $u) => true,
        'seite' => function (array $u, string $arg, bool $post): never { /* admin_page(...) */ }];
```

Ein Modul liegt in `modules/` neben dem Kern oder in `modules/` der Website (diese gehen vor). Es kann eigene Vorlagen in `theme/` mitbringen. Es wird in `config.php` unter `modules` eingetragen. Die Reihenfolge zählt: `statistik` steht als erstes, `suche` vor Modulen, deren Seiten das Suchfeld zeigen. Das CSRF-Token prüft der Kern bei jedem POST im Backend.

### Andockstellen

Mit `modules/<name>/andocken.php` erweitert ein Modul den Kern, ohne dass dieser es kennt. Die Datei gibt ein Array zurück, jeder Schlüssel ist freiwillig; unbekannte Schlüssel sind ein Fehler. `module.php` ist für ein solches Modul nicht nötig.

| Schlüssel | Wert | Zweck |
|---|---|---|
| `zugang` | `fn(string $path): void` | jeden Aufruf vor Seiten, Modulseiten und Dateien prüfen; zum Abweisen umleiten oder beenden. `theme/`, `logo` und die Dateien des Backends sind ausgenommen |
| `konto` | `fn(): ?array` | angemeldete Person: `name`, `anzeige`, `role`. Ohne `role` hat sie keine Rechte, `admin` darf alles |
| `darf` | `fn(?array $u, string $was, array $meta): ?bool` | `lesen`, `bearbeiten`, `anlegen`, `verschieben`, `loeschen`: erlauben, ablehnen oder mit `null` dem Kern überlassen |
| `seitentypen` | Array wie im Theme | Felder und Blockarten; bei gleichem Namen geht das Theme vor |
| `eigenschaften` | `['zeigen' => fn($u, $item): string, 'pruefen' => fn($u, $alt, $eingabe, $neu): array\|string]` | eigener Bereich im Editor. Benannte Eingaben gehen beim Speichern mit (Namen mit `[]` als Liste); `pruefen` gibt die Werte oder eine Meldung zurück |
| `geaendert` | `fn(string $was, ?array $alt, ?array $neu): void` | nach `gespeichert`, `verschoben`, `wiederhergestellt`, `geloescht`; `$alt` und `$neu` enthalten die Adresse in `url` |
| `dashboard` | `fn($u): ?array` mit `titel` und `html` | Startseite des Backends statt Artikelliste oder Seitenübersicht. Das erste Modul, das nicht `null` liefert, gilt. `html` maskiert das Modul selbst, Skripte über `backend` |
| `backend` | Dateinamen | `.js` und `.css` aus dem Modulordner, geladen nach denen des Kerns. Den offenen Editor erreichen sie über `form.editor` (`item`, `geaendert`, `holder`, `item.hochladen`) |

**Rechte.** `darf()` im Kern ist die einzige Stelle. Lehnt ein Modul ab, gilt das, auch für Admins. Lesen gilt nur, wenn auch alle übergeordneten Seiten lesbar sind, alle anderen Rechte setzen Lesen voraus. Sagt kein Modul etwas, gilt die Regel des Kerns; Konten aus Modulen dürfen nach ihr nur lesen.

**Listen.** `items()` und `children()` liefern nur, was die angemeldete Person lesen darf, und sind für alle Ausgaben. `alle()` und `kinder_alle()` liefern alles und sind nur zum Schreiben und Prüfen da. `visible()` fragt allein nach veröffentlicht oder Entwurf. Ein Modul, das Inhalte in eine Datei für alle schreibt (wie die Suche), sammelt mit `alle()` und filtert beim Ausgeben mit `lesbar()`.

**Eigenschaften** stehen als JSON im Feld `Eigenschaften`, je Modul ein Abschnitt, und im Index; `darf()` liest sie aus `$meta['eigenschaften'][<modul>]`. Fehlt das Modul, bleiben sie stehen. Fassungen halten sie nicht fest. Ist das Feld unlesbar, sieht die Seite nur noch ein Admin.

**Konten aus Modulen** heißen intern `modulname:name` und treffen so nie ein lokales Konto; die lokale Anmeldung geht vor. Meldet ein Modul jemanden an, ruft es `session_boot()` und `session_regenerate_id(true)` auf. Verwaltungsseiten anderer Module sehen solche Konten nur, wenn diese `'fremdkonten' => true` angeben.

**Im Fehlerfall zu.** Fehlt ein eingetragenes Modul oder scheitern `zugang`, `konto` oder `darf`, antwortet die Website mit einem Fehler. Ein Fehler in `geaendert` wird nur protokolliert. Regelt ein Modul Zugang oder Rechte, sind Seiten und Dateien als privat und nicht speicherbar gekennzeichnet.

## Sicherheit

| Risiko | Maßnahme |
|---|---|
| Skripte in Inhalten | Erlaubnisliste in `html.php`, automatisches Maskieren, Content-Security-Policy |
| Fremde Formularaufrufe | CSRF-Token im Backend, Cookie `SameSite=Lax` |
| Passwörter erraten | Hash mit `password_hash`, Sperre nach Fehlversuchen |
| Übernahme beim ersten Aufruf | Ersteinrichtung nur vom eigenen Rechner |
| Schadhafte Uploads | Bilder werden neu kodiert, sonst nur PDF |
| Direkter Dateizugriff | `data/`, `core/`, `content/`, `modules/` gesperrt |
| Entwürfe einsehen | Medien von Entwürfen nur für Berechtigte |
| Gesperrte Seiten einsehen | `items()` filtert nach `darf()`, direkter Aufruf wie eine unbekannte Adresse |


## Grenzen

- Ausgelegt für einige Websites mit wenigen Redakteuren, nicht für große Last.
- Die Suche liest eine Indexdatei der Reihe nach.
- Der Server braucht PHP mit GD und DOM, für Dateirechte siehe [Installation](../installation.html).
