<?php
/**
 * Update: Category-Spalte zur user_links Tabelle hinzufügen
 */

$databasePath = __DIR__ . '/database/bitree.sqlite';

echo "🔄 Füge Category-Spalte zur Links-Tabelle hinzu...\n\n";

try {
    if (!file_exists($databasePath)) {
        throw new Exception("Datenbank nicht gefunden.");
    }

    $pdo = new PDO("sqlite:$databasePath");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Prüfen ob Category-Spalte bereits existiert
    $stmt = $pdo->query("PRAGMA table_info(user_links)");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $hasCategoryColumn = false;
    foreach ($columns as $column) {
        if ($column['name'] === 'category') {
            $hasCategoryColumn = true;
            break;
        }
    }
    
    if ($hasCategoryColumn) {
        echo "✅ Category-Spalte existiert bereits.\n";
    } else {
        echo "➕ Füge Category-Spalte hinzu...\n";
        $pdo->exec("ALTER TABLE user_links ADD COLUMN category TEXT DEFAULT 'info'");
        echo "✅ Category-Spalte wurde hinzugefügt.\n";
        
        // Bestehende Links mit Standard-Kategorien aktualisieren
        echo "🏷️  Aktualisiere bestehende Links mit Kategorien...\n";
        
        // Social Media Links
        $pdo->exec("UPDATE user_links SET category = 'social' WHERE 
                   LOWER(title) LIKE '%github%' OR 
                   LOWER(title) LIKE '%linkedin%' OR 
                   LOWER(title) LIKE '%twitter%' OR 
                   LOWER(title) LIKE '%instagram%' OR 
                   LOWER(title) LIKE '%facebook%' OR
                   LOWER(url) LIKE '%github.com%' OR
                   LOWER(url) LIKE '%linkedin.com%' OR
                   LOWER(url) LIKE '%twitter.com%' OR
                   LOWER(url) LIKE '%instagram.com%' OR
                   LOWER(url) LIKE '%facebook.com%'");
        
        // Produkt Links
        $pdo->exec("UPDATE user_links SET category = 'product' WHERE 
                   LOWER(title) LIKE '%shop%' OR 
                   LOWER(title) LIKE '%store%' OR 
                   LOWER(title) LIKE '%buy%' OR 
                   LOWER(title) LIKE '%product%' OR
                   LOWER(description) LIKE '%buy%' OR
                   LOWER(description) LIKE '%shop%' OR
                   LOWER(description) LIKE '%product%'");
        
        echo "✅ Bestehende Links wurden kategorisiert.\n";
    }
    
    // Statistiken anzeigen
    $stmt = $pdo->query("SELECT category, COUNT(*) as count FROM user_links GROUP BY category");
    $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "\n📊 Kategorie-Statistiken:\n";
    foreach ($stats as $stat) {
        $categoryNames = [
            'social' => '🔗 Social Media',
            'info' => '📄 Info Links',
            'product' => '🛒 Produkt Links'
        ];
        $categoryName = $categoryNames[$stat['category']] ?? $stat['category'];
        echo "   - {$categoryName}: {$stat['count']} Links\n";
    }
    
    echo "\n🎉 Category-Update erfolgreich abgeschlossen!\n";
    
} catch (Exception $e) {
    echo "❌ Fehler beim Update: " . $e->getMessage() . "\n";
    exit(1);
}
?>