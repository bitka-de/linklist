<?php
try {
    // Datenbankverbindung
    $db = new SQLite3('links.db');
    
    // Prüfen ob Spalte bereits existiert
    $result = $db->query("PRAGMA table_info(user_links)");
    $columns = [];
    while ($row = $result->fetchArray()) {
        $columns[] = $row['name'];
    }
    
    if (!in_array('product_image', $columns)) {
        $db->exec("ALTER TABLE user_links ADD COLUMN product_image TEXT");
        echo "✅ Spalte 'product_image' wurde hinzugefügt\n";
    } else {
        echo "ℹ️ Spalte 'product_image' existiert bereits\n";
    }
    
    $db->close();
    echo "🎉 Produktbild-Migration erfolgreich abgeschlossen!\n";
    
} catch (Exception $e) {
    echo "❌ Fehler: " . $e->getMessage() . "\n";
}
?>