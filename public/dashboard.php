<?php
require_once __DIR__ . '/../app.php';

// Prüfen ob eingeloggt
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Logout verarbeiten
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php?message=logout');
    exit;
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= getConfig('app.name'); ?> - Dashboard</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>
    <div class="header">
        <div class="user-info">
            <?php
            // Aktuelle Benutzerdaten aus der Datenbank abrufen für Profilbild
            $currentUserImg = null;
            try {
                $pdo = new PDO("sqlite:" . __DIR__ . '/../database/bitree.sqlite');
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $stmt = $pdo->prepare("SELECT img FROM users WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $userData = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($userData) {
                    $currentUserImg = $userData['img'];
                }
            } catch (Exception $e) {
                // Bei Fehler verwenden wir nur Initialen
            }

            $nameParts = explode(' ', $_SESSION['user_name']);
            $initials = '';
            foreach ($nameParts as $part) {
                if (!empty($part)) {
                    $initials .= strtoupper($part[0]);
                }
            }
            $initials = substr($initials, 0, 2);
            ?>
            <div class="user-avatar">
                <?php if ($currentUserImg && file_exists(__DIR__ . '/' . $currentUserImg)): ?>
                    <img src="<?php echo htmlspecialchars($currentUserImg); ?>" alt="Profilbild" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                <?php else: ?>
                    <?php echo htmlspecialchars($initials); ?>
                <?php endif; ?>
            </div>
            <div>
                <h2 style="margin: 0;">Willkommen, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h2>
                <p style="margin: 5px 0 0 0; opacity: 0.9;">UID: <?php echo htmlspecialchars($_SESSION['user_uid']); ?></p>
            </div>
        </div>
        <a href="?logout=1" class="logout-btn" onclick="return confirm('Möchten Sie sich wirklich abmelden?')">
            🚪 Abmelden
        </a>
    </div>

    <?php
    // Datenbank-Statistiken abrufen
    $databasePath = __DIR__ . '/../database/bitree.sqlite';
    $stats = [];
    
    try {
        $pdo = new PDO("sqlite:$databasePath");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Gesamtzahl Benutzer
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
        $stats['total_users'] = $stmt->fetchColumn();
        
        // Benutzer heute registriert
        $stmt = $pdo->query("SELECT COUNT(*) as today FROM users WHERE DATE(created_at) = DATE('now')");
        $stats['today_users'] = $stmt->fetchColumn();
        
        // Session-Dauer berechnen
        $sessionDuration = time() - $_SESSION['login_time'];
        
    } catch (Exception $e) {
        $stats = ['total_users' => 0, 'today_users' => 0];
        $sessionDuration = 0;
    }
    ?>

    <div class="quick-stats">
        <div class="stat-item">
            <span class="stat-number"><?php echo $stats['total_users']; ?></span>
            <span class="stat-label">Benutzer gesamt</span>
        </div>
        <div class="stat-item">
            <span class="stat-number"><?php echo $stats['today_users']; ?></span>
            <span class="stat-label">Heute registriert</span>
        </div>
        <div class="stat-item">
            <span class="stat-number"><?php echo gmdate('H:i', $sessionDuration); ?></span>
            <span class="stat-label">Session-Zeit</span>
        </div>
    </div>

    <div class="dashboard-grid">
        <div class="card">
            <h3>👤 Mein Profil</h3>
            <div class="user-details">
                <div class="detail-row">
                    <span class="detail-label">UID:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($_SESSION['user_uid']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Username:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Name:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">E-Mail:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($_SESSION['user_email']); ?></span>
                </div>
            </div>
            <a href="profil-edit.php" class="action-btn">✏️ Profil bearbeiten</a>
            <a href="create-links.php" class="action-btn">🔗 Links verwalten</a>
        </div>

        <div class="card">
            <h3>🔒 Session-Informationen</h3>
            <div class="session-info">
                <div class="detail-row">
                    <span class="detail-label">Angemeldet seit:</span>
                    <span class="detail-value"><?php echo date('d.m.Y H:i', $_SESSION['login_time']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Session-Dauer:</span>
                    <span class="detail-value"><?php echo gmdate('H:i:s', $sessionDuration); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Session-ID:</span>
                    <span class="detail-value" style="word-break: break-all;"><?php echo substr(session_id(), 0, 10); ?>...</span>
                </div>
            </div>
        </div>

        <div class="card">
            <h3>⚡ Schnellaktionen</h3>
            <a href="create-links.php" class="action-btn">🔗 Meine Links verwalten</a>
            <a href="index.php" class="action-btn">👥 Alle Benutzer anzeigen</a>
            <a href="register.php" class="action-btn">➕ Neuen Benutzer anlegen</a>
            <a href="#" class="action-btn" onclick="alert('Passwort ändern noch nicht implementiert')">🔑 Passwort ändern</a>
            <a href="#" class="action-btn" onclick="alert('Profil-Export noch nicht implementiert')">📄 Profil exportieren</a>
        </div>
    </div>

    <div style="text-align: center; margin-top: 30px; padding: 20px; color: #666;">
        <p>© 2025 <?= getConfig('app.name'); ?> Benutzerverwaltung | Eingeloggt als: <?= htmlspecialchars($_SESSION['username']); ?></p>
    </div>

    <script>
        // Session-Timer aktualisieren
        let sessionStart = <?php echo $_SESSION['login_time']; ?>;
        
        function updateSessionTime() {
            let now = Math.floor(Date.now() / 1000);
            let duration = now - sessionStart;
            let hours = Math.floor(duration / 3600);
            let minutes = Math.floor((duration % 3600) / 60);
            let seconds = duration % 60;
            
            let timeString = 
                (hours < 10 ? '0' : '') + hours + ':' +
                (minutes < 10 ? '0' : '') + minutes + ':' +
                (seconds < 10 ? '0' : '') + seconds;
            
            document.querySelector('.stat-item:nth-child(3) .stat-number').textContent = timeString;
        }
        
        // Timer alle Sekunde aktualisieren
        setInterval(updateSessionTime, 1000);
        
        // Warnung vor Sitzungsablauf (optional)
        setTimeout(function() {
            if (confirm('Ihre Sitzung läuft seit über einer Stunde. Möchten Sie aktiv bleiben?')) {
                // AJAX-Request senden um Session zu verlängern (hier nur Alert)
                alert('Session verlängert!');
            }
        }, 3600000); // 1 Stunde
    </script>
</body>
</html>