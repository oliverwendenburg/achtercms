# Architektur

## Überblick

AchterCMS ist eine PHP-Anwendung ohne Datenbank, ohne Composer und ohne Build-Schritt. Eine `index.php` je Website setzt die Konstante `SITE` und bindet `core/app.php` ein.

```mermaid
flowchart LR
    B[Browser] --> I[index.php der Website]
    I --> A[core/app.php]
    A -->|media/, theme/, logo| D[Datei ausliefern]
    A -->|admin/...| AD[core/admin.php]
    A -->|sonst| F[core/frontend.php]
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
| `auth.php` | Konten, Sitzung, CSRF, Sperre, Rechte |
| `admin.php` | Backend: Seitengerüst, Verteiler, Helfer, Artikelliste |
| `admin-baum.php` | Seitenbaum, neue Seiten, Verschieben |
| `admin-editor.php` | Editorseite, Werkzeugleiste, Speichern, Hochladen |
| `admin-konten.php` | Einrichtung, Konten, Einstellungen, Logo |
| `admin.css` | Stile des Backends, nach Bauteilen geordnet |
| `admin.js` | Grundlage jeder Backend-Seite: Senden, Menü, Auswahllisten, Ziehen, Seitenbaum |
| `editor.js` | Editor: Blöcke, Speichern, Start |
| `schreiben.js` | Textfelder, Verlauf, Formate, Tabellen, Quelltext, Rechtsklick |
| `dateien.js` | Bilder und Dateien eines Eintrags, Bilddialog, Hochladen |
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
  content-index-v3.json             Index, jederzeit neu aufbaubar
  cache/                            verkleinerte Bilder
  suche-index.php, suche.stand      Modul Suche
  statistik/                        heute.json, JJJJ-MM.json
  throttle.json, .lock              Anmeldesperre, Schreibsperre
```

Eine Textdatei besteht aus Feldern `Name: Wert`, getrennt durch eine Zeile `----`. Geschrieben wird atomar (Zwischendatei, dann umbenennen), gleichzeitige Änderungen laufen über die Sperre `locked()`.

Seitentypen legen ihre Werte als JSON im Feld `Felder` ab. Blöcke stehen als JSON im Feld `Bloecke`; `Text` enthält dann die Texte aller Blöcke hintereinander (Anriss, Suche). Besteht ein Eintrag nur aus Text und Seitengalerie, gibt es kein Feld `Bloecke`. Dateien liegen im Ordner des Eintrags, ihr Name in `<datei>.txt`.

**Index:** Listen und Menüs lesen nur `content-index-v3.json`. Ordner, die von Hand angelegt werden, erscheinen erst nach "Index neu aufbauen". Ändert sich das Format, wird die Versionszahl im Dateinamen erhöht.

## Schnittstelle für Themes

- `theme/layouts/`, `theme/templates/`, `theme/snippets/`, `theme/assets/`, `theme/theme.php`
- Jede fehlende Datei kommt einzeln aus `core/theme/`, sonst aus `theme/` eines aktiven Moduls.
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


## Grenzen

- Ausgelegt für einige Websites mit wenigen Redakteuren, nicht für große Last.
- Die Suche liest eine Indexdatei der Reihe nach.
- Der Server braucht PHP mit GD und DOM, für Dateirechte siehe [Installation](../installation.html).
