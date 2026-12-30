# Spec Delta

## Purpose
Module erweitern AchterCMS über feste Andockstellen, ohne dass der Kern ihre Funktionen kennt oder angepasst werden muss.

## ADDED Requirements

### Requirement: Unverändertes Verhalten ohne Andockstellen
Das System MUST sich ohne Module mit Andockstellen genauso verhalten wie zuvor.

#### Scenario: Bestehende Website
- **WHEN** eine Website nur die Module suche und archiv nutzt
- **THEN** sind Seiten, Menü, Suche, Dateien und Backend unverändert

### Requirement: Zugang zur ganzen Website
Ein Modul MUST jeden Aufruf vor der Ausgabe von Seiten, Modulseiten und Dateien prüfen und umleiten oder abweisen können. Ausgenommen sind nur Dateien des Themes und des Backends sowie das Logo.

#### Scenario: Datei ohne Anmeldung
- **WHEN** ein Modul Anmeldung verlangt und jemand ohne Anmeldung die Adresse eines PDFs aufruft
- **THEN** wird das PDF nicht ausgeliefert

#### Scenario: Seite eines anderen Moduls
- **WHEN** jemand ohne Anmeldung die Suche aufruft
- **THEN** greift die Zugangsprüfung vor dem Suchmodul

### Requirement: Rechte je Eintrag
Ein Modul MUST je Person und Eintrag Lesen, Bearbeiten, Anlegen, Verschieben und Löschen erlauben, ablehnen oder dem Kern überlassen können. Lehnt ein Modul ab, MUST das gelten, auch wenn ein anderes erlaubt.

#### Scenario: Zwei Module uneins
- **WHEN** ein Modul das Lesen erlaubt und ein anderes es ablehnt
- **THEN** ist die Seite nicht lesbar

### Requirement: Nicht Lesbares bleibt unsichtbar
Das System MUST Einträge ohne Leserecht in Seiten, Menü, Listen, Suche, Vorschau und Backend weglassen und ihren direkten Aufruf wie eine unbekannte Adresse beantworten.

#### Scenario: Direkter Aufruf
- **WHEN** eine Person die Adresse einer für sie nicht lesbaren Seite aufruft
- **THEN** erhält sie dieselbe Antwort 404 wie bei einer unbekannten Adresse

#### Scenario: Seitenbaum
- **WHEN** eine Person mit Schreibrecht an einem Zweig das Backend öffnet
- **THEN** zeigen Seitenbaum und Auswahl der Elternseite keine nicht lesbaren Einträge

### Requirement: Inhalte beschreiben
Ein Modul MUST Seitentypen, Felder und Blockarten samt Vorlagen beitragen können. Bei gleichem Namen MUST das Theme vor dem Modul und das Modul vor dem Kern gelten.

#### Scenario: Block eines Moduls
- **WHEN** ein Modul eine Blockart mit Vorlage beschreibt
- **THEN** lässt sie sich im Editor einfügen und erscheint auf der Website

#### Scenario: Modul abgeschaltet
- **WHEN** das Modul aus der Konfiguration genommen und die Seite gespeichert wird
- **THEN** bleiben die Daten seiner Blöcke erhalten

### Requirement: Eigenschaften im Editor
Ein Modul MUST eigene Eigenschaften eines Eintrags im Editor anzeigen, beim Speichern prüfen und mit dem Eintrag ablegen können. Nicht erlaubte Änderungen MUST der Server ablehnen.

#### Scenario: Eigenschaft ohne Recht ändern
- **WHEN** eine Anfrage eine Eigenschaft ändert, die das Modul dieser Person nicht erlaubt
- **THEN** wird die Speicherung mit einer Meldung abgelehnt und nichts geschrieben

### Requirement: Skripte und Stile im Backend
Das System MUST Skripte und Stile aktiver Module im Backend laden, ohne die Content-Security-Policy zu lockern.

#### Scenario: Skript eines Moduls
- **WHEN** ein aktives Modul ein Editor-Skript nennt
- **THEN** lädt es der Editor nach den Skripten des Kerns

### Requirement: Nachricht über Änderungen
Das System MUST Module nach erfolgreichem Speichern, Verschieben, Wiederherstellen und Löschen mit altem und neuem Stand benachrichtigen.

#### Scenario: Seite verschoben
- **WHEN** eine Seite mit Unterseiten im Seitenbaum verschoben wird
- **THEN** erfahren Module für die Seite und jede Unterseite die alte und die neue Adresse

#### Scenario: Speichern gescheitert
- **WHEN** das Speichern fehlschlägt
- **THEN** wird kein Modul benachrichtigt

### Requirement: Im Fehlerfall geschlossen
Das System MUST einen Aufruf mit einem Fehler beenden, wenn ein eingetragenes Modul fehlt oder seine Zugangs- oder Rechteprüfung scheitert.

#### Scenario: Modul nicht hochgeladen
- **WHEN** ein Modul in der Konfiguration steht, sein Ordner aber fehlt
- **THEN** antwortet die Website mit einem Fehler und zeigt keine Inhalte
