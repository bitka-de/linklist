<?php
/**
 * Hauptkonfigurationsdatei für BitLink
 * Lädt Konfigurationen und stellt globale Einstellungen bereit
 */

// Basis-Konfiguration
$config = [
    'app' => [
        'name' => 'Bitree',
        'version' => '2.1.0',
        'timezone' => 'Europe/Berlin',
        'locale' => 'de',
        'fallback_locale' => 'en'
    ],
    'database' => [
        'path' => __DIR__ . '/database/bitree.sqlite',
        'charset' => 'utf8'
    ],
    'upload' => [
        'max_size' => 5242880, // 5MB
        'allowed_types' => ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'],
        'upload_path' => __DIR__ . '/public/uploads/'
    ],
    'security' => [
        'session_lifetime' => 86400, // 24 Stunden
        'csrf_protection' => true
    ]
];

// Timezone setzen
date_default_timezone_set($config['app']['timezone']);

// Session-Konfiguration
if (!session_id()) {
    session_start([
        'cookie_lifetime' => $config['security']['session_lifetime'],
        'cookie_secure' => isset($_SERVER['HTTPS']),
        'cookie_httponly' => true,
        'use_strict_mode' => true
    ]);
}

// Globale Funktionen
function getConfig($key = null) {
    global $config;
    if ($key === null) {
        return $config;
    }
    
    $keys = explode('.', $key);
    $value = $config;
    
    foreach ($keys as $k) {
        if (isset($value[$k])) {
            $value = $value[$k];
        } else {
            return null;
        }
    }
    
    return $value;
}

function getDatabaseConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        $dbPath = getConfig('database.path');
        
        if (!is_string($dbPath) || !file_exists($dbPath)) {
            throw new Exception('Datenbank nicht gefunden: ' . ($dbPath ?: 'Pfad nicht konfiguriert'));
        }
        
        $pdo = new PDO("sqlite:$dbPath");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }
    
    return $pdo;
}