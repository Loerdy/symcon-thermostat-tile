# Thermostat Kachel für Symcon

Kachel mit digitaler Anzeige für Homematic IP Wandthermostate mit Schaltausgang (HmIP-BWTH). Sie zeigt die Temperatur und ob das Heizungsventil geöffnet ist, und bedient das Thermostat.

![Kachel mit digitaler Anzeige, Ventilzustand und Solltemperatur](imgs/kachel.png)

![Maximierte Kachel mit Modus, Zeitprofil, Schnellwahl, Details und Wochenplan](imgs/maximiert.png)

*Vorschau aus dem Browser mit Beispielwerten.*

## Funktionsumfang

**Normale Kachel**

- Isttemperatur, Solltemperatur, Luftfeuchte und Modus
- Ventil geöffnet oder geschlossen
- Fenster offen oder geschlossen als Symbol, bei offenem Fenster ist der Ventilzustand blau umrandet
- Solltemperatur in Schritten von 0,5 °C ändern

**Maximierte Kachel, zusätzlich**

- Zeitpunkt der letzten Ventiländerung
- Automatik oder Manuell
- Zeitprofil 1 bis 3
- Schnellwahl für Komfort- und Absenktemperatur
- Wochenplan des aktiven Zeitprofils

Die Kachel passt sich an ihre Größe sowie an helles und dunkles Design an. Werte, die das Gerät nicht liefert, blendet sie aus.

## Voraussetzungen

- Symcon ab Version 9.1 mit Kachel-Visualisierung
- Homematic IP Wandthermostat oder Heizgruppe als Instanz in Symcon

Der volle Umfang steht mit einer Heizgruppe aus der [Homematic Erweiterung](https://github.com/Nall-chan/HomematicExtended) zur Verfügung. Mit einem Wandthermostat als Quelle fehlen Schnellwahl und Wochenplan.

## Installation

1. In der Symcon-Verwaltungskonsole unter „Kern Instanzen“ die Instanz „Modules“ öffnen.
2. Über „+“ diese Adresse hinzufügen: `https://github.com/Loerdy/symcon-thermostat-tile`
3. Für jeden Raum eine Instanz „ThermostatTile“ anlegen und wie unten beschrieben einstellen.

Neue Versionen werden in „Modules“ über „Auf Aktualisierung prüfen“ installiert.

## Einstellungen

| Einstellung | Beschreibung |
| --- | --- |
| Anzeigename | Optional. Ohne Eingabe zeigt die Kachel den Namen der Instanz. |
| Heizgruppe oder Wandthermostat | Liefert Temperaturen, Luftfeuchte, Modus und Zeitprofil. |
| Ventilzustand | Boolean-Variable `STATE` des Schaltausgangs. An bedeutet geöffnet (stromlos geschlossene Stellantriebe). Ohne Auswahl zeigt die Kachel „Ventil unbekannt“. |
| Fensterstatus | Optional. Boolean- oder Integer-Variable, `false` oder 0 bedeutet geschlossen, jeder andere Wert offen. |
| Fensterstatus zweites Fenster | Optional. Ist eines der beiden Fenster offen, zeigt die Kachel „offen“. |

Das Modul legt keine eigenen Variablen an.

## Bedienung

- **Solltemperatur:** Mehrere Tipps auf `+` oder `−` werden zu einem Befehl zusammengefasst, um Funklast zu sparen. Bestätigt Homematic den Wert nicht, zeigt die Kachel nach 15 Sekunden wieder den alten.
- **Zeitprofil:** Lässt sich nur im Automatikbetrieb wählen.
- **Wochenplan:** Ein Tipp auf einen Tag zeigt dessen Schaltzeiten.

Bei einer Heizgruppe aus der Homematic Erweiterung wechselt der Modus im Auslieferungszustand auf Manuell, sobald die Solltemperatur geändert wird. Das legt deren Einstellung „Verändern der Solltemperatur setzt Modus auf Manuell“ fest.

### Wochenplan einrichten

In der Heizgruppe „Wochenprogramm als Ereignis anlegen“ aktivieren. Die Heizgruppe legt dann ein Ereignis und zwei Variablen an. Ohne diese Einstellung blendet die Kachel den Wochenplan aus.

## Bekannte Einschränkungen

- Angezeigt wird der Zustand des Schaltausgangs, nicht die gemessene Stellung des Ventils. Der Stellantrieb folgt mit Verzögerung.
- Der Wochenplan wird nur angezeigt. Geändert wird er in der Heizgruppe.
- Der Urlaubsmodus wird nur angezeigt. Gestartet wird er in der Heizgruppe, dort heißt er „Party“.
- Boost wird nicht unterstützt.
- Getestet wurde mit einer Heizgruppe. Der Betrieb direkt mit einem Wandthermostat und die Anzeige „Urlaub bis“ sind noch nicht in Symcon getestet.

## Änderungen

Siehe [CHANGELOG](CHANGELOG.md).

## Lizenz

[MIT](LICENSE)
