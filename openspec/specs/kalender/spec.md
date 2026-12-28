# kalender Specification

## Purpose
Termine der Website als Kalender zum Abonnieren bereitstellen (Modul kalender).

## Requirements

### Requirement: Abonnierbare Kalenderdatei
Das System MUST die vom Theme gelieferten Termine unter /termine.ics im Format iCalendar ausgeben.

#### Scenario: Termin mit Uhrzeit
- **WHEN** ein Termin mit Uhrzeit "19:00" und Ort "Foyer" abgerufen wird
- **THEN** beginnt er um 19 Uhr deutscher Zeit und hat als Ort "Foyer"

#### Scenario: Termin ohne Uhrzeit
- **WHEN** ein Termin nur ein Datum hat
- **THEN** ist er ganztägig
