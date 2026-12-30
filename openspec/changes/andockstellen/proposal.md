# Proposal

## Why

Module können bisher nur Adressen bedienen und eine eigene Backend-Seite mitbringen. Geschlossene Websites mit fremder Anmeldung, Leserechten je Seite oder eigenen Blöcken lassen sich damit nur durch Eingriffe in den Kern bauen. Feste Andockstellen halten solche Funktionen aus dem Kern heraus.

## What Changes

- Module können eine Anmeldung bereitstellen und den Zugang zur ganzen Website regeln
- Module können je Person und Eintrag über Lesen, Bearbeiten, Anlegen, Verschieben und Löschen entscheiden. Der Kern beachtet das in Seiten, Menü, Listen, Suche, Dateien, Vorschau und Backend
- Module können Seitentypen, Blockarten und Eigenschaften im Editor ergänzen, samt eigenen Skripten und Stilen
- Module werden nach dem Speichern, Verschieben und Löschen benachrichtigt
- Dateien und Seiten mit Zugangsregel werden nicht öffentlich zwischengespeichert
- Ohne solche Module bleibt alles wie bisher

## Capabilities

### New Capabilities
- `module`: Andockstellen, über die Module den Kern erweitern

### Modified Capabilities
- `anmeldung-backend`: Konten dürfen auch aus einem Modul stammen
- `medien`: Leserecht am Eintrag geht der Freigabe durch Verwendung vor
- `suche`: Treffer richten sich nach dem Leserecht der Person

## Impact

- `core/app.php`, `auth.php`, `frontend.php`, `store.php`, `media.php`, `dateien.php`, `felder.php`, `template.php`, `admin*.php`, `editor.js`, `modules/suche`
- Bestehende Module und Themes laufen unverändert weiter
- `docs/entwicklung/architektur.md`, `code.md`, `ablaeufe.md`
