# fassungen Specification

## Purpose
Versehentlich überschriebene Texte lassen sich ohne Serverzugriff ansehen und zurückholen.

## Requirements

### Requirement: Frühere Stände aufheben
Das System SHALL beim geänderten Speichern den bisherigen Stand aufheben, höchstens 30 je Eintrag.

#### Scenario: Text überschrieben
- **WHEN** ein Eintrag geändert gespeichert wird
- **THEN** steht der vorige Stand unter „Frühere Fassungen“

### Requirement: Wiederherstellen
Das System SHALL eine Fassung samt inzwischen entfernter Dateien wiederherstellen und den ersetzten Stand ebenfalls aufheben.

#### Scenario: Datei gelöscht
- **WHEN** eine Fassung wiederhergestellt wird, deren Datei entfernt wurde
- **THEN** ist die Datei wieder in der Dateiliste
