<?php
session_start();

// Login-Prüfung
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$databasePath = __DIR__ . '/../database/bitree.sqlite';
$success = '';
$error = '';

// Social Media Plattformen ZUERST definieren
$socialMediaPlatforms = [
    'instagram' => [
        'name' => 'Instagram',
        'icon' => '📷',
        'url_pattern' => 'https://instagram.com/{username}',
        'placeholder' => 'Dein Instagram Username'
    ],
    'facebook' => [
        'name' => 'Facebook',
        'icon' => '📘',
        'url_pattern' => 'https://facebook.com/{username}',
        'placeholder' => 'Dein Facebook Username'
    ],
    'twitter' => [
        'name' => 'Twitter/X',
        'icon' => '🐦',
        'url_pattern' => 'https://twitter.com/{username}',
        'placeholder' => 'Dein Twitter Handle (ohne @)'
    ],
    'linkedin' => [
        'name' => 'LinkedIn',
        'icon' => '💼',
        'url_pattern' => 'https://linkedin.com/in/{username}',
        'placeholder' => 'Dein LinkedIn Username'
    ],
    'youtube' => [
        'name' => 'YouTube',
        'icon' => '📺',
        'url_pattern' => 'https://youtube.com/@{username}',
        'placeholder' => 'Dein YouTube Channel Name'
    ],
    'tiktok' => [
        'name' => 'TikTok',
        'icon' => '🎵',
        'url_pattern' => 'https://tiktok.com/@{username}',
        'placeholder' => 'Dein TikTok Username'
    ],
    'github' => [
        'name' => 'GitHub',
        'icon' => '👨‍💻',
        'url_pattern' => 'https://github.com/{username}',
        'placeholder' => 'Dein GitHub Username'
    ],
    'discord' => [
        'name' => 'Discord',
        'icon' => '🎮',
        'url_pattern' => 'https://discord.com/users/{username}',
        'placeholder' => 'Deine Discord User ID'
    ],
    'telegram' => [
        'name' => 'Telegram',
        'icon' => '✈️',
        'url_pattern' => 'https://t.me/{username}',
        'placeholder' => 'Dein Telegram Username'
    ],
    'whatsapp' => [
        'name' => 'WhatsApp',
        'icon' => '💬',
        'url_pattern' => 'https://wa.me/{username}',
        'placeholder' => 'Deine Telefonnummer (mit Ländercode)'
    ]
];

// Standardwerte initialisieren
$userLinks = [];
$stats = ['total_links' => 0, 'total_clicks' => 0];

