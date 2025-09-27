<?php

// Konfiguration laden
require_once __DIR__ . '/../app.php';

// Username aus GET-Parameter abrufen
$requestedUsername = $_GET['username'] ?? '';
$user = null;
$message = '';
$messageType = '';

if (empty($requestedUsername)) {
    $message = "Kein Username angegeben. Bitte verwenden Sie: profil.php?username=USERNAME";
    $messageType = 'error';
} else {
    // Benutzer aus Datenbank laden
    $databasePath = __DIR__ . '/../database/bitree.sqlite';
    
    try {
        if (!file_exists($databasePath)) {
            throw new Exception("Datenbank nicht gefunden.");
        }

        $pdo = new PDO("sqlite:$databasePath");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Benutzer suchen
        $stmt = $pdo->prepare("SELECT id, uid, username, name, email, img, created_at FROM users WHERE username = ?");
        $stmt->execute([strtoupper($requestedUsername)]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            $message = "Benutzer '$requestedUsername' nicht gefunden.";
            $messageType = 'error';
        } else {
                        // Links des Benutzers laden
            try {
                $stmt = $pdo->prepare("SELECT title, url, description, icon, category, clicks, product_price, is_affiliate, product_image FROM user_links WHERE user_id = ? AND is_active = 1 ORDER BY position ASC");
                $stmt->execute([$user['id']]);
                $links = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                // Fallback wenn user_links Tabelle nicht existiert
                $links = [];
            }
        }

    } catch (Exception $e) {
        $message = "Fehler beim Laden des Profils: " . htmlspecialchars($e->getMessage());
        $messageType = 'error';
    }
}

