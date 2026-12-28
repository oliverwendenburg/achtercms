# statistik Specification

## Purpose
Zählt Aufrufe und Besucher im eigenen System (Modul statistik).

## Requirements

### Requirement: Ohne Cookies und ohne IP-Speicherung
Das System MUST Besucher nur über einen täglich neu gesalzenen Prüfwert unterscheiden.

#### Scenario: Zwei Tage
- **WHEN** dieselbe Person an zwei Tagen kommt
- **THEN** zählt sie zweimal und ist nicht verknüpfbar

### Requirement: Redaktion und Maschinen ausgenommen
Das System MUST Angemeldete und erkannte Suchmaschinen nicht zählen und Einladungsschlüssel nicht speichern.

#### Scenario: Einladung öffnen
- **WHEN** ein persönlicher Link aufgerufen wird
- **THEN** steht in der Statistik nur "einladung"