try {
    $pdo = new PDO("sqlite:$databasePath");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Form-Verarbeitung
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_social_link':
                $platform = trim($_POST['social_platform'] ?? '');
                $username = trim($_POST['social_username'] ?? '');
                $displayName = trim($_POST['social_display_name'] ?? '');
                
                if (empty($platform) || empty($username)) {
                    $error = "Plattform und Username sind Pflichtfelder!";
                } else if (!isset($socialMediaPlatforms[$platform])) {
                    $error = "Unbekannte Social Media Plattform!";
                } else {
                    $platformData = $socialMediaPlatforms[$platform];
                    
                    // URL generieren
                    $url = str_replace('{username}', urlencode($username), $platformData['url_pattern']);
                    $title = !empty($displayName) ? $displayName : $platformData['name'];
                    $icon = $platformData['icon'];
                    $category = 'social';
                    $description = "Folge mir auf " . $platformData['name'];
                    
                    // Position ermitteln
                    $positionStmt = $pdo->prepare("SELECT MAX(position) + 1 as next_pos FROM user_links WHERE user_id = ?");
                    $positionStmt->execute([$_SESSION['user_id']]);
                    $position = $positionStmt->fetchColumn() ?: 1;
                    
                    // Link hinzufügen
                    $stmt = $pdo->prepare("INSERT INTO user_links (user_id, title, url, description, icon, category, position) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    if ($stmt->execute([$_SESSION['user_id'], $title, $url, $description, $icon, $category, $position])) {
                        $success = "Social Media Link für {$platformData['name']} erfolgreich hinzugefügt!";
                    }
                }
                break;
                
        case 'add_product_link':
            $name = trim($_POST['product_name'] ?? '');
            $url = trim($_POST['product_url'] ?? '');
            $price = trim($_POST['product_price'] ?? '');
            $description = trim($_POST['product_description'] ?? '');
            $is_affiliate = isset($_POST['is_affiliate']) ? 1 : 0;
            $image_path = '';
            
            // Bildupload verarbeiten
            if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['product_image'];
                $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                $maxSize = 5 * 1024 * 1024; // 5MB
                
                // Validierung
                if (!in_array($file['type'], $allowedTypes)) {
                    $error = "Nur JPEG, PNG, GIF und WebP Bilder sind erlaubt!";
                    break;
                }
                
                if ($file['size'] > $maxSize) {
                    $error = "Bild ist zu groß! Maximum 5MB erlaubt.";
                    break;
                }
                
                // Einzigartigen Dateinamen generieren
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'product_' . uniqid() . '_' . time() . '.' . $extension;
                $uploadPath = 'uploads/' . $filename;
                $fullPath = __DIR__ . '/' . $uploadPath;
                
                // Bild hochladen
                if (move_uploaded_file($file['tmp_name'], $fullPath)) {
                    $image_path = $uploadPath;
                } else {
                    $error = "Fehler beim Hochladen des Bildes!";
                    break;
                }
            }
            
            if (empty($name) || empty($url)) {
                $error = "Name und URL sind erforderlich!";
                break;
            }
            
            // Icon basierend auf Affiliate-Status
            $icon = $is_affiliate ? '💰' : '🛒';
            
            // Produkt-Link zur Datenbank hinzufügen
            $stmt = $pdo->prepare("INSERT INTO user_links (user_id, title, url, icon, category, product_price, is_affiliate, product_image, description, position) VALUES (?, ?, ?, ?, 'Produkt', ?, ?, ?, ?, ?)");
            
            // Position bestimmen
            $positionStmt = $pdo->prepare("SELECT MAX(position) + 1 as next_pos FROM user_links WHERE user_id = ?");
            $positionStmt->execute([$_SESSION['user_id']]);
            $positionResult = $positionStmt->fetch(PDO::FETCH_ASSOC);
            $position = $positionResult['next_pos'] ?? 1;
            
            $stmt->execute([$_SESSION['user_id'], $name, $url, $icon, $price, $is_affiliate, $image_path, $description, $position]);
            
            $stmt->execute([$_SESSION['user_id'], $name, $url, $icon, $price, $is_affiliate, $image_path, $description, $position]);
            
            if ($stmt) {
                $success = "Produktlink erfolgreich hinzugefügt!";
            } else {
                $error = "Fehler beim Hinzufügen des Produktlinks!";
            }
            break;            case 'add_link':
                $title = trim($_POST['title'] ?? '');
                $url = trim($_POST['url'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $icon = trim($_POST['icon'] ?? '🌐');
                $category = trim($_POST['category'] ?? 'info');
                
                if (empty($title) || empty($url)) {
                    $error = "Titel und URL sind Pflichtfelder!";
                } else {
                    // URL-Validierung
                    if (!preg_match('/^https?:\/\//', $url)) {
                        $url = 'https://' . $url;
                    }
                    
                    // Position ermitteln
                    $positionStmt = $pdo->prepare("SELECT MAX(position) + 1 as next_pos FROM user_links WHERE user_id = ?");
                    $positionStmt->execute([$_SESSION['user_id']]);
                    $position = $positionStmt->fetchColumn() ?: 1;
                    
                    // Link hinzufügen
                    $stmt = $pdo->prepare("INSERT INTO user_links (user_id, title, url, description, icon, category, position) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    if ($stmt->execute([$_SESSION['user_id'], $title, $url, $description, $icon, $category, $position])) {
                        $success = "Link erfolgreich hinzugefügt!";
                    }
                }
                break;
                
            case 'update_positions':
                $positions = json_decode($_POST['positions'] ?? '[]', true);
                if ($positions && is_array($positions)) {
                    $updated = 0;
                    foreach ($positions as $position => $link_id) {
                        $stmt = $pdo->prepare("UPDATE user_links SET position = ? WHERE id = ? AND user_id = ?");
                        if ($stmt->execute([$position + 1, $link_id, $_SESSION['user_id']])) {
                            $updated++;
                        }
                    }
                    
                    // Für AJAX JSON-Response
                    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                        header('Content-Type: application/json');
                        echo json_encode(['success' => true, 'message' => "Reihenfolge von {$updated} Links aktualisiert!"]);
                        exit;
                    }
                    $success = "Reihenfolge von {$updated} Links aktualisiert!";
                }
                break;
                
            case 'delete_link':
                $link_id = (int)($_POST['link_id'] ?? 0);
                $stmt = $pdo->prepare("DELETE FROM user_links WHERE id = ? AND user_id = ?");
                $stmt->execute([$link_id, $_SESSION['user_id']]);
                $success = "Link erfolgreich gelöscht!";
                break;
                
            case 'toggle_link':
                $link_id = (int)($_POST['link_id'] ?? 0);
                $stmt = $pdo->prepare("UPDATE user_links SET is_active = 1 - is_active WHERE id = ? AND user_id = ?");
                $stmt->execute([$link_id, $_SESSION['user_id']]);
                $success = "Link-Status geändert!";
                break;
        }
    }
    
    // Benutzer-Links abrufen
    $stmt = $pdo->prepare("SELECT * FROM user_links WHERE user_id = ? ORDER BY position ASC");
    $stmt->execute([$_SESSION['user_id']]);
    $userLinks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Statistiken
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_links, COALESCE(SUM(clicks), 0) as total_clicks FROM user_links WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Datenbankfehler: " . $e->getMessage();
    
    // Fallback-Werte für Statistiken wenn Datenbankfehler auftritt
    $userLinks = [];
    $stats = ['total_links' => 0, 'total_clicks' => 0];
}

