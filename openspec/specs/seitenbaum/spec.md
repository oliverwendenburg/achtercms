# seitenbaum Specification

## Purpose
Seiten im Backend hierarchisch ordnen und in den Menüs verlinken.

## Requirements

### Requirement: Verschieben per Ziehen
Das System MUST Seiten im Baum vor, nach oder unter andere Seiten sowie in Hauptmenü, Fußzeile oder "Nicht verlinkt" verschieben lassen.

#### Scenario: Unter sich selbst
- **WHEN** eine Seite auf ihre eigene Unterseite gezogen wird
- **THEN** wird das abgelehnt

### Requirement: Löschen in zwei Schritten
Das System MUST das Löschen von Seiten, die online sind oder Unterseiten haben, ablehnen.

#### Scenario: Seite online
- **WHEN** eine veröffentlichte Seite gelöscht werden soll
- **THEN** muss sie zuerst offline genommen werden
