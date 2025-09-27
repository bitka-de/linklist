<?php
session_start();

// Prüfen ob eingeloggt
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$message = '';
$messageType = '';
$databasePath = __DIR__ . '/../database/bitree.sqlite';

// Upload-Ordner erstellen falls nicht vorhanden
$uploadDir = __DIR__ . '/uploads/avatars/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

try {
    $pdo = new PDO("sqlite:$databasePath");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Aktuelle Benutzerdaten abrufen
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $currentUser = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$currentUser) {
        throw new Exception("Benutzer nicht gefunden");
    }

} catch (Exception $e) {
    $message = "Fehler beim Laden der Daten: " . htmlspecialchars($e->getMessage());
    $messageType = 'error';
}

// Hilfsfunktionen
function validateUsername($username) {
    return strlen($username) >= 8 && preg_match('/^[A-Za-z0-9.]+$/', $username);
}

function normalizeUsername($username) {
    return strtoupper(trim($username));
}

function isUsernameUniqueForUser($pdo, $username, $userId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND id != ?");
    $stmt->execute([$username, $userId]);
    return $stmt->fetchColumn() == 0;
}

function isEmailUniqueForUser($pdo, $email, $userId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $userId]);
    return $stmt->fetchColumn() == 0;
}

function handleImageUpload($file, $userId) {
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        switch ($file['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                throw new Exception("Datei ist zu groß (max. 5MB)");
            case UPLOAD_ERR_PARTIAL:
                throw new Exception("Upload wurde unterbrochen");
            case UPLOAD_ERR_NO_FILE:
                return null; // Keine Datei hochgeladen
            default:
                throw new Exception("Upload-Fehler: " . $file['error']);
        }
    }
    
    if (!in_array($file['type'], $allowedTypes)) {
        throw new Exception("Dateityp nicht erlaubt. Nur JPG, PNG, GIF und WebP sind erlaubt.");
    }
    
    if ($file['size'] > $maxSize) {
        throw new Exception("Datei ist zu groß (max. 5MB)");
    }
    
    // Dateiname generieren
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'avatar_' . $userId . '_' . time() . '.' . $extension;
    $uploadPath = __DIR__ . '/uploads/avatars/' . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        throw new Exception("Fehler beim Speichern der Datei");
    }
    
    return 'uploads/avatars/' . $filename;
}

