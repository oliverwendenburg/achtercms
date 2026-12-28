# seitentypen Specification

## Purpose
Seiten mit festen, vom Theme beschriebenen Feldern pflegen, damit Vorlagen und Module Werte ohne Auslesen des Fließtexts erhalten.

## Requirements

### Requirement: Seitentyp wählen
Das Backend MUST bei Seiten die vom Theme beschriebenen Typen zur Wahl stellen, sofern die Seite keine andere feste Vorlage hat.

#### Scenario: Typ zuweisen
- **WHEN** ein Berechtigter einer Seite den Typ "Termine" gibt und speichert
- **THEN** zeigt der Editor die Felder dieses Typs

### Requirement: Listen pflegen
Das Backend MUST Listeneinträge anlegen, ändern, sortieren und entfernen können und leere Einträge verwerfen.

#### Scenario: Pflichtfeld fehlt
- **WHEN** ein Eintrag mit Titel, aber ohne das Pflichtfeld Datum gespeichert wird
- **THEN** wird die Speicherung mit einer Meldung abgelehnt, die Eintrag und Feld nennt

### Requirement: Werte erhalten und finden
Das System MUST Feldwerte in der Textdatei speichern, beim Typwechsel behalten und in der Suche berücksichtigen.

#### Scenario: Suche
- **WHEN** nach einem Wort gesucht wird, das nur in einem Feld steht
- **THEN** erscheint die Seite als Treffer

### Requirement: Keine stillen Verluste
Das System SHALL ungültige oder zu lange Eingaben melden statt sie zu leeren oder zu kürzen.

#### Scenario: Link ohne https
- **WHEN** jemand www.verein.de in ein Linkfeld schreibt
- **THEN** wird https:// ergänzt
