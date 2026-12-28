# ablage Specification

## Purpose
Inhalte liegen ohne Datenbank als Ordner und Textdateien in content/.

## Requirements

### Requirement: Ordner je Eintrag
Das System MUST jeden Artikel und jede Seite als eigenen Ordner mit Textdatei und Bildern speichern.

#### Scenario: Artikel veröffentlichen
- **WHEN** ein Artikel mit Datum 2026-10-20 veröffentlicht wird
- **THEN** liegt er unter content/artikel/2026/20261020_kurzname/

### Requirement: Index ist nur Zwischenspeicher
Das System MUST den Index jederzeit vollständig aus content/ neu aufbauen können.

#### Scenario: Ordner von Hand geändert
- **WHEN** ein Admin "Index neu aufbauen" wählt
- **THEN** entsprechen Seitenbaum und Listen wieder den Ordnern

### Requirement: Löschen in den Papierkorb
Das System MUST gelöschte Einträge nach content/_trash verschieben.

#### Scenario: Artikel löschen
- **WHEN** ein Redakteur einen Artikel löscht
- **THEN** ist er öffentlich nicht mehr erreichbar und als Ordner noch vorhanden

### Requirement: Kein Überschreiben fremder Änderungen
Das System MUST das Speichern ablehnen, wenn inzwischen eine neuere Version gespeichert wurde.

#### Scenario: Zwei Redakteure
- **WHEN** B speichert, nachdem A denselben Eintrag gespeichert hat
- **THEN** erhält B eine Meldung und As Stand bleibt erhalten

### Requirement: Fehler zerstören nichts
Das System SHALL bei einem unvollständigen Schreibvorgang die alte Datei behalten und den Fehler melden.

#### Scenario: Speicher voll
- **WHEN** beim Speichern nicht alles geschrieben werden kann
- **THEN** bleibt der alte Text erhalten und das Backend zeigt eine Fehlermeldung

### Requirement: Unbekanntes bleibt erhalten
Das System SHALL von Hand ergänzte Felder, Blöcke unbekannter Art und unlesbare Daten beim Speichern nicht verwerfen.

#### Scenario: Beschädigtes JSON
- **WHEN** das Feld Bloecke nicht lesbar ist und jemand speichern will
- **THEN** wird das Speichern abgelehnt und die Datei bleibt unverändert
