# Design

## Context

`app.php` liefert `media/`, `theme/` und `logo` aus, bevor Module gefragt werden. `user()` kennt nur `data/users.php`, `can_edit()` nur die zwei festen Rollen, `visible()` nur online oder Entwurf. `seitentyp()` liest Seitentypen allein aus dem Theme. Die Skripte des Backends stehen fest in `BACKEND_DATEIEN`.

## Goals / Non-Goals

**Goals:** wenige, klar benannte Andockstellen; Prüfungen an einer Stelle im Kern; kein Aufwand für Websites ohne solche Module.

**Non-Goals:** allgemeines Ereignissystem, Prioritäten zwischen Modulen, Installation von Modulen über das Backend, konkrete Anmelde- oder Rechtemodule.

## Decisions

- **Eine Datei `modules/<name>/andocken.php`** gibt ein Array mit benannten Funktionen zurück, so wie heute `admin.php`. Alternative war ein Ereignissystem mit Anmeldung einzelner Funktionen: flexibler, aber schwerer zu überblicken.

  | Schlüssel | Aufruf | Zweck |
  |---|---|---|
  | `zugang` | `fn(string $path): void` | darf umleiten oder abweisen |
  | `konto` | `fn(): ?array` | `name`, `anzeige`, `role` der angemeldeten Person |
  | `darf` | `fn(?array $u, string $was, array $meta): ?bool` | `lesen`, `bearbeiten`, `anlegen`, `verschieben`, `loeschen` |
  | `seitentypen` | Array wie im Theme | Felder und Blockarten |
  | `eigenschaften` | `zeigen($u, $item)`, `pruefen($u, $alt, $eingabe, $neu)` | Bereich im Editor, Rückgabe Werte oder Meldung |
  | `geaendert` | `fn(string $was, ?array $alt, ?array $neu): void` | nach dem Schreiben |
  | `backend` | Dateinamen | Skripte und Stile des Moduls |

- **Eine Funktion `darf()` im Kern** ersetzt die verstreuten Prüfungen; `can_edit()` und `may_pages()` rufen sie auf. Ablehnung geht vor Erlaubnis, danach gilt die bisherige Regel des Kerns. Ergebnisse werden je Anfrage gemerkt.
- **`visible()` bleibt unabhängig von der Person**, das neue `lesbar()` kommt hinzu. Der Suchindex wird für alle gemeinsam mit `visible()` gebaut. Würde er mit `lesbar()` gebaut, bestimmte die erste suchende Person den Index für alle. Gefiltert wird erst beim Suchen.
- **Konten aus Modulen** tragen intern eine Herkunft (`modulname:konto`), damit gleiche Namen nie auf lokale Konten treffen. Lokale Anmeldung geht vor.
- **Eigenschaften** liegen im Feld `Eigenschaften` der Textdatei, je Modul ein Abschnitt, getrennt von `Felder`. So kann das Speichern normaler Felder sie nicht ändern. Fehlt das Modul, bleiben sie unverändert stehen. Fassungen halten sie nicht fest: Wiederherstellen eines alten Textes darf keine alten Rechte zurückbringen.
- **Eigenschaften stehen ganz im Index**, so muss keine Rechteprüfung Textdateien lesen. Ein eigener Schlüssel, der einzelne Namen auswählt, ist nicht nötig. Das Indexformat bekommt dafür die Versionszahl v4.
- **`geaendert`** läuft innerhalb der Schreibsperre nach dem Index. Fehler darin werden protokolliert und machen das Speichern nicht rückgängig. Zugangs- und Rechteprüfung dagegen beenden den Aufruf bei jedem Fehler.

## Risks / Trade-offs

- [Eine Ausgabe umgeht `lesbar()`] → alle Zugriffe laufen über `items()`-Helfer für Vorlagen; ein Test ruft jede Ausgabeart mit gesperrter Seite auf
- [Themes lesen `items()` direkt] → `items()` liefert im Frontend nur Lesbares, der Kern nutzt intern eine ungefilterte Fassung
- [Große Änderung an gewachsenen Dateien] → Prüfung mit dem Stilvergleich im Browser vor und nach dem Umbau

## Migration Plan

Update wie gewohnt durch Austausch von `core/` und `modules/`. Der Index entsteht beim ersten Aufruf neu. Zurück geht es mit dem alten Stand beider Ordner; `Eigenschaften` bleibt dabei als unbekanntes Feld erhalten.
