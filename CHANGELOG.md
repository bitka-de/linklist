# 📋 Changelog

Alle wichtigen Änderungen an diesem Projekt werden in dieser Datei dokumentiert.

Das Format basiert auf [Keep a Changelog](https://keepachangelog.com/de/1.0.0/),
und dieses Projekt folgt der [Semantic Versioning](https://semver.org/spec/v2.0.0.html) Spezifikation.

## [Unreleased]

### 🔄 In Entwicklung
- Bulk-Aktionen für Link-Verwaltung
- Dark/Light Theme Toggle
- API-Endpoints für externe Integration
- Link-Analytics Dashboard
- Custom CSS für Benutzer-Profile

---

## [2.1.0] - 2025-09-26

### ✨ Hinzugefügt
- **🖼️ Produktbild-Upload**: Benutzer können jetzt Bilder für Produktlinks hochladen
  - Unterstützte Formate: JPEG, PNG, GIF, WebP
  - Maximale Dateigröße: 5MB
  - Automatische Bildoptimierung und sichere Speicherung
  - Live-Vorschau beim Upload
- **🔒 Upload-Sicherheit**: Erweiterte Sicherheitsmaßnahmen für Datei-Uploads
  - PHP-Ausführung im Upload-Ordner deaktiviert
  - Dateityp-Validierung auf Server- und Client-Seite
  - Einzigartige Dateinamen zur Kollisionsvermeidung

### 🐛 Behoben
- **Datenbankfehler**: "Undefined variable $stats" bei Datenbankproblemen
- **Fallback-Werte**: Robuste Fehlerbehandlung wenn Datenbank nicht verfügbar
- **Upload-Validierung**: Client-seitige Validierung mit Benutzerfreundlichen Fehlermeldungen

### 🔧 Geändert
- **JavaScript Preview**: FileReader API für sofortige Bildvorschau
- **Datenbankstruktur**: `product_image` Spalte zur user_links Tabelle hinzugefügt
- **UI-Verbesserungen**: Produktlinks zeigen jetzt Bilder in der Liste an

---

## [2.0.0] - 2025-09-26

### ✨ Hinzugefügt
- **🛒 Produktlink-System**: Vollständige E-Commerce-Integration
  - Produktname, -preis und -beschreibung
  - Affiliate-Link-Kennzeichnung mit 💰 Icon
  - Spezielle Produktkategorie-Badges
  - Live-Vorschau für Produktlinks
- **💰 Affiliate-Features**: 
  - Checkbox für Affiliate-Status
  - Visuelle Kennzeichnung in Link-Liste
  - Automatische Icon-Zuweisung (💰 für Affiliate, 🛒 für normale Produkte)
- **🎨 Tab-Navigation**: Moderne Tab-Oberfläche für drei Link-Typen
  - Social Media Tab mit Plattform-Auswahl
  - Normaler Link Tab mit Icon-Auswahl
  - Produktlink Tab mit E-Commerce-Features
- **📊 Erweiterte Statistiken**: Kategorie-spezifische Link-Verwaltung

### 🐛 Behoben
- **Datenbankkompatibilität**: PDO-Syntax für alle Datenbankoperationen
- **Spalten-Mapping**: Korrekte Verwendung von "title" statt "name" in Datenbankabfragen
- **Session-Management**: Robuste Benutzer-ID-Verwaltung

### 🔧 Geändert
- **Datenbankschema**: Neue Spalten für Produktlinks
  - `category` für Link-Kategorisierung
  - `product_price` für Preisangaben
  - `is_affiliate` für Affiliate-Status
- **UI-Redesign**: Komplette Überarbeitung der Benutzeroberfläche
- **Code-Struktur**: Modularisierung der JavaScript-Funktionen

### 🚀 Performance
- **Live-Vorschau**: Echtzeitaktualisierung für alle Link-Typen
- **Responsive Design**: Optimiert für alle Bildschirmgrößen

---

## [1.2.0] - 2025-09-25

### ✨ Hinzugefügt
- **🔗 Social Media Automation**: Automatische Link-Generierung
  - Instagram, Twitter, YouTube, LinkedIn, GitHub, WhatsApp
  - Intelligente URL-Pattern für jede Plattform
  - Benutzerfreundliche Platzhalter-Texte
- **👁️ Live-Vorschau**: Echtzeitvorschau für Social Media Links
  - Automatische Icon-Zuweisung
  - URL-Generierung beim Tippen
  - Visual Feedback für Benutzer

### 🔧 Geändert
- **Social Media Plattformen**: Erweiterte Unterstützung
  - WhatsApp mit Ländercode-Support
  - YouTube mit @-Handle-Format
  - LinkedIn mit /in/-Pfad
- **Benutzerführung**: Verbesserte Formulare mit Hilfetext

---

## [1.1.0] - 2025-09-24

### ✨ Hinzugefügt
- **🎯 Drag & Drop**: Links per Drag & Drop neu sortieren
  - Visuelle Drag-Indikatoren
  - Smooth Animations
  - Automatische Position-Speicherung
- **📱 Icon-System**: Erweiterte Icon-Auswahl
  - 20+ vordefinierte Icons
  - Icon-Vorschläge basierend auf Kategorie
  - Custom Icon-Support
- **📊 Klick-Tracking**: Erweiterte Analytics
  - Individuelle Klick-Zähler pro Link
  - Gesamtstatistiken im Dashboard
  - Link-Performance-Metriken

### 🐛 Behoben
- **Mobile Responsiveness**: Verbesserungen für kleinere Bildschirme
- **Link-Validierung**: Robustere URL-Validierung
- **Performance**: Optimierte Datenbankabfragen

### 🔧 Geändert
- **UI/UX**: Moderne Card-basierte Layouts
- **Farbschema**: Gradient-Design mit verbesserter Lesbarkeit

---

## [1.0.0] - 2025-09-20

### ✨ Erste Veröffentlichung
- **👤 Benutzer-Management**: Vollständiges Registrierungs- und Login-System
  - Sichere Passwort-Hashing mit `password_hash()`
  - Session-basierte Authentifizierung
  - Benutzerprofile mit Avatar-Upload
- **🔗 Link-Management**: Grundlegende Link-Verwaltung
  - Links hinzufügen, bearbeiten, löschen
  - Aktivieren/Deaktivieren von Links
  - Einfache Sortierung nach Position
- **🗄️ SQLite-Datenbank**: Eingebaute Datenbankunterstützung
  - Automatische Schema-Erstellung
  - Migration-System für Updates
  - Beispieldaten für Entwicklung
- **🎨 Responsive Design**: Mobile-First UI
  - Bootstrap-ähnliches Grid-System
  - Touch-optimierte Bedienelemente
  - Cross-Browser-Kompatibilität

### 🔧 Technische Foundation
- **PHP 7.4+ Kompatibilität**
- **PDO für Datenbankzugriffe**
- **Sichere Datei-Upload-Behandlung**
- **XSS-Schutz durch htmlspecialchars()**
- **CSRF-Schutz durch Session-Tokens**

---

## Migration Guide

### Von Version 1.x auf 2.0.0
```bash
# 1. Datenbank-Backup erstellen
cp database/bitree.sqlite database/backup_v1.sqlite

# 2. Code aktualisieren
git pull origin main

# 3. Produktlink-Migration ausführen
php setup-product-features.php

# 4. Cache leeren (falls verwendet)
rm -rf cache/*
```

### Von Version 2.0.0 auf 2.1.0
```bash
# 1. Produktbild-Spalte hinzufügen
php -r "
$pdo = new PDO('sqlite:database/bitree.sqlite');
$pdo->exec('ALTER TABLE user_links ADD COLUMN product_image TEXT DEFAULT NULL');
echo 'Migration complete!';
"

# 2. Upload-Ordner-Berechtigungen prüfen
chmod 755 public/uploads/
```

---

## Bekannte Probleme

### Version 2.1.0
- **Upload-Größe**: Bei sehr großen Bildern kann es zu Timeout-Problemen kommen
  - **Workaround**: Bilder vor Upload komprimieren
  - **Fix geplant**: Automatische Bildkomprimierung in v2.2.0

### Version 2.0.0
- **Browser-Kompatibilität**: Drag & Drop funktioniert nicht in Internet Explorer
  - **Workaround**: Moderne Browser verwenden (Chrome, Firefox, Safari, Edge)
- **Mobile Safari**: Tab-Navigation kann bei älteren iOS-Versionen buggy sein
  - **Fix geplant**: Verbesserte Touch-Unterstützung in v2.1.1

---

## Sicherheitsupdates

### 2025-09-26 (Version 2.1.0)
- **Datei-Upload-Sicherheit**: Verhinderung von PHP-Code-Execution in Upload-Ordnern
- **Dateityp-Validierung**: Strenge MIME-Type-Prüfung
- **Pfad-Traversal-Schutz**: Sichere Dateinamen-Generierung

### 2025-09-20 (Version 1.0.0)
- **SQL-Injection-Schutz**: Prepared Statements für alle Datenbankabfragen
- **XSS-Prävention**: Konsequente Ausgabe-Escape-Funktionen
- **Session-Sicherheit**: Sichere Session-Konfiguration

---

## Performance-Verbesserungen

### Version 2.1.0
- **Bildoptimierung**: Client-seitige Vorschau ohne Server-Upload
- **JavaScript-Performance**: Optimierte Event-Listener
- **Datenbankindizes**: Verbesserte Query-Performance

### Version 2.0.0
- **Tab-Navigation**: Lazy-Loading für Tab-Inhalte
- **Live-Vorschau**: Debounced Input-Handler
- **DOM-Manipulation**: Minimierte Reflow-Operationen

### Version 1.1.0
- **Drag & Drop**: Optimierte Animation-Performance
- **Datenbankabfragen**: Reduzierte Query-Anzahl
- **Asset-Loading**: Minimierte CSS/JS-Dateien

---

## Roadmap

### Version 2.2.0 (Q4 2025)
- [ ] **🤖 Automatische Bildkomprimierung**
- [ ] **📈 Erweiterte Analytics**
- [ ] **🎨 Custom Themes**
- [ ] **📱 PWA-Support**

### Version 2.3.0 (Q1 2026)
- [ ] **🔗 Bulk-Link-Import**
- [ ] **📊 Export-Funktionen**
- [ ] **🌐 Multi-Language-Support**
- [ ] **🔌 Webhook-Integration**

### Version 3.0.0 (Q2 2026)
- [ ] **☁️ Cloud-Sync**
- [ ] **👥 Team-Funktionen**
- [ ] **🎯 A/B-Testing**
- [ ] **📧 E-Mail-Integration**

---

## Mitwirkende

Danke an alle, die zu diesem Projekt beigetragen haben:

- **@jp.behrens** - Hauptentwickler und Projektinitiator
- **GitHub Copilot** - KI-Unterstützung bei Entwicklung und Dokumentation

---

## Lizenz-Änderungen

- **Version 1.0.0**: MIT-Lizenz eingeführt
- **Version 2.0.0**: Lizenz unverändert (MIT)
- **Version 2.1.0**: Lizenz unverändert (MIT)

---

*Für detaillierte Informationen zu jeder Version, siehe die entsprechenden Git-Tags und Release-Notes.*