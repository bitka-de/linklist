# 🔗 BitLink - Link Management System

Ein modernes, benutzerfreundliches Link-Management-System ähnlich wie Linktree, mit erweiterten Features für Social Media Links, normale Links und Produktlinks mit E-Commerce-Funktionen.

## 🌟 Features

### 📱 **Drei Link-Typen**
- **🔗 Social Media Links**: Automatische Link-Generierung für Instagram, Twitter, YouTube, LinkedIn, GitHub, WhatsApp
- **📄 Normale Links**: Standard-Links mit anpassbaren Icons
- **🛒 Produktlinks**: E-Commerce-Features mit Preisen, Affiliate-Links und Produktbildern

### 🎨 **Benutzerfreundliche Oberfläche**
- Moderne Tab-Navigation zwischen den drei Link-Typen
- Live-Vorschau für alle Link-Typen
- Drag & Drop zum Neuordnen der Links
- Responsive Design für alle Geräte
- Gradient-Design mit modernem Look

### 💰 **E-Commerce Features**
- Produktpreise anzeigen
- Affiliate-Link-Kennzeichnung (💰 Icon)
- Produktbild-Upload (JPEG, PNG, GIF, WebP)
- Produktbeschreibungen
- Spezielle Produktkategorisierung

### 🔒 **Sicherheit & Performance**
- SQLite-Datenbank für einfache Verwaltung
- Sichere Datei-Uploads mit Validierung
- PHP-basiert mit PDO für Datenbankzugriffe
- Session-Management für Benutzer

## 🚀 Installation & Setup

### Voraussetzungen
- PHP 7.4 oder höher
- SQLite3-Unterstützung
- Webserver (Apache/Nginx) oder PHP Built-in Server
- Schreibberechtigungen für Upload-Ordner

### 1. Repository klonen/herunterladen
```bash
git clone <repository-url> bitlink
cd bitlink
```

### 2. Berechtigungen setzen
```bash
# Upload-Ordner beschreibbar machen
chmod 755 public/uploads/
chmod 755 database/

# Sicherstellen dass PHP die Ordner erstellen kann
sudo chown -R www-data:www-data . # Für Apache
# oder
sudo chown -R nginx:nginx .       # Für Nginx
```

### 3. Datenbank initialisieren
```bash
# Führe das Initialisierungsskript aus
php first-run.php
```

**Ausgabe sollte sein:**
```
SQLite-Datenbank 'bitree' wurde erfolgreich erstellt
Links-Tabelle wurde erfolgreich erstellt
Benutzer 'MAXMUSTER.123' wurde mit UID 'XXXXX' erfolgreich erstellt
Datenbank wurde erfolgreich erstellt und konfiguriert!
```

### 4. Produktlink-Features aktivieren
```bash
# Erweitere die Datenbank für Produktlinks
php setup-product-features.php
```

### 5. Webserver starten

#### Option A: PHP Built-in Server (Development)
```bash
cd public
php -S localhost:8000
```
Dann öffne: `http://localhost:8000`

#### Option B: Apache/Nginx (Production)
Konfiguriere deinen Webserver so, dass der `public/`-Ordner das Document Root ist.

