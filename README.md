# Thermostat Kachel für Symcon

Kachel mit digitaler Anzeige für Homematic IP Wandthermostate mit Schaltausgang (HmIP-BWTH). Sie zeigt die Temperatur und ob das Heizungsventil geöffnet ist.

> **In Entwicklung:** Die Kachel zeigt die Werte aus Symcon an und ändert die Solltemperatur. Modus, Schnellwahl und Boost sind noch nicht bedienbar.

![Kachel mit digitaler Anzeige, Ventilzustand und Solltemperatur](imgs/kachel.png)

![Maximierte Kachel mit Modus, Schnellwahl und Details](imgs/maximiert.png)

*Vorschau aus dem Browser mit Beispielwerten.*

## Geplanter Funktionsumfang

- Ist- und Solltemperatur, Luftfeuchte und Modus
- Ventil offen oder geschlossen, mit Zeitpunkt der letzten Änderung
- Solltemperatur in Schritten von 0,5 °C ändern
- Maximierte Kachel: Automatik/Manuell, Komfort, Absenken, Boost, Zeitprofil und Fensterstatus

## Voraussetzungen

- Symcon ab Version 9.1 mit Kachel-Visualisierung
- Homematic IP Heizgruppe oder Wandthermostat als Instanz in Symcon

## Einstellungen

| Einstellung | Beschreibung |
| --- | --- |
| Heizgruppe oder Wandthermostat | Liefert Temperaturen, Luftfeuchte und Modus |
| Ventilzustand | Boolean-Variable `STATE` des Schaltausgangs. An bedeutet offen (stromlos geschlossene Stellantriebe). |
| Wandthermostat für Boost und Fensterstatus | Optional, wenn oben eine Heizgruppe gewählt ist |

Angezeigt wird der Zustand des Schaltausgangs. Der Stellantrieb am Ventil folgt mit Verzögerung.

Das Modul legt keine eigenen Variablen an.

## Lizenz

[MIT](LICENSE)
