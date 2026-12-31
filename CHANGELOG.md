# Changelog

## [Unreleased]

### Hinzugefügt

- Blauer Rahmen um den Ventilzustand, solange ein Fenster offen ist
- Optionaler automatischer Wechsel des Zeitprofils bei Feiertag, Ferien, Festtag oder anderen Anwesenheiten, z. B. Homeoffice oder Krankheit
- Aktives Zeitprofil in der digitalen Anzeige, solange das Thermostat auf Automatik steht
- Hinweis auf den automatischen Profilwechsel in der maximierten Kachel
- Erklärungen zum Profilwechsel und zu den Fenstervariablen im Konfigurationsformular

### Geändert

- Ventilzustand in der normalen Kachel immer einzeilig, der Zeitpunkt der letzten Änderung steht nur noch in der maximierten Kachel
- Bezeichnung „Ventil geöffnet“ statt „Ventil offen“

### Behoben

- Flache Kachel: Ventilzustand und Tasten ragten rechts über den Rand hinaus

## [0.1.0] - 2026-12-29

Erste veröffentlichte Version.

### Hinzugefügt

- Grundgerüst der Library und des Moduls „ThermostatTile“
- Gestaltung der normalen und der maximierten Kachel
- Anzeige der Werte aus den ausgewählten Objekten, Änderungen erscheinen sofort in der Kachel
- Solltemperatur in der Kachel in Schritten von 0,5 °C ändern
- Modus, Komfort und Absenken in der maximierten Kachel bedienen
- Zeitprofil 1 bis 3 in der maximierten Kachel auswählen
- Wochenplan des aktiven Zeitprofils in der maximierten Kachel anzeigen
- Fensterstatus aus einer oder zwei eigenen Variablen, mit Symbol in der digitalen Anzeige
- Eigener Anzeigename, ohne Eingabe gilt der Name der Instanz