**Apache Virtual Host Beispiel:**
```apache
<VirtualHost *:80>
    ServerName bitlink.local
    DocumentRoot /path/to/bitlink/public
    
    <Directory /path/to/bitlink/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

## 💻 Verwendung

### Standard-Anmeldedaten
Nach der Installation sind folgende Test-Benutzer verfügbar:

| Username | Email | Passwort | UID |
|----------|--------|----------|-----|
| MAXMUSTER.123 | max@example.com | demo123 | (generiert) |
| ANNA.SCHMIDT.456 | anna@example.com | demo123 | (generiert) |

### 🔗 Social Media Links erstellen
1. Wähle den **"Social Media"** Tab
2. Wähle die Plattform (Instagram, Twitter, etc.)
3. Gib deinen Benutzernamen ein
4. Optional: Anzeigenamen hinzufügen
5. Klicke **"Social Media Link hinzufügen"**

### 📄 Normale Links erstellen
1. Wähle den **"Normaler Link"** Tab  
2. Gib Titel und URL ein
3. Wähle ein Icon aus der Vorschlag-Liste
4. Optional: Beschreibung hinzufügen
5. Klicke **"Link hinzufügen"**

### 🛒 Produktlinks erstellen
1. Wähle den **"Produktlink"** Tab
2. Gib Produktname und URL ein
3. Optional: Preis eingeben (z.B. "29,99€")
4. Optional: Produktbild hochladen (max. 5MB)
5. Optional: Beschreibung hinzufügen
6. ✅ Affiliate-Checkbox aktivieren für Affiliate-Links
7. Klicke **"Produktlink hinzufügen"**

### 🎛️ Link-Verwaltung
- **Drag & Drop**: Links per Drag & Drop neu sortieren
- **Aktivieren/Deaktivieren**: 👁️ Button zum Ein-/Ausblenden von Links
- **Löschen**: 🗑️ Button zum Löschen (mit Bestätigung)
- **Statistiken**: Anzeige von Klick-Zahlen pro Link

## 📁 Projektstruktur

```
bitlink/
├── README.md                      # Diese Datei
├── first-run.php                  # Datenbank-Initialisierung
├── setup-product-features.php     # Produktlink-Migration
├── database/
│   └── bitree.sqlite             # SQLite-Datenbank
├── public/                       # Web-Root
│   ├── index.php                 # Startseite
│   ├── login.php                 # Login-System
│   ├── register.php              # Registrierung
│   ├── dashboard.php             # Benutzer-Dashboard
│   ├── create-links.php          # Link-Management (Hauptdatei)
│   ├── profil.php                # Profil anzeigen
│   ├── profil-edit.php           # Profil bearbeiten
│   ├── link-redirect.php         # Link-Weiterleitung & Klick-Tracking
│   ├── assets/                   # CSS/JS/Bilder
│   └── uploads/                  # Hochgeladene Dateien
│       ├── .htaccess             # Sicherheitsregeln
│       └── avatars/              # Benutzer-Avatare
└── migrate-links.php             # Legacy-Migration
```

## 🛠️ Technische Details

### Datenbank-Schema

#### `users` Tabelle
```sql
CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    uid TEXT UNIQUE NOT NULL,
    username TEXT UNIQUE NOT NULL,
    name TEXT NOT NULL,
    email TEXT UNIQUE NOT NULL,
    password TEXT NOT NULL,
    img TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
```

#### `user_links` Tabelle
```sql
CREATE TABLE user_links (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    title TEXT NOT NULL,
    url TEXT NOT NULL,
    description TEXT,
    icon TEXT DEFAULT NULL,
    position INTEGER DEFAULT 0,
    is_active INTEGER DEFAULT 1,
    clicks INTEGER DEFAULT 0,
    category TEXT DEFAULT 'info',
    product_price TEXT DEFAULT NULL,
    is_affiliate INTEGER DEFAULT 0,
    product_image TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);
```

### Unterstützte Social Media Plattformen
| Plattform | Icon | URL-Pattern |
|-----------|------|-------------|
| Instagram | 📷 | `https://instagram.com/{username}` |
| Twitter | 🐦 | `https://twitter.com/{username}` |
| YouTube | 📺 | `https://youtube.com/@{username}` |
| LinkedIn | 💼 | `https://linkedin.com/in/{username}` |
| GitHub | 👨‍💻 | `https://github.com/{username}` |
| WhatsApp | 💬 | `https://wa.me/{username}` |

### Datei-Upload Spezifikationen
- **Erlaubte Formate**: JPEG, PNG, GIF, WebP
- **Maximale Größe**: 5MB pro Datei  
- **Speicherort**: `public/uploads/`
- **Namenskonvention**: `product_{unique_id}_{timestamp}.{ext}`
- **Sicherheit**: PHP-Ausführung im Upload-Ordner deaktiviert

## 🔧 Konfiguration

