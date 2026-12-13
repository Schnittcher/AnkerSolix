[![Version](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
![Version](https://img.shields.io/badge/Symcon%20Version-9.0%20%3E-blue.svg)
[![License](https://img.shields.io/badge/License-CC%20BY--NC--SA%204.0-green.svg)](https://creativecommons.org/licenses/by-nc-sa/4.0/)

# Anker Solix Konfigurator

Erkennt automatisch alle Geräte der verbundenen Anker Solix Anlage und ermöglicht das Anlegen von Device-Instanzen per Klick.

## Inhaltsverzeichnis

- [Anker Solix Konfigurator](#anker-solix-konfigurator)
  - [Inhaltsverzeichnis](#inhaltsverzeichnis)
  - [1. Voraussetzungen](#1-voraussetzungen)
  - [2. Einrichtung](#2-einrichtung)
  - [3. Gerätetypen](#3-gerätetypen)
  - [4. Lizenz](#4-lizenz)

## 1. Voraussetzungen

- Symcon ab Version 9.0
- Eingerichtetes **Anker Solix IO**-Modul mit gültigen Zugangsdaten

## 2. Einrichtung

1. **Anker Solix Konfigurator** anlegen  
   → IP-Symcon fragt automatisch, ob ein vorhandenes IO-Modul ausgewählt oder ein neues angelegt werden soll
2. Im IO-Modul Zugangsdaten eintragen und Verbindung testen
3. Konfigurator öffnen — alle Geräte der Anlage erscheinen in der Liste
4. Gewünschtes Gerät markieren → **Erstellen**  
   → Die Device-Instanz wird vollständig vorbefüllt angelegt und startet sofort

Bereits angelegte Instanzen, deren Gerät die Anker Cloud nicht (mehr) meldet, stehen rot in der Liste.

## 3. Gerätetypen

Der Konfigurator erkennt folgende Gerätetypen automatisch:

| Typ | Bekannte Modelle |
|---|---|
| **Solarbank** | SOLIX E1600, E1600 Pro (A17C0), E1600 Pro+ (A17C1), E2700 Pro (A17C5) u. a. |
| **Smart Plug** | SOLIX Smart Plug (A17X8) |
| **Smart Meter** | SOLIX Smart Meter (A17X7) — Energiemessgerät am Netzanschluss |
| **Powerstation** | SOLIX C1000, C800 u. a. |
| **Home Power** | SOLIX X1 und weitere Heimspeicher |

## 4. Debug-Funktion

Der Konfigurator enthält eine Schaltfläche **„Debug: Rohdaten ins Log"**. Ein Klick darauf schreibt die vollständige API-Antwort aller Sites ins Symcon-Nachrichtenarchiv. Die Ausgabe kann bei Problemen (Gerät wird nicht gefunden, falsche Werte) zur Diagnose an den Entwickler weitergegeben werden.

## 5. Lizenz

[CC BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/)
