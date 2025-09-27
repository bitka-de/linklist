<?php
try {
    // Datenbankverbindung zur korrekten bitree.sqlite Datenbank
    $databasePath = __DIR__ . '/database/bitree.sqlite';
    $pdo = new PDO("sqlite:$databasePath");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "🔄 Erweitere Datenbank für Produktlink-Features...\n";
    
    // Prüfen welche Spalten bereits existieren
    $result = $pdo->query("PRAGMA table_info(user_links)");
    $columns = [];
    while ($row = $result->fetch()) {
        $columns[] = $row['name'];
    }
    
    echo "📋 Vorhandene Spalten: " . implode(', ', $columns) . "\n";
    
    // Fehlende Spalten hinzufügen
    $alterations = [
        'category' => "ALTER TABLE user_links ADD COLUMN category TEXT DEFAULT 'info'",
        'product_price' => "ALTER TABLE user_links ADD COLUMN product_price TEXT DEFAULT NULL",
        'is_affiliate' => "ALTER TABLE user_links ADD COLUMN is_affiliate INTEGER DEFAULT 0", 
        'product_image' => "ALTER TABLE user_links ADD COLUMN product_image TEXT DEFAULT NULL"
    ];
    
    foreach ($alterations as $columnName => $sql) {
        if (!in_array($columnName, $columns)) {
            $pdo->exec($sql);
            echo "✅ Spalte '$columnName' wurde hinzugefügt\n";
        } else {
            echo "ℹ️ Spalte '$columnName' existiert bereits\n";
        }
    }
    
    echo "\n🎉 Produktlink-Migration erfolgreich abgeschlossen!\n";
    echo "💾 Datenbankpfad: $databasePath\n";
    
} catch (Exception $e) {
    echo "❌ Fehler: " . $e->getMessage() . "\n";
}
?>