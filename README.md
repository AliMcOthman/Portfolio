# Portfolio – Ali Al-Ali

Ein persönliches Portfolio-Projekt zur Präsentation meiner Fähigkeiten, Berufserfahrungen, Ausbildung und Webentwicklungsprojekte.

## Über das Projekt

Dieses Portfolio wurde mit PHP, MySQL/MariaDB, HTML, CSS und JavaScript entwickelt.

Es bietet einen Überblick über meinen beruflichen Hintergrund, meine technischen Kenntnisse und meine bisherigen Projekte. Außerdem enthält es einen geschützten Admin-Bereich zur Verwaltung der Portfolio-Inhalte.

## Technologien

- **Backend:** PHP
- **Datenbank:** MySQL / MariaDB
- **Frontend:** HTML5, CSS3, JavaScript
- **Datenbankzugriff:** PDO
- **Lokale Entwicklungsumgebung:** XAMPP
- **Versionsverwaltung:** Git / GitHub

## Funktionen

### Öffentlicher Bereich

- Startseite mit persönlichen Informationen
- Übersicht der Projekte
- Projekt-Detailseiten mit Beschreibung und Bildern
- Darstellung der Berufserfahrungen
- Darstellung von Ausbildung und Weiterbildung
- Übersicht der technischen Fähigkeiten
- Kontaktformular mit Speicherung der Nachrichten in der Datenbank

### Admin-Bereich

- Geschützter Login
- Dashboard mit Übersichten
- Projekte hinzufügen, bearbeiten und löschen
- Fähigkeiten verwalten
- Berufserfahrungen verwalten
- Ausbildungsdaten verwalten
- Projektmitwirkende verwalten
- Projektbilder und weitere Projektinformationen verwalten

## Datenbank

Das Projekt verwendet eine MySQL-/MariaDB-Datenbank.

Die Datenbankverbindung wird über folgende Datei konfiguriert:

`config/database.php`

Die Datei `init.php` dient zur Initialisierung der Datenbank und zum Import der vorhandenen JSON-Daten.

## Lokale Installation

### Voraussetzungen

- XAMPP
- PHP
- MySQL oder MariaDB
- Webbrowser

### Installation unter XAMPP

1. Projekt in das Webserver-Verzeichnis kopieren.
2. Apache und MySQL über das XAMPP Control Panel starten.
3. Eine Datenbankverbindung in `config/database.php` konfigurieren.
4. Die Datenbank über `init.php` initialisieren.
5. Das Projekt im Browser öffnen:

```text
http://localhost/Portfolio/
```

## Projektstruktur

```text
Portfolio/
│
├── admin/                 # Admin-Bereich
├── config/                # Datenbankverbindung
├── data/                  # JSON-Daten
├── images/                # Profil- und Projektbilder
├── includes/              # Gemeinsame Komponenten
├── uploads/               # Hochgeladene Dateien
│
├── index.php              # Startseite
├── projects.php           # Projektübersicht
├── project_details.php    # Projektdetails
├── resume.php             # Lebenslauf
├── skills.php             # Fähigkeiten
├── contact.php            # Kontaktformular
└── init.php                # Datenbankinitialisierung
```

## Autor

**Ali Al-Ali**

- GitHub: [AliMcOthman](https://github.com/AliMcOthman)
- Portfolio: Full-Stack-Webentwicklung

---

Dieses Projekt wurde im Rahmen meiner Weiterbildung in der Webentwicklung entwickelt und kontinuierlich erweitert.