### Datenbankpfad ändern
In `public/create-links.php` Zeile 10:
```php
$databasePath = __DIR__ . '/../database/bitree.sqlite';
```

### Upload-Limits anpassen
In `public/create-links.php` im `add_product_link` Case:
```php
$maxSize = 5 * 1024 * 1024; // 5MB → Gewünschte Größe
```

### Neue Social Media Plattformen hinzufügen
In `public/create-links.php` im `$socialPlatforms` Array:
```php
'plattform-name' => [
    'name' => 'Plattform Name',
    'icon' => '🔥',
    'url_pattern' => 'https://plattform.com/{username}',
    'placeholder' => 'Dein Benutzername'
]
```

## 🚨 Troubleshooting

### Häufige Probleme

#### Datenbankfehler: "table user_links has no column named..."
```bash
# Lösung: Migration ausführen
php setup-product-features.php
```

#### Upload-Fehler: "Permission denied"
```bash
# Lösung: Berechtigungen setzen
chmod 755 public/uploads/
sudo chown www-data:www-data public/uploads/
```

#### "Undefined variable $stats"
```bash
# Lösung: Sicherstellen dass Datenbank initialisiert ist
php first-run.php
```

#### CSS/JS lädt nicht
- Überprüfe, dass der Webserver den `public/` Ordner als Document Root verwendet
- Überprüfe `.htaccess` Konfiguration

### Debug-Modus aktivieren
In `create-links.php` nach der Datenbankverbindung:
```php
// Debug-Informationen anzeigen
ini_set('display_errors', 1);
error_reporting(E_ALL);
```

## 🔄 Updates & Migration

### Von einer älteren Version aktualisieren
1. Backup der Datenbank erstellen:
   ```bash
   cp database/bitree.sqlite database/bitree_backup_$(date +%Y%m%d).sqlite
   ```

2. Code aktualisieren (Git Pull / Download)

3. Migrationsskripte ausführen:
   ```bash
   php setup-product-features.php
   ```

### Daten exportieren
```bash
# Alle Tabellen als SQL exportieren
sqlite3 database/bitree.sqlite .dump > backup.sql
```

## 📈 Performance-Tipps

### Für Production
1. **Web-Server verwenden** (nicht PHP Built-in Server)
2. **Gzip-Komprimierung** aktivieren
3. **Browser-Caching** für statische Assets
4. **Datenbank-Indizierung** nutzen (bereits implementiert)

### Apache .htaccess Optimierungen
```apache
# Gzip Komprimierung
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css text/javascript application/javascript
</IfModule>

# Browser Caching
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType image/jpg "access plus 1 month"
    ExpiresByType image/png "access plus 1 month"
    ExpiresByType text/css "access plus 1 week"
</IfModule>
```

## 🤝 Beitragen

### Development Setup
1. Repository forken
2. Feature-Branch erstellen: `git checkout -b feature-name`
3. Änderungen committen: `git commit -m 'Add feature'`
4. Branch pushen: `git push origin feature-name`
5. Pull Request erstellen

### Code-Style
- PHP: PSR-12 Standard
- JavaScript: ES6+ Features nutzen
- CSS: Mobile-First Approach

## 📄 Lizenz

Dieses Projekt steht unter der MIT-Lizenz. Siehe `LICENSE` Datei für Details.

## 🆘 Support

### Weitere Hilfe benötigt?
- **Issues**: GitHub Issues für Bug-Reports
- **Dokumentation**: Diese README-Datei
- **Code-Kommentare**: Inline-Dokumentation im Source-Code

### Systemanforderungen checken
```bash
# PHP Version prüfen
php -v

# SQLite Support prüfen  
php -m | grep sqlite

# Schreibberechtigungen testen
touch public/uploads/test.txt && rm public/uploads/test.txt
```

---

## 🎉 Viel Spaß mit BitLink!

Das System ist vollständig funktionsfähig und produktionsreif. Bei Fragen oder Problemen können Sie die Troubleshooting-Sektion konsultieren oder die Debug-Informationen aktivieren.

**Happy Linking!** 🔗✨