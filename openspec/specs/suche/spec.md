# suche Specification

## Purpose
Volltextsuche für Besucher über alle veröffentlichten Inhalte (Modul suche).

## Requirements

### Requirement: Nur Sichtbares finden
Das System MUST ausschließlich veröffentlichte Einträge mit veröffentlichten Elternseiten anzeigen.

#### Scenario: Offline genommen
- **WHEN** ein Artikel offline genommen wurde
- **THEN** taucht er in den Treffern nicht mehr auf

### Requirement: Umlaute und Wortanfänge
Das System MUST Umlaute und ihre Umschreibung gleich behandeln.

#### Scenario: Ohne Umlaut suchen
- **WHEN** nach "foerderer" gesucht wird
- **THEN** wird "Förderer" gefunden
