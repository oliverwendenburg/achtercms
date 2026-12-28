# auslieferung Specification

## Purpose
ZIP-Pakete für neue Websites, den Umzug und spätere Updates.

## Requirements

### Requirement: Feste Dateirechte
Das System MUST Pakete mit Ordnern 755 und Dateien 644 erzeugen, unabhängig von den Rechten auf dem eigenen Rechner.

#### Scenario: Enge lokale Rechte
- **WHEN** die Quelldateien nur für den Besitzer lesbar sind
- **THEN** hat der Inhalt des ZIP trotzdem 644

### Requirement: Update ohne Inhalte
Das Update-Paket MUST ausschließlich core/ und modules/ enthalten.

#### Scenario: Update einspielen
- **WHEN** das Paket über eine laufende Website entpackt wird
- **THEN** bleiben content/, data/, theme/ und config.php unverändert