// Session prüfen für erweiterte Funktionen
// session_start();
$isLoggedIn = isset($_SESSION['user_id']);
$isOwnProfile = $isLoggedIn && isset($_SESSION['username']) && strtoupper($_SESSION['username']) === strtoupper($requestedUsername);
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $user ? htmlspecialchars($user['name']) . ' - @' . htmlspecialchars($user['username']) : 'Profil'; ?> | Bitree</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body{
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        main {

            min-height: 100vh;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .profile-container {
            /* background: rgba(255, 255, 255, 0.95); */
            /* backdrop-filter: blur(10px);
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1); */
            max-width: 480px;
            width: 100%;
            padding: 40px 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        /* .profile-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2, #667eea);
            background-size: 200% 100%;
            animation: gradientShift 3s ease-in-out infinite;
        }

        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        } */

        .profile-avatar {
            width: 8rem;
            height: 8rem;
            border-radius: 16rem;
            margin: 0 auto 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            font-weight: bold;
            color: white;
            overflow: hidden;
            position: relative;
            outline: 4px solid rgba(0, 0, 0, 0.1);
            outline-offset: 2px;
        }

        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-name {
            font-size: 28px;
            font-weight: 700;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 8px;
            line-height: 1.2;
        }

        .profile-username {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.6);
            font-weight: 400;
            margin-bottom: 32px;
        }

        .links-container {
            display: flex;
            flex-direction: column;
            gap: .75rem;
            margin-bottom: 32px;
        }

        .profile-link {
            display: block;
            text-decoration: none;
            padding: 16px 24px;
            background: white;
            color: #333;
            font-weight: 500;
            font-size: 16px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .profile-link::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
            transition: left 0.5s;
        }

        .profile-link:hover::before {
            left: 100%;
        }

        .profile-link:hover {
            border-color: #667eea;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.15);
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .link-content {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .link-icon {
            font-size: 22px;
            width: 28px;
            text-align: center;
        }

        .link-text {
            flex: 1;
            text-align: left;
        }

        .link-title {
            font-weight: 700;
            font-size: 16px;
            margin-bottom: 2px;
        }

        .link-description {
            font-size: 14px;
            opacity: 0.8;
            font-weight: 400;
        }

        .profile-link:hover .link-description {
            opacity: 0.9;
        }

        .link-arrow {
            font-size: 18px;
            opacity: 0.6;
            transition: all 0.3s ease;
        }

        .profile-link:hover .link-arrow {
            opacity: 1;
            transform: translateX(4px);
        }

        /* Produktbild Styling */
        .product-image {
            width: 4rem;
            height: 4rem;
            overflow: hidden;
            flex-shrink: 0;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        /* Preis-Styling */
        .product-price {
            color: #10b981;
            font-weight: 700;
            font-size: 14px;
            margin-left: 8px;
            padding: 2px 8px;
            background: rgba(16, 185, 129, 0.1);
            border-radius: 12px;
            white-space: nowrap;
        }
        
        .profile-link:hover .product-price {
            background: rgba(255, 255, 255, 0.2);
            color: rgba(255, 255, 255, 0.9);
        }
        
        /* Affiliate-Badge */
        .affiliate-badge {
            font-size: 16px;
            margin-left: 6px;
            opacity: 0.8;
        }
        
        /* Kategorie-spezifische Styles */
        .profile-link.category-social {
            border-left: 4px solid #667eea;
        }
        
        .profile-link.category-social:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .profile-link.category-info {
            border-left: 4px solid #f093fb;
        }
        
        .profile-link.category-info:hover {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        
        .profile-link.category-produkt {
            border-left: 4px solid #4facfe;
        }
        
        .profile-link.category-produkt:hover {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        
        /* Responsiveness für Produktlinks */
        @media (max-width: 600px) {
            .product-image {
                width: 40px;
                height: 40px;
            }
            
            .product-price {
                font-size: 12px;
                margin-left: 4px;
                padding: 1px 6px;
            }
        }

        .no-links {
            padding: 40px 20px;
            color: #666;
            font-style: italic;
        }

        .profile-footer {
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px solid #f0f0f0;
            display: flex;
            justify-content: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .footer-link {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 20px;
            background: rgba(102, 126, 234, 0.1);
            transition: all 0.3s ease;
        }

        .footer-link:hover {
            background: rgba(102, 126, 234, 0.2);
            transform: translateY(-1px);
        }

        .error-container {
            background: white;
            border-radius: 24px;
            padding: 40px 30px;
            text-align: center;
            max-width: 480px;
            width: 100%;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }

        .error-icon {
            font-size: 48px;
            margin-bottom: 16px;
        }

        .error-message {
            color: #666;
            font-size: 18px;
            margin-bottom: 24px;
        }

        @media (max-width: 600px) {
            body {
                padding: 16px;
                align-items: flex-start;
                padding-top: 40px;
            }
            
            .profile-container {
                padding: 32px 24px;
            }
            
            .profile-avatar {
                width: 100px;
                height: 100px;
                font-size: 40px;
            }
            
            .profile-name {
                font-size: 24px;
            }
            
            .profile-link {
                padding: 14px 20px;
            }
            
            .link-content {
                gap: 10px;
            }
        }

        /* Pulse animation für Avatar ohne Bild */
        .avatar-pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { box-shadow: 0 8px 32px rgba(102, 126, 234, 0.3); }
            50% { box-shadow: 0 8px 32px rgba(102, 126, 234, 0.5); }
            100% { box-shadow: 0 8px 32px rgba(102, 126, 234, 0.3); }
        }
    </style>
</head>
<body>
  <main>
    <?php if ($message): ?>
        <div class="error-container">
            <div class="error-icon">�</div>
            <div class="error-message"><?php echo htmlspecialchars($message); ?></div>
            <div class="profile-footer">
                <a href="index.php" class="footer-link">👥 Alle Benutzer</a>
                <?php if ($isLoggedIn): ?>
                    <a href="dashboard.php" class="footer-link">🏠 Dashboard</a>
                <?php endif; ?>
            </div>
        </div>
    <?php elseif ($user): ?>
        <div class="profile-container">
            <!-- Profilbild -->
            <div class="profile-avatar <?php echo (!$user['img'] || !file_exists(__DIR__ . '/' . $user['img'])) ? 'avatar-pulse' : ''; ?>">
                <?php if ($user['img'] && file_exists(__DIR__ . '/' . $user['img'])): ?>
                    <img src="<?php echo htmlspecialchars($user['img']); ?>" alt="<?php echo htmlspecialchars($user['name']); ?>">
                <?php else:
                    $nameParts = explode(' ', $user['name']);
                    $initials = '';
                    foreach ($nameParts as $part) {
                        if (!empty($part)) {
                            $initials .= strtoupper($part[0]);
                        }
                    }
                    $initials = substr($initials, 0, 2);
                    echo htmlspecialchars($initials);
                endif; ?>
            </div>

            <!-- Name und Username -->
            <h1 class="profile-name"><?php echo htmlspecialchars($user['name']); ?></h1>
            <p class="profile-username">@<?php echo htmlspecialchars($user['username']); ?></p>

            <!-- Links -->
            <div class="links-container">
                <?php if (!empty($links)): ?>
                    <?php foreach ($links as $link): ?>
                        <a href="link-redirect.php?id=<?php echo $user['id']; ?>&url=<?php echo urlencode($link['url']); ?>" 
                           class="profile-link category-<?php echo strtolower($link['category'] ?? 'info'); ?>" 
                           target="_blank" 
                           rel="noopener noreferrer">
                            <div class="link-content">
                                <?php if (!empty($link['product_image']) && $link['category'] === 'Produkt'): ?>
                                    <div class="product-image">
                                        <img src="<?php echo htmlspecialchars($link['product_image']); ?>" 
                                             alt="<?php echo htmlspecialchars($link['title']); ?>" 
                                             onerror="this.parentElement.innerHTML='🖼️'; this.parentElement.className='link-icon';">
                                    </div>
                                <?php else: ?>
                                    <span class="link-icon"><?php echo htmlspecialchars($link['icon'] ?: '🌐'); ?></span>
                                <?php endif; ?>
                                <div class="link-text">
                                    <div class="link-title">
                                        <?php echo htmlspecialchars($link['title']); ?>
                                        <?php if (!empty($link['product_price']) && $link['category'] === 'Produkt'): ?>
                                            <span class="product-price"><?php echo htmlspecialchars($link['product_price']); ?></span>
                                        <?php endif; ?>
                                        <?php if ($link['is_affiliate'] && $link['category'] === 'Produkt'): ?>
                                            <span class="affiliate-badge">💰</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($link['description']): ?>
                                        <div class="link-description"><?php echo htmlspecialchars($link['description']); ?></div>
                                    <?php endif; ?>
                                </div>
                                <span class="link-arrow">→</span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-links">
                        <?php if ($isOwnProfile): ?>
                            Noch keine Links erstellt.<br>
                            <a href="create-links.php" style="color: #667eea; text-decoration: none; font-weight: 600;">Jetzt Links hinzufügen →</a>
                        <?php else: ?>
                            Dieser Benutzer hat noch keine Links geteilt.
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Footer -->
            <div class="profile-footer">
                <?php if ($isOwnProfile): ?>
                    <a href="create-links.php" class="footer-link">🔗 Links verwalten</a>
                    <a href="profil-edit.php" class="footer-link">✏️ Profil bearbeiten</a>
                    <a href="dashboard.php" class="footer-link">🏠 Dashboard</a>
                <?php else: ?>
                    <?php if (!$isLoggedIn): ?>
                        <a href="register.php" class="footer-link">📝 Kostenloses Profil erstellen</a>
                    <?php endif; ?>
                    <a href="index.php" class="footer-link">👥 Weitere Profile</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <script>
        // Smooth scroll für bessere UX
        document.querySelectorAll('.profile-link').forEach(link => {
            link.addEventListener('click', function(e) {
                // Kurze Verzögerung für Hover-Effekt
                e.preventDefault();
                const url = this.href;
                
                setTimeout(() => {
                    window.open(url, '_blank', 'noopener,noreferrer');
                }, 150);
            });
        });

        // Link-Titel für bessere Zugänglichkeit
        document.querySelectorAll('.profile-link').forEach(link => {
            const title = link.querySelector('.link-title').textContent;
            const description = link.querySelector('.link-description');
            const descText = description ? description.textContent : '';
            
            link.setAttribute('title', `${title}${descText ? ' - ' + descText : ''}`);
        });

        // Keyboard Navigation
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                // Optional: Zurück zur Startseite
                // window.location.href = 'index.php';
            }
        });

        // Preload hover effects
        const style = document.createElement('style');
        style.textContent = `
            .profile-link:hover {
                will-change: transform, box-shadow;
            }
        `;
        document.head.appendChild(style);
    </script>

    </main>

<footer>
  <p>&copy; <?php echo date("Y"); ?>  <?= getConfig('app.name'); ?> . Alle Rechte vorbehalten.</p>
</footer>

</body>
</html>