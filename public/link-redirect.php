<?php
$userId = (int)($_GET['id'] ?? 0);
$url = $_GET['url'] ?? '';

if ($userId && $url) {
    try {
        $pdo = new PDO("sqlite:" . __DIR__ . '/../database/bitree.sqlite');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Klick-Counter erhöhen
        $stmt = $pdo->prepare("UPDATE user_links SET clicks = clicks + 1 WHERE user_id = ? AND url = ?");
        $stmt->execute([$userId, $url]);
        
        // Redirect
        header('Location: ' . $url);
        exit;
        
    } catch (Exception $e) {
        // Bei Fehler trotzdem weiterleiten
        header('Location: ' . $url);
        exit;
    }
}

// Fallback
header('Location: index.php');
exit;
?>