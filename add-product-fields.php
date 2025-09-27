<?php
/**
 * Migration: Produktlink-Felder zur user_links Tabelle hinzufügen
 */

$databasePath = __DIR__ . '/database/bitree.sqlite';

echo "🛒 Füge Produktlink-Felder zur Links-Tabelle hinzu...\n\n";

try {
    if (!file_exists($databasePath)) {
        throw new Exception("Datenbank nicht gefunden.");
    }

    $pdo = new PDO("sqlite:$databasePath");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Prüfen welche Spalten bereits existieren
    $stmt = $pdo->query("PRAGMA table_info(user_links)");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $existingColumns = array_column($columns, 'name');
    echo "Bestehende Spalten: " . implode(', ', $existingColumns) . "\n\n";
    
    $newColumns = [
        'product_price' => 'TEXT DEFAULT NULL',
        'is_affiliate' => 'INTEGER DEFAULT 0'
    ];
    
    foreach ($newColumns as $columnName => $definition) {
        if (!in_array($columnName, $existingColumns)) {
            echo "➕ Füge Spalte '{$columnName}' hinzu...\n";
            $pdo->exec("ALTER TABLE user_links ADD COLUMN {$columnName} {$definition}");
            echo "✅ Spalte '{$columnName}' wurde hinzugefügt.\n";
        } else {
            echo "✅ Spalte '{$columnName}' existiert bereits.\n";
        }
    }
    
    echo "\n🎉 Produktlink-Migration erfolgreich abgeschlossen!\n";
    echo "Neue Felder verfügbar:\n";
    echo "  - product_price: Für Produktpreise\n";
    echo "  - is_affiliate: Für Affiliate-Link Markierung (0/1)\n\n";
    
} catch (Exception $e) {
    echo "❌ Fehler bei der Migration: " . $e->getMessage() . "\n";
    exit(1);
}
?>