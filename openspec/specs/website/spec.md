# website Specification

## Purpose
Öffentliche Ausgabe der Inhalte über austauschbare Themes je Website.

## Requirements

### Requirement: Theme je Website
Das System MUST fehlende Vorlagen und Dateien einzeln aus core/theme ergänzen.

#### Scenario: Theme ohne Fehlerseite
- **WHEN** eine unbekannte Adresse aufgerufen wird
- **THEN** erscheint die Vorlage fehler aus core/theme

### Requirement: Automatisches Maskieren
Das System MUST jede Kurzausgabe in Vorlagen maskieren, außer sie ist als HTML gekennzeichnet, und echo sowie print ablehnen.

#### Scenario: Sonderzeichen im Titel
- **WHEN** ein Titel spitze Klammern enthält
- **THEN** erscheinen sie als Text

### Requirement: Betrieb im Unterordner
Das System MUST Seitenlinks, Bilder und Dateien auch dann richtig auflösen, wenn die Website in einem Unterordner liegt.

#### Scenario: Textlink /kontakt/
- **WHEN** die Website unter /verein/ liegt
- **THEN** zeigt der Link auf /verein/kontakt/

### Requirement: Geschützte Ordner
Das System MUST data/, core/, content/ und modules/ vor direktem Zugriff sperren.

#### Scenario: Konten abrufen
- **WHEN** /data/users.php aufgerufen wird
- **THEN** antwortet der Server mit 403
