## ADDED Requirements

### Requirement: Artikel abschalten
Admins SHALL Artikel abschalten können. Dann MUST kein Artikel und keine Artikelübersicht zu sehen, zu finden oder zu
bearbeiten sein. Die gespeicherten Artikel MUST erhalten bleiben.

#### Scenario: Abgeschaltet
- **WHEN** Artikel abgeschaltet sind und jemand die Adresse eines Artikels aufruft
- **THEN** erscheint „Seite nicht gefunden“

### Requirement: Seitengalerie abschalten
Admins SHALL die Seitengalerie abschalten können. Dann MUST ein Bild nur erscheinen, wo es im Text oder in einem Block steht.

#### Scenario: Loses Bild
- **WHEN** ein Bild an einer Seite hängt, aber nirgends eingesetzt ist
- **THEN** zeigt die Seite es nicht

### Requirement: Klappbare Seitenleiste
Die Bereiche der Seitenleiste SHALL sich auf- und zuklappen lassen. Admins SHALL je Bereich festlegen können, ob er
aufgeklappt, zugeklappt oder nur beim Bearbeiten einer Seite daraus aufgeklappt erscheint.

#### Scenario: Nur beim Bearbeiten
- **WHEN** für das Hauptmenü „nur beim Bearbeiten“ eingestellt ist
- **THEN** ist es in der Übersicht zu und beim Bearbeiten einer Seite daraus offen

### Requirement: Dashboard
Ohne Artikel SHALL die Startseite des Backends alle lesbaren Seiten nach Bereichen gegliedert zeigen und beim Tippen
filtern. Ein Modul SHALL stattdessen ein eigenes Dashboard liefern können.

#### Scenario: Seite suchen
- **WHEN** jemand in der Übersicht einen Teil eines Titels tippt
- **THEN** bleiben die Treffer samt ihrem Weg sichtbar
