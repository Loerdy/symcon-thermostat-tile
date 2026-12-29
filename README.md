# Thermostat Kachel für Symcon

Kachel mit digitaler Anzeige für Homematic IP Wandthermostate mit Schaltausgang (HmIP-BWTH). Sie zeigt die Temperatur und ob das Heizungsventil geöffnet ist.

> **In Entwicklung:** Es gibt noch keine veröffentlichte Version.

![Kachel mit digitaler Anzeige, Ventilzustand und Solltemperatur](imgs/kachel.png)

![Maximierte Kachel mit Modus, Zeitprofil, Schnellwahl, Details und Wochenplan](imgs/maximiert.png)

*Vorschau aus dem Browser mit Beispielwerten.*

## Funktionsumfang

- Ist- und Solltemperatur, Luftfeuchte und Modus
- Ventil offen oder geschlossen, mit Zeitpunkt der letzten Änderung
- Solltemperatur in Schritten von 0,5 °C ändern
- Maximierte Kachel: Automatik/Manuell, Zeitprofil 1 bis 3, Komfort, Absenken und Fensterstatus

Das Zeitprofil lässt sich nur im Automatikbetrieb wählen.

### Wochenplan

Die maximierte Kachel zeigt den Wochenplan des aktiven Zeitprofils. Ein Tipp auf einen Tag zeigt dessen Schaltzeiten. Geändert werden sie weiterhin in der Heizgruppe.

Voraussetzung ist eine Heizgruppe aus der [Homematic Erweiterung](https://github.com/Nall-chan/HomematicExtended). Dort muss in der Instanz „Wochenprogramm als Ereignis anlegen“ aktiviert sein. Die Heizgruppe legt dann ein Ereignis und zwei Variablen an. Ohne diese Einstellung blendet die Kachel den Wochenplan aus.

## Voraussetzungen

- Symcon ab Version 9.1 mit Kachel-Visualisierung
- Homematic IP Heizgruppe oder Wandthermostat als Instanz in Symcon

## Einstellungen

| Einstellung | Beschreibung |
| --- | --- |
| Anzeigename | Optional. Ohne Eingabe zeigt die Kachel den Namen der Instanz. |
| Heizgruppe oder Wandthermostat | Liefert Temperaturen, Luftfeuchte und Modus |
| Ventilzustand | Boolean-Variable `STATE` des Schaltausgangs. An bedeutet offen (stromlos geschlossene Stellantriebe). |
| Fensterstatus | Optional. Boolean- oder Integer-Variable, `false` oder 0 bedeutet geschlossen, jeder andere Wert offen. Erscheint als Symbol in der digitalen Anzeige und in der maximierten Kachel. |
| Fensterstatus zweites Fenster | Optional. Ist eines der beiden Fenster offen, zeigt die Kachel „offen“. |

Angezeigt wird der Zustand des Schaltausgangs. Der Stellantrieb am Ventil folgt mit Verzögerung.

Das Modul legt keine eigenen Variablen an.

## Lizenz

[MIT](LICENSE)