// Icon-Vorschläge
$iconSuggestions = [
    'website' => '🌐', 'instagram' => '📷', 'twitter' => '🐦', 'youtube' => '📺',
    'linkedin' => '💼', 'github' => '👨‍💻', 'email' => '📧', 'phone' => '📱',
    'whatsapp' => '💬', 'tiktok' => '🎵', 'facebook' => '👥', 'spotify' => '🎧',
    'shop' => '🛒', 'blog' => '📝', 'discord' => '🎮', 'telegram' => '✈️'
];
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Links verwalten | Bitree</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f8fafc;
            color: #1e293b;
            line-height: 1.6;
        }
        
        .container {
            max-width: 900px;
            margin: 20px auto;
            padding: 0 20px;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }
        
        .header h1 { font-size: 28px; font-weight: 700; margin-bottom: 8px; }
        .header p { opacity: 0.9; }
        
        .nav-links { margin-top: 15px; }
        .nav-links a {
            color: rgba(255,255,255,0.9);
            text-decoration: none;
            margin: 0 8px;
            padding: 8px 16px;
            border-radius: 20px;
            background: rgba(255,255,255,0.1);
            transition: all 0.3s;
            font-size: 14px;
        }
        .nav-links a:hover { background: rgba(255,255,255,0.2); transform: translateY(-1px); }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border: 1px solid #e2e8f0;
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            transition: transform 0.2s ease;
        }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        
        .stat-number { font-size: 32px; font-weight: 700; color: #667eea; margin-bottom: 5px; }
        .stat-label { color: #64748b; font-size: 14px; font-weight: 500; }
        
        .form-tabs {
            display: flex;
            background: #f1f5f9;
            border-radius: 10px;
            padding: 4px;
            margin-bottom: 25px;
            border: 1px solid #e2e8f0;
        }
        
        .tab-button {
            flex: 1;
            padding: 12px 20px;
            background: none;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.2s ease;
            color: #64748b;
        }
        .tab-button.active { background: white; color: #667eea; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        
        .form-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            margin-bottom: 25px;
        }
        
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group.full-width { grid-column: 1 / -1; }
        
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #374151; }
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .submit-btn {
            background: #667eea;
            color: white;
            padding: 14px 28px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .submit-btn:hover { background: #5a67d8; transform: translateY(-1px); }
        
        .icon-selector { display: flex; flex-wrap: wrap; gap: 8px; }
        .icon-btn {
            padding: 8px 12px;
            border: 2px solid #e5e7eb;
            background: white;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .icon-btn:hover, .icon-btn.selected { border-color: #667eea; background: #f0f4ff; }
        
        .links-list { background: white; border-radius: 12px; border: 1px solid #e2e8f0; }
        .link-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            border-bottom: 1px solid #f1f5f9;
            transition: all 0.2s;
            cursor: move;
        }
        .link-item:hover { background: #f8fafc; }
        .link-item:last-child { border-bottom: none; }
        .link-item.dragging { opacity: 0.5; transform: rotate(1deg); }
        .link-item.drag-over { border-top: 3px solid #667eea; transform: translateY(2px); }
        
        .drag-handle { color: #cbd5e0; font-size: 18px; cursor: move; }
        .drag-handle:hover { color: #667eea; }
        
        .link-icon { font-size: 24px; width: 40px; text-align: center; }
        .link-content { flex: 1; }
        .link-title { font-weight: 600; margin-bottom: 4px; display: flex; align-items: center; gap: 10px; }
        .link-url { color: #64748b; font-size: 14px; word-break: break-all; }
        .link-description { color: #9ca3af; font-size: 13px; margin-top: 4px; }
        
        .category-badge {
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 10px;
            color: white;
            font-weight: 500;
        }
        .category-social { background: linear-gradient(45deg, #667eea 0%, #764ba2 100%); }
        .category-info { background: linear-gradient(45deg, #f093fb 0%, #f5576c 100%); }
        .category-product { background: linear-gradient(45deg, #4facfe 0%, #00f2fe 100%); }
        
        .link-stats { text-align: center; color: #64748b; }
        .click-count { font-weight: 600; font-size: 18px; color: #667eea; }
        
        .link-actions { display: flex; gap: 8px; }
        .action-btn {
            padding: 8px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.2s;
        }
        .toggle-btn { background: #10b981; }
        .toggle-btn.inactive { background: #6b7280; }
        .delete-btn { background: #ef4444; }
        .action-btn:hover { transform: scale(1.1); }
        
        .success {
            background: #d1fae5;
            color: #065f46;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #a7f3d0;
        }
        
        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #fca5a5;
        }
        
        .preview-box {
            background: #f8fafc;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #667eea;
            margin-top: 15px;
        }
        
        @media (max-width: 768px) {
            .form-grid { grid-template-columns: 1fr; }
            .link-item { flex-direction: column; text-align: center; gap: 10px; }
            .stats-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔗 Links verwalten</h1>
            <p>Erstelle und verwalte deine Links für dein Bitree-Profil</p>
            <div class="nav-links">
                <a href="dashboard.php">🏠 Dashboard</a>
                <a href="profil-edit.php">👤 Profil bearbeiten</a>
                <a href="profil.php?username=<?php echo $_SESSION['username']; ?>">👁️ Mein Profil ansehen</a>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Statistiken -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo isset($stats) ? $stats['total_links'] : 0; ?></div>
                <div class="stat-label">Gesamt Links</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo isset($stats) ? $stats['total_clicks'] : 0; ?></div>
                <div class="stat-label">Gesamt Klicks</div>
            </div>
        </div>

        <!-- Tab-Navigation -->
        <div class="form-tabs">
            <button type="button" class="tab-button active" onclick="switchTab('social')">
                🔗 Social Media
            </button>
            <button type="button" class="tab-button" onclick="switchTab('product')">
                🛒 Produkt Link
            </button>
            <button type="button" class="tab-button" onclick="switchTab('normal')">
                🌐 Normaler Link
            </button>
        </div>

        <!-- Social Media Tab -->
        <div id="social-tab" class="tab-content active">
            <div class="form-card">
                <h3 style="margin-top: 0; color: #667eea;">🔗 Social Media Link</h3>
                <p style="color: #64748b; margin-bottom: 20px; font-size: 14px;">
                    Gib einfach deinen Username ein - URL und Icon werden automatisch generiert!
                </p>
                
                <form method="POST">
                    <input type="hidden" name="action" value="add_social_link">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Plattform auswählen *</label>
                            <select name="social_platform" id="social-platform" required>
                                <option value="">-- Plattform wählen --</option>
                                <?php foreach ($socialMediaPlatforms as $key => $platform): ?>
                                    <option value="<?php echo $key; ?>" data-placeholder="<?php echo htmlspecialchars($platform['placeholder']); ?>">
                                        <?php echo $platform['icon']; ?> <?php echo $platform['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Username/ID *</label>
                            <input type="text" name="social_username" id="social-username" placeholder="Username eingeben..." required>
                        </div>
                        
                        <div class="form-group full-width">
                            <label>Anzeigename (optional)</label>
                            <input type="text" name="social_display_name" id="social-display-name" placeholder="z.B. 'Mein Instagram' (leer lassen für Plattform-Name)">
                        </div>
                    </div>
                    
                    <div class="preview-box">
                        <strong>Vorschau:</strong>
                        <div id="social-preview" style="margin-top: 10px;">
                            Wähle eine Plattform und gib deinen Username ein...
                        </div>
                    </div>
                    
                    <button type="submit" class="submit-btn" style="margin-top: 20px;">
                        🔗 Social Media Link erstellen
                    </button>
                </form>
            </div>
        </div>

        <!-- Produktlink Tab -->
        <div id="product-tab" class="tab-content">
            <div class="form-card">
                <h3 style="margin-top: 0; color: #667eea;">🛒 Produktlink</h3>
                <p style="color: #64748b; margin-bottom: 20px; font-size: 14px;">
                    Erstelle Links zu Produkten mit Preisangabe und Affiliate-Option
                </p>
                
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add_product_link">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Produktname *</label>
                            <input type="text" name="product_name" placeholder="z.B. iPhone 15 Pro" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Preis (optional)</label>
                            <input type="text" name="product_price" placeholder="z.B. 1.199€" id="product-price">
                        </div>
                        
                        <div class="form-group full-width">
                            <label>Produkt-URL *</label>
                            <input type="url" name="product_url" placeholder="z.B. amazon.de/product-link" required>
                        </div>
                        
                        <div class="form-group full-width">
                            <label>Produktbild (optional)</label>
                            <input type="file" name="product_image" accept="image/*" style="width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 8px; font-family: inherit; background: white;">
                            <small style="color: #64748b; font-size: 12px; margin-top: 4px; display: block;">
                                JPEG, PNG, GIF oder WebP • Maximum 5MB
                            </small>
                        </div>
                        
                        <div class="form-group full-width">
                            <label>Beschreibung (optional)</label>
                            <textarea name="product_description" rows="3" placeholder="Kurze Produktbeschreibung..." style="width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 8px; font-family: inherit; resize: vertical;"></textarea>
                        </div>
                        
                        <div class="form-group full-width">
                            <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                                <input type="checkbox" name="is_affiliate" id="affiliate-checkbox" style="width: auto;">
                                <span>💰 Dies ist ein Affiliate-Link</span>
                                <small style="color: #64748b; font-weight: normal;">
                                    (Wird als Affiliate-Link markiert und bekommt das 💰 Icon)
                                </small>
                            </label>
                        </div>
                    </div>
                    
                    <div class="preview-box" id="product-preview-box" style="display: none;">
                        <strong>Vorschau:</strong>
                        <div id="product-preview" style="margin-top: 10px;">
                            <!-- Wird durch JavaScript gefüllt -->
                        </div>
                    </div>
                    
                    <button type="submit" class="submit-btn" style="margin-top: 20px;">
                        🛒 Produktlink erstellen
                    </button>
                </form>
            </div>
        </div>

        <!-- Normaler Link Tab -->
        <div id="normal-tab" class="tab-content">
            <div class="form-card">
                <h3 style="margin-top: 0; color: #667eea;">🌐 Normaler Link</h3>
                
                <form method="POST">
                    <input type="hidden" name="action" value="add_link">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Titel *</label>
                            <input type="text" name="title" placeholder="z.B. Meine Website" required>
                        </div>
                        
                        <div class="form-group">
                            <label>URL *</label>
                            <input type="url" name="url" placeholder="z.B. example.com" required>
                        </div>
                        
                        <div class="form-group full-width">
                            <label>Beschreibung (optional)</label>
                            <input type="text" name="description" placeholder="Kurze Beschreibung des Links">
                        </div>
                        
                        <div class="form-group">
                            <label>Kategorie</label>
                            <select name="category" required>
                                <option value="info">📄 Info Link</option>
                                <option value="social">🔗 Social Media</option>
                                <option value="product">🛒 Produkt Link</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Icon auswählen</label>
                            <input type="hidden" name="icon" id="selected-icon" value="🌐">
                            <div class="icon-selector">
                                <?php foreach ($iconSuggestions as $name => $icon): ?>
                                    <button type="button" class="icon-btn" data-icon="<?php echo $icon; ?>" title="<?php echo ucfirst($name); ?>">
                                        <?php echo $icon; ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="submit-btn" style="margin-top: 20px;">
                        ➕ Link hinzufügen
                    </button>
                </form>
            </div>
        </div>

        <!-- Links-Liste -->
        <div class="links-list">
            <?php if (empty($userLinks)): ?>
                <div style="padding: 40px; text-align: center; color: #64748b;">
                    <p>Noch keine Links erstellt.</p>
                    <p style="font-size: 14px; margin-top: 8px;">Nutze die Formulare oben, um deinen ersten Link hinzuzufügen!</p>
                </div>
            <?php else: ?>
                <?php foreach ($userLinks as $link): ?>
                    <div class="link-item <?php echo $link['is_active'] ? '' : 'inactive'; ?>" data-id="<?php echo $link['id']; ?>">
                        <div class="drag-handle">⋮⋮</div>
                        
                        <div class="link-icon">
                            <?php echo htmlspecialchars($link['icon'] ?: '🌐'); ?>
                        </div>
                        
                        <div class="link-content">
                            <?php if (!empty($link['product_image']) && $link['category'] === 'Produkt'): ?>
                                <div style="display: flex; gap: 12px; align-items: flex-start;">
                                    <div style="width: 50px; height: 50px; flex-shrink: 0; border-radius: 6px; overflow: hidden; background: #f1f5f9;">
                                        <img src="<?php echo htmlspecialchars($link['product_image']); ?>" 
                                             alt="<?php echo htmlspecialchars($link['title']); ?>" 
                                             style="width: 100%; height: 100%; object-fit: cover;"
                                             onerror="this.parentElement.innerHTML='🖼️'; this.parentElement.style.display='flex'; this.parentElement.style.alignItems='center'; this.parentElement.style.justifyContent='center'; this.parentElement.style.fontSize='18px'; this.parentElement.style.color='#94a3b8';">
                                    </div>
                                    <div style="flex: 1; min-width: 0;">
                                        <div class="link-title">
                                            <?php echo htmlspecialchars($link['title']); ?>
                                            <?php if (!empty($link['product_price'])): ?>
                                                <span style="color: #10b981; font-weight: 600; margin-left: 8px;">
                                                    <?php echo htmlspecialchars($link['product_price']); ?>
                                                </span>
                                            <?php endif; ?>
                                            <?php
                                            $categoryLabels = [
                                                'social' => '🔗 Social',
                                                'info' => '📄 Info',
                                                'product' => '🛒 Produkt'
                                            ];
                                            $categoryIcon = $categoryLabels[$link['category'] ?? 'info'] ?? '📄 Info';
                                            ?>
                                            <span class="category-badge category-<?php echo $link['category'] ?? 'info'; ?>">
                                                <?php echo $categoryIcon; ?>
                                            </span>
                                            <?php if ($link['is_affiliate']): ?>
                                                <span style="background: linear-gradient(45deg, #f59e0b, #d97706); color: white; font-size: 10px; padding: 2px 6px; border-radius: 8px; margin-left: 4px;">
                                                    💰 Affiliate
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="link-url"><?php echo htmlspecialchars($link['url']); ?></div>
                                        <?php if ($link['description']): ?>
                                            <div class="link-description"><?php echo htmlspecialchars($link['description']); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="link-title">
                                    <?php echo htmlspecialchars($link['title']); ?>
                                    <?php if (!empty($link['product_price']) && $link['category'] === 'Produkt'): ?>
                                        <span style="color: #10b981; font-weight: 600; margin-left: 8px;">
                                            <?php echo htmlspecialchars($link['product_price']); ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php
                                    $categoryLabels = [
                                        'social' => '🔗 Social',
                                        'info' => '📄 Info',
                                        'product' => '🛒 Produkt'
                                    ];
                                    $categoryIcon = $categoryLabels[$link['category'] ?? 'info'] ?? '📄 Info';
                                    ?>
                                    <span class="category-badge category-<?php echo $link['category'] ?? 'info'; ?>">
                                        <?php echo $categoryIcon; ?>
                                    </span>
                                    <?php if ($link['is_affiliate']): ?>
                                        <span style="background: linear-gradient(45deg, #f59e0b, #d97706); color: white; font-size: 10px; padding: 2px 6px; border-radius: 8px; margin-left: 4px;">
                                            💰 Affiliate
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="link-url"><?php echo htmlspecialchars($link['url']); ?></div>
                                <?php if ($link['description']): ?>
                                    <div class="link-description"><?php echo htmlspecialchars($link['description']); ?></div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        
                        <div class="link-stats">
                            <div class="click-count"><?php echo $link['clicks']; ?></div>
                            <div style="font-size: 11px;">Klicks</div>
                        </div>
                        
                        <div class="link-actions">
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="toggle_link">
                                <input type="hidden" name="link_id" value="<?php echo $link['id']; ?>">
                                <button type="submit" class="action-btn toggle-btn <?php echo $link['is_active'] ? '' : 'inactive'; ?>">
                                    <?php echo $link['is_active'] ? '👁️' : '👁️‍🗨️'; ?>
                                </button>
                            </form>
                            
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Link wirklich löschen?')">
                                <input type="hidden" name="action" value="delete_link">
                                <input type="hidden" name="link_id" value="<?php echo $link['id']; ?>">
                                <button type="submit" class="action-btn delete-btn">🗑️</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        const socialPlatforms = <?php echo json_encode($socialMediaPlatforms); ?>;
        
        // Tab-Navigation
        function switchTab(tabName) {
            document.querySelectorAll('.tab-button').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
            
            document.querySelector(`[onclick="switchTab('${tabName}')"]`).classList.add('active');
            document.getElementById(`${tabName}-tab`).classList.add('active');
        }
        
        // Social Media Preview
        document.addEventListener('DOMContentLoaded', function() {
            setupSocialMediaPreview();
            setupProductPreview(); 
            setupIconsAndDragDrop();
        });
        
        function setupSocialMediaPreview() {
            const platformSelect = document.getElementById('social-platform');
            const usernameInput = document.getElementById('social-username');
            const displayNameInput = document.getElementById('social-display-name');
            const preview = document.getElementById('social-preview');
            
            function updatePreview() {
                const platform = platformSelect?.value;
                const username = usernameInput?.value.trim();
                const displayName = displayNameInput?.value.trim();
                
                if (!platform || !preview) {
                    if (preview) preview.innerHTML = 'Wähle eine Plattform und gib deinen Username ein...';
                    return;
                }
                
                const platformData = socialPlatforms[platform];
                if (!platformData) return;
                
                const title = displayName || platformData.name;
                const url = username ? platformData.url_pattern.replace('{username}', username) : platformData.url_pattern.replace('{username}', 'username');
                const icon = platformData.icon;
                
                preview.innerHTML = `
                    <div style="display: flex; align-items: center; gap: 12px; padding: 12px; background: white; border-radius: 8px; border: 1px solid #e2e8f0; margin-top: 8px;">
                        <span style="font-size: 22px;">${icon}</span>
                        <div style="flex: 1;">
                            <div style="font-weight: 600; color: #1e293b; margin-bottom: 2px;">${title}</div>
                            <div style="font-size: 12px; color: #667eea; word-break: break-all;">${url}</div>
                            <div style="font-size: 11px; color: #64748b;">Folge mir auf ${platformData.name}</div>
                        </div>
                    </div>
                `;
            }
            
            if (platformSelect) {
                platformSelect.addEventListener('change', function() {
                    const selectedOption = this.options[this.selectedIndex];
                    const placeholder = selectedOption.getAttribute('data-placeholder');
                    if (placeholder && usernameInput) {
                        usernameInput.placeholder = placeholder;
                    }
                    updatePreview();
                });
                
                usernameInput?.addEventListener('input', updatePreview);
                displayNameInput?.addEventListener('input', updatePreview);
            }
        }
        
        function setupProductPreview() {
            const productName = document.querySelector('input[name="product_name"]');
            const productPrice = document.querySelector('input[name="product_price"]');
            const productUrl = document.querySelector('input[name="product_url"]');
            const productImage = document.querySelector('input[name="product_image"]');
            const productDescription = document.querySelector('textarea[name="product_description"]');
            const affiliateCheckbox = document.getElementById('affiliate-checkbox');
            const previewBox = document.getElementById('product-preview-box');
            const preview = document.getElementById('product-preview');
            
            let currentImageUrl = '';
            
            function updateProductPreview() {
                const name = productName?.value.trim();
                const price = productPrice?.value.trim();
                const url = productUrl?.value.trim();
                const description = productDescription?.value.trim();
                const isAffiliate = affiliateCheckbox?.checked;
                
                if (!name || !previewBox || !preview) {
                    if (previewBox) previewBox.style.display = 'none';
                    return;
                }
                
                previewBox.style.display = 'block';
                
                const icon = isAffiliate ? '💰' : '🛒';
                const title = price ? `${name} - ${price}` : name;
                const fullDescription = description + (isAffiliate ? ' (Affiliate-Link)' : '');
                const displayUrl = url || 'ihre-produkt-url.com';
                
                // Produktbild HTML wenn vorhanden
                const imageHtml = currentImageUrl ? `
                    <div style="width: 60px; height: 60px; flex-shrink: 0; border-radius: 8px; overflow: hidden; background: #f1f5f9;">
                        <img src="${currentImageUrl}" alt="${name}" style="width: 100%; height: 100%; object-fit: cover;">
                    </div>
                ` : '';
                
                preview.innerHTML = `
                    <div style="display: flex; align-items: center; gap: 12px; padding: 12px; background: white; border-radius: 8px; border: 1px solid #e2e8f0; margin-top: 8px;">
                        <span style="font-size: 22px; flex-shrink: 0;">${icon}</span>
                        ${imageHtml}
                        <div style="flex: 1; min-width: 0;">
                            <div style="font-weight: 600; color: #1e293b; margin-bottom: 2px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                <span style="word-break: break-word;">${title}</span>
                                <span class="category-badge category-product" style="font-size: 11px; padding: 2px 8px; border-radius: 10px; color: white; background: linear-gradient(45deg, #4facfe 0%, #00f2fe 100%); flex-shrink: 0;">
                                    🛒 Produkt
                                </span>
                            </div>
                            <div style="font-size: 12px; color: #667eea; word-break: break-all; margin-bottom: 2px;">${displayUrl}</div>
                            ${fullDescription ? `<div style="font-size: 11px; color: #64748b; word-break: break-word;">${fullDescription}</div>` : ''}
                        </div>
                    </div>
                `;
            }
            
            // Spezielle Behandlung für Datei-Upload
            if (productImage) {
                productImage.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        // Validierung
                        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                        if (!allowedTypes.includes(file.type)) {
                            alert('Nur JPEG, PNG, GIF und WebP Bilder sind erlaubt!');
                            e.target.value = '';
                            currentImageUrl = '';
                            updateProductPreview();
                            return;
                        }
                        
                        if (file.size > 5 * 1024 * 1024) { // 5MB
                            alert('Bild ist zu groß! Maximum 5MB erlaubt.');
                            e.target.value = '';
                            currentImageUrl = '';
                            updateProductPreview();
                            return;
                        }
                        
                        // Bild-Vorschau erstellen
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            currentImageUrl = e.target.result;
                            updateProductPreview();
                        };
                        reader.readAsDataURL(file);
                    } else {
                        currentImageUrl = '';
                        updateProductPreview();
                    }
                });
            }
            
            // Event Listeners für andere Produktfelder
            [productName, productPrice, productUrl, productDescription, affiliateCheckbox].forEach(element => {
                if (element) {
                    element.addEventListener('input', updateProductPreview);
                    element.addEventListener('change', updateProductPreview);
                }
            });
        }        function setupIconsAndDragDrop() {
            // Icon-Auswahl
            const iconButtons = document.querySelectorAll('.icon-btn');
            const hiddenIconInput = document.querySelector('input[name="icon"]');
            
            iconButtons.forEach(btn => {
                btn.addEventListener('click', function() {
                    iconButtons.forEach(b => b.classList.remove('selected'));
                    this.classList.add('selected');
                    hiddenIconInput.value = this.getAttribute('data-icon');
                });
            });
            
            // Drag & Drop
            setupDragAndDrop();
        }
        
        function setupDragAndDrop() {
        }
        
        function setupIconsAndDragDrop() {
            // Icon-Auswahl
            const defaultIcon = document.querySelector('.icon-btn[data-icon="🌐"]');
            if (defaultIcon) defaultIcon.classList.add('selected');
            
            document.querySelectorAll('.icon-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    document.querySelectorAll('.icon-btn').forEach(b => b.classList.remove('selected'));
                    this.classList.add('selected');
                    const selectedIconInput = document.getElementById('selected-icon');
                    if (selectedIconInput) {
                        selectedIconInput.value = this.dataset.icon;
                    }
                });
            });
            
            // Drag & Drop
            setupDragAndDrop();
        }
        
        function setupDragAndDrop() {
            let draggedElement = null;
            
            document.querySelectorAll('.link-item').forEach(item => {
                item.draggable = true;
                
                item.addEventListener('dragstart', function(e) {
                    draggedElement = this;
                    this.classList.add('dragging');
                    e.dataTransfer.effectAllowed = 'move';
                });
                
                item.addEventListener('dragend', function() {
                    this.classList.remove('dragging');
                    document.querySelectorAll('.link-item').forEach(el => el.classList.remove('drag-over'));
                    draggedElement = null;
                });
                
                item.addEventListener('dragover', function(e) {
                    e.preventDefault();
                    if (this !== draggedElement) {
                        this.classList.add('drag-over');
                    }
                });
                
                item.addEventListener('dragleave', function() {
                    this.classList.remove('drag-over');
                });
                
                item.addEventListener('drop', function(e) {
                    e.preventDefault();
                    this.classList.remove('drag-over');
                    
                    if (draggedElement && draggedElement !== this) {
                        this.parentNode.insertBefore(draggedElement, this.nextSibling);
                        updatePositions();
                    }
                });
            });
        }
        
        function updatePositions() {
            const linkItems = document.querySelectorAll('.link-item');
            const positions = Array.from(linkItems).map(item => item.dataset.id);
            
            const formData = new FormData();
            formData.append('action', 'update_positions');
            formData.append('positions', JSON.stringify(positions));
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(() => {
                showNotification('Reihenfolge gespeichert!');
            }).catch(() => {
                showNotification('Fehler beim Speichern!', true);
            });
        }
        
        function showNotification(message, isError = false) {
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed; top: 20px; right: 20px; z-index: 1000;
                padding: 12px 20px; border-radius: 8px; color: white; font-weight: 600;
                background: ${isError ? '#ef4444' : '#10b981'};
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                transform: translateX(100%); transition: transform 0.3s ease;
            `;
            notification.textContent = message;
            document.body.appendChild(notification);
            
            setTimeout(() => notification.style.transform = 'translateX(0)', 100);
            setTimeout(() => {
                notification.style.transform = 'translateX(100%)';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }
    </script>
</body>
</html>