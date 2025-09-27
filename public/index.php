<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bitree - Benutzerliste</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <div class="header">
        <h1>🌳 Bitree Benutzerverwaltung</h1>
        <p>Übersicht aller registrierten Benutzer</p>
    </div>

    <?php
    // Datenbankverbindung
    $databasePath = __DIR__ . '/../database/bitree.sqlite';

    try {
        // Prüfen ob Datenbank existiert
        if (!file_exists($databasePath)) {
            throw new Exception("Datenbank nicht gefunden. Bitte führen Sie zuerst first-run.php aus.");
        }

        $pdo = new PDO("sqlite:$databasePath");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Benutzer-Statistiken abrufen
        $statsQuery = "SELECT COUNT(*) as total_users FROM users";
        $statsStmt = $pdo->query($statsQuery);
        $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

        echo '<div class="stats">';
        echo '<h2>📊 Statistiken</h2>';
        echo '<p>Gesamt registrierte Benutzer: <strong>' . $stats['total_users'] . '</strong></p>';
        echo '</div>';

        // Alle Benutzer abrufen
        $query = "SELECT uid, username, name, email, img, created_at FROM users ORDER BY created_at DESC";
        $stmt = $pdo->query($query);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($users)) {
            echo '<div class="error">Keine Benutzer gefunden. Führen Sie first-run.php aus, um Beispieldaten zu erstellen.</div>';
        } else {
            echo '<div class="user-grid">';
            
            foreach ($users as $user) {
                // Initialen für Avatar generieren
                $nameParts = explode(' ', $user['name']);
                $initials = '';
                foreach ($nameParts as $part) {
                    if (!empty($part)) {
                        $initials .= strtoupper($part[0]);
                    }
                }
                $initials = substr($initials, 0, 2); // Max 2 Buchstaben

                // Datum formatieren
                $createdAt = date('d.m.Y H:i', strtotime($user['created_at']));

                echo '<div class="user-card">';
                echo '  <div class="user-header">';
                echo '    <div class="user-avatar">' . htmlspecialchars($initials) . '</div>';
                echo '    <div class="user-info">';
                echo '      <h3><a href="profil.php?username=' . urlencode($user['username']) . '" style="text-decoration: none; color: inherit;">' . htmlspecialchars($user['name']) . '</a></h3>';
                echo '      <div class="uid">UID: ' . htmlspecialchars($user['uid']) . '</div>';
                echo '    </div>';
                echo '  </div>';
                
                echo '  <div class="user-details">';
                echo '    <div class="detail-row">';
                echo '      <span class="detail-label">Username:</span>';
                echo '      <span class="detail-value"><a href="profil.php?username=' . urlencode($user['username']) . '" style="text-decoration: none; color: #667eea;">@' . htmlspecialchars($user['username']) . '</a></span>';
                echo '    </div>';
                echo '    <div class="detail-row">';
                echo '      <span class="detail-label">E-Mail:</span>';
                echo '      <span class="detail-value">' . htmlspecialchars($user['email']) . '</span>';
                echo '    </div>';
                echo '    <div class="detail-row">';
                echo '      <span class="detail-label">Profilbild:</span>';
                echo '      <span class="detail-value">' . ($user['img'] ? htmlspecialchars($user['img']) : 'Nicht gesetzt') . '</span>';
                echo '    </div>';
                echo '    <div class="detail-row">';
                echo '      <span class="detail-label">Registriert:</span>';
                echo '      <span class="detail-value">' . $createdAt . '</span>';
                echo '    </div>';
                echo '    <div class="detail-row" style="margin-top: 15px; padding-top: 10px; border-top: 1px solid #eee;">';
                echo '      <a href="profil.php?username=' . urlencode($user['username']) . '" style="background: #667eea; color: white; padding: 8px 15px; text-decoration: none; border-radius: 5px; font-size: 12px; display: inline-block;">👤 Profil anzeigen</a>';
                echo '    </div>';
                echo '  </div>';
                echo '</div>';
            }
            
            echo '</div>';
        }

    } catch (Exception $e) {
        echo '<div class="error">Fehler: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
    ?>

    <div style="text-align: center; margin-top: 30px; padding: 20px; color: #666;">
        <p>© 2025 Bitree Benutzerverwaltung</p>
    </div>
</body>
</html>