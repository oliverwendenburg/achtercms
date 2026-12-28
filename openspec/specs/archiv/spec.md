# archiv Specification

## Purpose
Artikelübersicht nach Jahr und Monat (Modul archiv).

## Requirements

### Requirement: Filtern und Blättern
Das System MUST Artikel unter /artikel/JJJJ/M/ nach Zeitraum filtern und seitenweise zeigen.

#### Scenario: Jahr wählen
- **WHEN** /artikel/2025/ aufgerufen wird
- **THEN** erscheinen nur Artikel aus 2025
