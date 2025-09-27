<?php
/**
 * Migration: Links-Tabelle erstellen
 * Führt die Datenbank-Migration für das Linktree-Feature durch
 */

$databasePath = __DIR__ . '/database/bitree.sqlite';

echo "🚀 Migration für Links-Tabelle wird gestartet...\n\n";

try {
    if (!file_exists($databasePath)) {
        throw new Exception("Datenbank nicht gefunden. Bitte führen Sie zuerst first-run.php aus.");
    }

    $pdo = new PDO("sqlite:$databasePath");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Prüfen ob Tabelle bereits existiert
    $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='user_links'");
    if ($stmt->fetch()) {
        echo "✅ Links-Tabelle existiert bereits.\n";
        exit(0);
    }
    
    echo "📋 Erstelle Links-Tabelle...\n";
    
    // Links-Tabelle für Linktree-Feature erstellen
    $linksTable = "CREATE TABLE user_links (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        title TEXT NOT NULL,
        url TEXT NOT NULL,
        description TEXT,
        icon TEXT DEFAULT NULL,
        category TEXT DEFAULT 'info',
        position INTEGER DEFAULT 0,
        is_active INTEGER DEFAULT 1,
        clicks INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
    )";
    
    $pdo->exec($linksTable);
    echo "✅ Links-Tabelle wurde erfolgreich erstellt.\n";
    
    // Index für bessere Performance
    echo "📊 Erstelle Performance-Indizes...\n";
    $pdo->exec("CREATE INDEX idx_user_links_user_id ON user_links (user_id)");
    $pdo->exec("CREATE INDEX idx_user_links_position ON user_links (position)");
    echo "✅ Indizes für Links-Tabelle wurden erstellt.\n";
    
    // Beispiel-Links für Test-Benutzer hinzufügen
    echo "🎯 Füge Beispiel-Links hinzu...\n";
    
    // Test-Benutzer finden
    $stmt = $pdo->query("SELECT id, username FROM users LIMIT 2");
    $testUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($testUsers)) {
        $exampleLinks = [
            [
                'title' => 'Meine Website',
                'url' => 'https://example.com',
                'description' => 'Besuche meine persönliche Website',
                'icon' => '🌐',
                'category' => 'info',
                'position' => 1
            ],
            [
                'title' => 'GitHub Profil',
                'url' => 'https://github.com',
                'description' => 'Meine Open Source Projekte',
                'icon' => '👨‍💻',
                'category' => 'social',
                'position' => 2
            ],
            [
                'title' => 'Online Shop',
                'url' => 'https://myshop.com',
                'description' => 'Kaufe meine Produkte',
                'icon' => '�',
                'category' => 'product',
                'position' => 3
            ]
        ];
        
        $stmt = $pdo->prepare("INSERT INTO user_links (user_id, title, url, description, icon, category, position) VALUES (?, ?, ?, ?, ?, ?, ?)");
        
        foreach ($testUsers as $index => $user) {
            foreach ($exampleLinks as $link) {
                $stmt->execute([
                    $user['id'],
                    $link['title'],
                    $link['url'],
                    $link['description'],
                    $link['icon'],
                    $link['category'],
                    $link['position']
                ]);
            }
            echo "✅ Beispiel-Links für Benutzer '{$user['username']}' hinzugefügt.\n";
        }
    }
    
    // Statistiken anzeigen
    $stmt = $pdo->query("SELECT COUNT(*) FROM user_links");
    $linkCount = $stmt->fetchColumn();
    
    echo "\n🎉 Migration erfolgreich abgeschlossen!\n";
    echo "📊 Statistiken:\n";
    echo "   - Links-Tabelle: ✅ Erstellt\n";
    echo "   - Performance-Indizes: ✅ Erstellt\n";
    echo "   - Beispiel-Links: {$linkCount} erstellt\n";
    echo "\n💡 Nächste Schritte:\n";
    echo "   1. Gehe zu create-links.php um Links zu verwalten\n";
    echo "   2. Schaue dir dein Profil mit Links an\n";
    echo "   3. Teile deine Profil-URL mit anderen!\n\n";
    
} catch (Exception $e) {
    echo "❌ Fehler bei der Migration: " . $e->getMessage() . "\n";
    exit(1);
}
?>