// Formular verarbeiten
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($currentUser)) {
    try {
        $name = trim($_POST['name'] ?? '');
        $username = normalizeUsername($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        $errors = [];
        
        // Validierung
        if (empty($name)) {
            $errors[] = "Name ist erforderlich";
        }
        
        if (empty($username)) {
            $errors[] = "Username ist erforderlich";
        } elseif (!validateUsername($username)) {
            $errors[] = "Username muss mindestens 8 Zeichen haben und nur Buchstaben, Zahlen und Punkte enthalten";
        } elseif (!isUsernameUniqueForUser($pdo, $username, $_SESSION['user_id'])) {
            $errors[] = "Username bereits vergeben";
        }
        
        if (empty($email)) {
            $errors[] = "E-Mail ist erforderlich";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Ungültige E-Mail-Adresse";
        } elseif (!isEmailUniqueForUser($pdo, $email, $_SESSION['user_id'])) {
            $errors[] = "E-Mail bereits vergeben";
        }
        
        // Passwort-Validierung nur wenn neues Passwort gesetzt
        if (!empty($newPassword)) {
            if (empty($currentPassword)) {
                $errors[] = "Aktuelles Passwort erforderlich zum Ändern";
            } elseif (!password_verify($currentPassword, $currentUser['password'])) {
                $errors[] = "Aktuelles Passwort ist falsch";
            } elseif (strlen($newPassword) < 6) {
                $errors[] = "Neues Passwort muss mindestens 6 Zeichen haben";
            } elseif ($newPassword !== $confirmPassword) {
                $errors[] = "Neue Passwörter stimmen nicht überein";
            }
        }
        
        // Bild-Upload verarbeiten
        $newImagePath = $currentUser['img'];
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            try {
                $uploadedImage = handleImageUpload($_FILES['profile_image'], $_SESSION['user_id']);
                if ($uploadedImage) {
                    // Altes Bild löschen
                    if ($currentUser['img'] && file_exists(__DIR__ . '/' . $currentUser['img'])) {
                        unlink(__DIR__ . '/' . $currentUser['img']);
                    }
                    $newImagePath = $uploadedImage;
                }
            } catch (Exception $e) {
                $errors[] = "Bild-Upload Fehler: " . $e->getMessage();
            }
        }
        
        if (empty($errors)) {
            // Daten aktualisieren
            if (!empty($newPassword)) {
                // Mit neuem Passwort
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET name = ?, username = ?, email = ?, password = ?, img = ? WHERE id = ?");
                $stmt->execute([$name, $username, $email, $hashedPassword, $newImagePath, $_SESSION['user_id']]);
            } else {
                // Ohne Passwort-Änderung
                $stmt = $pdo->prepare("UPDATE users SET name = ?, username = ?, email = ?, img = ? WHERE id = ?");
                $stmt->execute([$name, $username, $email, $newImagePath, $_SESSION['user_id']]);
            }
            
            // Session aktualisieren
            $_SESSION['username'] = $username;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            
            // Aktuelle Daten neu laden
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $currentUser = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $message = "Profil erfolgreich aktualisiert!";
            $messageType = 'success';
        } else {
            $message = implode('<br>', $errors);
            $messageType = 'error';
        }
        
    } catch (Exception $e) {
        $message = "Fehler beim Aktualisieren: " . htmlspecialchars($e->getMessage());
        $messageType = 'error';
    }
}
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bitree - Profil bearbeiten</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
        }
        .profile-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .current-avatar {
            text-align: center;
            margin-bottom: 30px;
        }
        .avatar-preview {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            margin: 0 auto 15px;
            background: #667eea;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 36px;
            font-weight: bold;
            overflow: hidden;
        }
        .avatar-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        input[type="text"], input[type="email"], input[type="password"], input[type="file"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            box-sizing: border-box;
            transition: border-color 0.3s;
        }
        input[type="text"]:focus, input[type="email"]:focus, input[type="password"]:focus {
            outline: none;
            border-color: #667eea;
        }
        .input-help {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        .password-section {
            border-top: 1px solid #eee;
            padding-top: 20px;
            margin-top: 20px;
        }
        .password-section h3 {
            margin: 0 0 20px 0;
            color: #333;
        }
        .image-upload {
            border: 2px dashed #ddd;
            padding: 20px;
            text-align: center;
            border-radius: 5px;
            transition: border-color 0.3s;
        }
        .image-upload:hover {
            border-color: #667eea;
        }
        .submit-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            width: 100%;
            transition: transform 0.2s;
        }
        .submit-btn:hover {
            transform: translateY(-2px);
        }
        .success {
            background: #e8f5e8;
            color: #2e7d32;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #4caf50;
        }
        .error {
            background: #ffebee;
            color: #c62828;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #f44336;
        }
        .back-links {
            text-align: center;
            margin-top: 20px;
        }
        .back-links a {
            color: #667eea;
            text-decoration: none;
            margin: 0 10px;
            font-weight: bold;
        }
        .back-links a:hover {
            text-decoration: underline;
        }
        .required {
            color: #f44336;
        }
        .image-info {
            background: #e3f2fd;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
            font-size: 14px;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>✏️ Profil bearbeiten</h1>
        <p>Aktualisieren Sie Ihre Benutzerdaten</p>
    </div>

    <div class="profile-container">
        <?php if ($message): ?>
            <div class="<?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($currentUser)): ?>
            <div class="current-avatar">
                <div class="avatar-preview" id="avatarPreview">
                    <?php if ($currentUser['img'] && file_exists(__DIR__ . '/' . $currentUser['img'])): ?>
                        <img src="<?php echo htmlspecialchars($currentUser['img']); ?>" alt="Profilbild">
                    <?php else:
                        $nameParts = explode(' ', $currentUser['name']);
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
                <p><strong><?php echo htmlspecialchars($currentUser['name']); ?></strong></p>
                <p style="color: #666;">UID: <?php echo htmlspecialchars($currentUser['uid']); ?></p>
            </div>

            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">Vollständiger Name <span class="required">*</span></label>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($currentUser['name']); ?>" required>
                        <div class="input-help">Ihr vollständiger Name</div>
                    </div>

                    <div class="form-group">
                        <label for="username">Username <span class="required">*</span></label>
                        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($currentUser['username']); ?>" required minlength="8" style="text-transform: uppercase;">
                        <div class="input-help">Min. 8 Zeichen, nur Buchstaben, Zahlen und Punkte</div>
                    </div>

                    <div class="form-group full-width">
                        <label for="email">E-Mail-Adresse <span class="required">*</span></label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($currentUser['email']); ?>" required>
                        <div class="input-help">Ihre gültige E-Mail-Adresse</div>
                    </div>

                    <div class="form-group full-width">
                        <label for="profile_image">Profilbild</label>
                        <div class="image-upload">
                            <input type="file" id="profile_image" name="profile_image" accept="image/*">
                            <div class="input-help">JPG, PNG, GIF oder WebP (max. 5MB)</div>
                        </div>
                        <div class="image-info">
                            💡 <strong>Tipp:</strong> Quadratische Bilder (z.B. 400x400px) sehen am besten aus.
                        </div>
                    </div>
                </div>

                <div class="password-section">
                    <h3>🔒 Passwort ändern (optional)</h3>
                    
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label for="current_password">Aktuelles Passwort</label>
                            <input type="password" id="current_password" name="current_password">
                            <div class="input-help">Nur erforderlich wenn Sie das Passwort ändern möchten</div>
                        </div>

                        <div class="form-group">
                            <label for="new_password">Neues Passwort</label>
                            <input type="password" id="new_password" name="new_password" minlength="6">
                            <div class="input-help">Mindestens 6 Zeichen</div>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Neues Passwort bestätigen</label>
                            <input type="password" id="confirm_password" name="confirm_password" minlength="6">
                            <div class="input-help">Neues Passwort wiederholen</div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="submit-btn">💾 Profil aktualisieren</button>
            </form>
            
            <div style="text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;">
                <a href="create-links.php" style="display: inline-block; background: #28a745; color: white; padding: 12px 20px; text-decoration: none; border-radius: 8px; font-weight: bold; transition: all 0.3s;" onmouseover="this.style.background='#218838'; this.style.transform='translateY(-2px)'" onmouseout="this.style.background='#28a745'; this.style.transform='translateY(0)'">
                    🔗 Meine Links verwalten
                </a>
                <p style="margin-top: 10px; font-size: 14px; color: #666;">Erstelle deine persönliche Linkliste wie bei Linktree</p>
            </div>
        <?php endif; ?>

        <div class="back-links">
            <a href="dashboard.php">← Dashboard</a> |
            <a href="create-links.php">🔗 Links verwalten</a> |
            <a href="index.php">👥 Benutzerliste</a>
        </div>
    </div>

    <div style="text-align: center; margin-top: 30px; padding: 20px; color: #666;">
        <p>© 2025 Bitree Benutzerverwaltung</p>
    </div>

    <script>
        // Bild-Vorschau
        document.getElementById('profile_image').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const preview = document.getElementById('avatarPreview');
            
            if (file) {
                // Datei-Validierung
                const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                const maxSize = 5 * 1024 * 1024; // 5MB
                
                if (!allowedTypes.includes(file.type)) {
                    alert('Dateityp nicht unterstützt. Bitte verwenden Sie JPG, PNG, GIF oder WebP.');
                    this.value = '';
                    return;
                }
                
                if (file.size > maxSize) {
                    alert('Datei ist zu groß. Maximale Größe: 5MB');
                    this.value = '';
                    return;
                }
                
                // Vorschau anzeigen
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = '<img src="' + e.target.result + '" alt="Vorschau">';
                };
                reader.readAsDataURL(file);
            }
        });

        // Username-Normalisierung
        document.getElementById('username').addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });

        // Passwort-Validierung
        function validatePasswords() {
            const newPw = document.getElementById('new_password');
            const confirmPw = document.getElementById('confirm_password');
            const currentPw = document.getElementById('current_password');
            
            if (newPw.value && !currentPw.value) {
                currentPw.style.borderColor = '#f44336';
                return false;
            }
            
            if (newPw.value !== confirmPw.value) {
                confirmPw.style.borderColor = '#f44336';
                return false;
            }
            
            confirmPw.style.borderColor = '#4caf50';
            return true;
        }

        document.getElementById('new_password').addEventListener('input', validatePasswords);
        document.getElementById('confirm_password').addEventListener('input', validatePasswords);
        document.getElementById('current_password').addEventListener('input', function() {
            this.style.borderColor = this.value ? '#4caf50' : '#ddd';
        });

        // Form-Validierung vor Submit
        document.querySelector('form').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const currentPassword = document.getElementById('current_password').value;
            
            if (newPassword && !currentPassword) {
                e.preventDefault();
                alert('Bitte geben Sie Ihr aktuelles Passwort ein, um es zu ändern.');
                document.getElementById('current_password').focus();
                return false;
            }
        });
    </script>
</body>
</html>