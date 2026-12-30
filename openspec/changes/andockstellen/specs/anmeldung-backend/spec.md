# Spec Delta

## ADDED Requirements

### Requirement: Konten aus einem Modul
Das System MUST eine Person als angemeldet behandeln, die ein aktives Modul bestätigt. Solche Konten MUST ohne ausdrückliche Rechte nichts bearbeiten können. Lokale Konten bleiben daneben nutzbar.

#### Scenario: Fremdes Konto ohne Rechte
- **WHEN** eine über ein Modul angemeldete Person ohne Schreibrechte das Backend aufruft
- **THEN** antwortet das System mit 403

#### Scenario: Gleicher Name
- **WHEN** ein Konto aus einem Modul denselben Namen trägt wie ein lokales Admin-Konto
- **THEN** erhält es dessen Rechte nicht

#### Scenario: Name des Bearbeiters
- **WHEN** eine über ein Modul angemeldete Person speichert
- **THEN** nennen die früheren Fassungen ihren Anzeigenamen
