<?php

/**
 * SQLite-Datenbank "bitree" erstellen
 * Dieses Skript erstellt eine neue SQLite-Datenbank im database-Ordner
 */

/**
 * Username-Validierung
 * Prüft ob Username mindestens 8 Zeichen hat und nur Großbuchstaben, Punkte und Zahlen enthält
 */
function validateUsername($username) {
    // Mindestens 8 Zeichen, nur Großbuchstaben (A-Z), Punkte (.) und Zahlen (0-9)
    return strlen($username) >= 8 && preg_match('/^[A-Z0-9.]+$/', $username);
}

/**
 * Generiert eine eindeutige 8-stellige ID
 * Verwendet Großbuchstaben und Zahlen
 */
function generateUniqueId() {
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $uid = '';
    for ($i = 0; $i < 8; $i++) {
        $uid .= $characters[random_int(0, strlen($characters) - 1)];
    }
    return $uid;
}

/**
 * Prüft ob UID bereits in der Datenbank existiert
 */
function isUidUnique($pdo, $uid) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE uid = ?");
    $stmt->execute([$uid]);
    return $stmt->fetchColumn() == 0;
}

/**
 * Generiert eine eindeutige UID die noch nicht in der DB existiert
 */
function generateUniqueUid($pdo) {
    do {
        $uid = generateUniqueId();
    } while (!isUidUnique($pdo, $uid));
    return $uid;
}

// Database-Ordner erstellen falls er nicht existiert
$databaseDir = __DIR__ . '/database';
if (!is_dir($databaseDir)) {
    if (!mkdir($databaseDir, 0755, true)) {
        die("Fehler: Konnte database-Ordner nicht erstellen.\n");
    }
    echo "Database-Ordner wurde erfolgreich erstellt.\n";
}

// Pfad zur SQLite-Datenbank
$databasePath = $databaseDir . '/bitree.sqlite';

try {
    // Verbindung zur SQLite-Datenbank erstellen
    $pdo = new PDO("sqlite:$databasePath");
    
    // Fehlerbehandlung aktivieren
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "SQLite-Datenbank 'bitree' wurde erfolgreich erstellt unter: $databasePath\n";
    
    // Beispiel-Tabelle erstellen (optional)
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        uid TEXT UNIQUE NOT NULL,
        username TEXT UNIQUE NOT NULL,
        name TEXT NOT NULL,
        email TEXT UNIQUE NOT NULL,
        password TEXT NOT NULL,
        img TEXT DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )";
    
    $pdo->exec($sql);
    echo "Beispiel-Tabelle 'users' wurde erfolgreich erstellt.\n";
    
    // Links-Tabelle für Linktree-Feature erstellen
    $linksTable = "CREATE TABLE IF NOT EXISTS user_links (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        title TEXT NOT NULL,
        url TEXT NOT NULL,
        description TEXT,
        icon TEXT DEFAULT NULL,
        position INTEGER DEFAULT 0,
        is_active INTEGER DEFAULT 1,
        clicks INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
    )";
    
    $pdo->exec($linksTable);
    echo "Links-Tabelle wurde erfolgreich erstellt.\n";
    
    // Index für bessere Performance
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_user_links_user_id ON user_links (user_id)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_user_links_position ON user_links (position)");
    echo "Indizes für Links-Tabelle wurden erstellt.\n";
    
    // Standard-Passwort hashen
    $defaultPassword = password_hash('demo123', PASSWORD_DEFAULT);
    
    // Beispiel-Usernames validieren und einfügen
    $exampleUsers = [
        ['MAXMUSTER.123', 'Max Mustermann', 'max@example.com', null],
        ['ANNA.SCHMIDT.456', 'Anna Schmidt', 'anna@example.com', 'anna_profile.jpg']
    ];
    
    $stmt = $pdo->prepare("INSERT OR IGNORE INTO users (uid, username, name, email, password, img) VALUES (?, ?, ?, ?, ?, ?)");
    
    foreach ($exampleUsers as $user) {
        $username = $user[0];
        if (validateUsername($username)) {
            $uid = generateUniqueUid($pdo);
            $stmt->execute([$uid, $username, $user[1], $user[2], $defaultPassword, $user[3]]);
            echo "Benutzer '$username' wurde mit UID '$uid' erfolgreich erstellt.\n";
        } else {
            echo "Fehler: Username '$username' entspricht nicht den Anforderungen (min. 8 Zeichen, nur A-Z, 0-9, .).\n";
        }
    }
    
    echo "Beispieldaten wurden eingefügt.\n";
    
    // Datenbank-Info anzeigen
    echo "\nDatenbank-Informationen:\n";
    echo "- Datenbank-Pfad: $databasePath\n";
    echo "- Dateigröße: " . filesize($databasePath) . " Bytes\n";
    
    // Verbindung schließen
    $pdo = null;
    
    echo "\nDatenbank wurde erfolgreich erstellt und konfiguriert!\n";
    
} catch (PDOException $e) {
    echo "Fehler beim Erstellen der Datenbank: " . $e->getMessage() . "\n";
    exit(1);
}

?>