# anmeldung-backend Specification

## Purpose
Konten, Rollen und der geschützte Zugang zum Backend unter /admin.

## Requirements

### Requirement: Anmeldung mit E-Mail und Passwort
Das System MUST Passwörter nur als Hash speichern und Änderungen nur mit gültigem CSRF-Schlüssel annehmen.

#### Scenario: Falsches Passwort
- **WHEN** jemand ein falsches Passwort eingibt
- **THEN** erscheint eine Meldung, die nicht verrät, ob das Konto existiert

### Requirement: Erzwungener Passwortwechsel
Das System MUST ein Konto, für das ein Wechsel aussteht, nach der Anmeldung nur das Formular für ein neues Passwort sehen lassen. Übernommene Prüfwerte alter Systeme MUST beim ersten Anmelden einen Wechsel auslösen.

#### Scenario: Erste Anmeldung mit altem Passwort
- **WHEN** sich ein übernommenes Konto mit seinem alten Passwort anmeldet
- **THEN** erscheint nur das Formular für ein neues Passwort, bis eines gespeichert ist

#### Scenario: Altes Passwort erneut gewählt
- **WHEN** als neues Passwort das bisherige eingegeben wird
- **THEN** wird es abgelehnt

### Requirement: Sperre nach Fehlversuchen
Das System MUST Anmeldungen nach 8 Fehlversuchen je Adresse und Konto oder 30 je Adresse für 15 Minuten sperren.

#### Scenario: Neunter Versuch
- **WHEN** nach 8 Fehlversuchen erneut angemeldet wird
- **THEN** wird auch das richtige Passwort abgelehnt

### Requirement: Ersteinrichtung nur lokal
Das System MUST das erste Admin-Konto nur bei Zugriff vom eigenen Rechner anlegen lassen.

#### Scenario: Erster Aufruf auf dem Server
- **WHEN** noch kein Konto existiert und /admin von außen aufgerufen wird
- **THEN** erscheint nur ein Hinweis

### Requirement: Rollen
Das System MUST zwischen Admin und Redakteur unterscheiden; Benutzer und Einstellungen sind Admins vorbehalten.

#### Scenario: Redakteur nur eigene Artikel
- **WHEN** die Rechte auf "nur eigene" stehen und ein Redakteur einen fremden Artikel öffnet
- **THEN** antwortet das System mit 403

### Requirement: Sitzung beim Schreiben
Das System SHALL die Sitzung offen halten, solange ein Editor geöffnet ist, und nach neuer Anmeldung das Speichern ohne Neuladen erlauben.

#### Scenario: Abgemeldet während des Schreibens
- **WHEN** die Sitzung abgelaufen ist und man sich in einem zweiten Tab neu anmeldet
- **THEN** lässt sich im ersten Tab speichern, der Text ist noch da
