<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bitree - Registrierung</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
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
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        input[type="text"], input[type="email"], input[type="password"] {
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
        .submit-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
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
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        .back-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: bold;
        }
        .back-link a:hover {
            text-decoration: underline;
        }
        .required {
            color: #f44336;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🌳 Bitree Registrierung</h1>
        <p>Erstellen Sie Ihr neues Benutzerkonto</p>
    </div>

    <?php
    $message = '';
    $messageType = '';

    // Hilfsfunktionen
    function validateUsername($username) {
        // Mindestens 8 Zeichen, nur Buchstaben (a-z, A-Z), Punkte (.) und Zahlen (0-9)
        return strlen($username) >= 8 && preg_match('/^[A-Za-z0-9.]+$/', $username);
    }

    /**
     * Username normalisieren (zu Großbuchstaben konvertieren)
     */
    function normalizeUsername($username) {
        return strtoupper(trim($username));
    }

    function generateUniqueId() {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $uid = '';
        for ($i = 0; $i < 8; $i++) {
            $uid .= $characters[random_int(0, strlen($characters) - 1)];
        }
        return $uid;
    }

    function isUidUnique($pdo, $uid) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE uid = ?");
        $stmt->execute([$uid]);
        return $stmt->fetchColumn() == 0;
    }

    function generateUniqueUid($pdo) {
        do {
            $uid = generateUniqueId();
        } while (!isUidUnique($pdo, $uid));
        return $uid;
    }

    function isUsernameUnique($pdo, $username) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $stmt->execute([$username]);
        return $stmt->fetchColumn() == 0;
    }

    function isEmailUnique($pdo, $email) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetchColumn() == 0;
    }

    // Formular verarbeiten
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $databasePath = __DIR__ . '/../database/bitree.sqlite';
        
        try {
            if (!file_exists($databasePath)) {
                throw new Exception("Datenbank nicht gefunden. Bitte führen Sie zuerst first-run.php aus.");
            }

            $pdo = new PDO("sqlite:$databasePath");
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // Formulardaten validieren
            $name = trim($_POST['name'] ?? '');
            $username = normalizeUsername($_POST['username'] ?? '');  // Username normalisieren
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            $errors = [];

            // Validierung
            if (empty($name)) {
                $errors[] = "Name ist erforderlich";
            }

            if (empty($username)) {
                $errors[] = "Username ist erforderlich";
            } elseif (!validateUsername($username)) {
                $errors[] = "Username muss mindestens 8 Zeichen haben und nur Buchstaben (A-Z), Zahlen (0-9) und Punkte (.) enthalten";
            } elseif (!isUsernameUnique($pdo, $username)) {
                $errors[] = "Username bereits vergeben";
            }

            if (empty($email)) {
                $errors[] = "E-Mail ist erforderlich";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Ungültige E-Mail-Adresse";
            } elseif (!isEmailUnique($pdo, $email)) {
                $errors[] = "E-Mail bereits registriert";
            }

            if (empty($password)) {
                $errors[] = "Passwort ist erforderlich";
            } elseif (strlen($password) < 6) {
                $errors[] = "Passwort muss mindestens 6 Zeichen haben";
            }

            if ($password !== $confirmPassword) {
                $errors[] = "Passwörter stimmen nicht überein";
            }

            if (empty($errors)) {
                // Benutzer erstellen
                $uid = generateUniqueUid($pdo);
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("INSERT INTO users (uid, username, name, email, password) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$uid, $username, $name, $email, $hashedPassword]);

                $message = "Registrierung erfolgreich! Ihre UID ist: <strong>$uid</strong><br>Sie können sich jetzt anmelden.";
                $messageType = 'success';
                
                // Formular zurücksetzen
                $_POST = [];
            } else {
                $message = implode('<br>', $errors);
                $messageType = 'error';
            }

        } catch (Exception $e) {
            $message = "Fehler bei der Registrierung: " . htmlspecialchars($e->getMessage());
            $messageType = 'error';
        }
    }
    ?>

    <div class="form-container">
        <?php if ($message): ?>
            <div class="<?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="name">Vollständiger Name <span class="required">*</span></label>
                <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                <div class="input-help">Ihr vollständiger Name (z.B. Max Mustermann)</div>
            </div>

            <div class="form-group">
                <label for="username">Username <span class="required">*</span></label>
                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required minlength="8" style="text-transform: uppercase;">
                <div class="input-help">Mindestens 8 Zeichen. Erlaubt: Buchstaben (A-Z), Zahlen (0-9) und Punkte (.) - wird automatisch in Großbuchstaben umgewandelt</div>
                <div id="username-feedback" style="font-size: 12px; margin-top: 5px;"></div>
            </div>

            <div class="form-group">
                <label for="email">E-Mail-Adresse <span class="required">*</span></label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                <div class="input-help">Ihre gültige E-Mail-Adresse</div>
            </div>

            <div class="form-group">
                <label for="password">Passwort <span class="required">*</span></label>
                <input type="password" id="password" name="password" required minlength="6">
                <div class="input-help">Mindestens 6 Zeichen</div>
            </div>

            <div class="form-group">
                <label for="confirm_password">Passwort bestätigen <span class="required">*</span></label>
                <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                <div class="input-help">Passwort zur Bestätigung wiederholen</div>
            </div>

            <button type="submit" class="submit-btn">🚀 Registrieren</button>
        </form>
    </div>

    <div class="back-link">
        <a href="index.php">← Zurück zur Benutzerliste</a>
    </div>

    <div style="text-align: center; margin-top: 30px; padding: 20px; color: #666;">
        <p>© 2025 Bitree Benutzerverwaltung</p>
    </div>

    <script>
        // Username-Validierung mit Live-Feedback
        document.getElementById('username').addEventListener('input', function() {
            const username = this.value.toUpperCase(); // Automatisch zu Großbuchstaben
            const feedback = document.getElementById('username-feedback');
            
            // Wert im Eingabefeld aktualisieren
            this.value = username;
            
            // Validierung
            const length = username.length;
            const hasValidChars = /^[A-Z0-9.]*$/.test(username);
            const isComplete = length >= 8 && hasValidChars;
            
            // Feedback anzeigen
            if (length === 0) {
                feedback.textContent = '';
                this.style.borderColor = '#ddd';
            } else if (length < 8) {
                feedback.textContent = `Noch ${8 - length} Zeichen benötigt`;
                feedback.style.color = '#ff9800';
                this.style.borderColor = '#ff9800';
            } else if (!hasValidChars) {
                feedback.textContent = 'Nur Buchstaben, Zahlen und Punkte erlaubt';
                feedback.style.color = '#f44336';
                this.style.borderColor = '#f44336';
            } else if (isComplete) {
                feedback.textContent = '✓ Username ist gültig';
                feedback.style.color = '#4caf50';
                this.style.borderColor = '#4caf50';
            }
        });

        // Vorschläge für Username generieren
        document.getElementById('name').addEventListener('input', function() {
            const name = this.value.trim();
            if (name && !document.getElementById('username').value) {
                // Einfachen Username-Vorschlag generieren
                let suggestion = name.replace(/\s+/g, '.').toUpperCase();
                suggestion = suggestion.replace(/[^A-Z0-9.]/g, ''); // Ungültige Zeichen entfernen
                
                if (suggestion.length >= 8) {
                    document.getElementById('username').value = suggestion;
                    document.getElementById('username').dispatchEvent(new Event('input')); // Validierung auslösen
                } else if (suggestion.length > 0) {
                    // Mit Zahlen auffüllen
                    suggestion += '.123';
                    if (suggestion.length >= 8) {
                        document.getElementById('username').value = suggestion;
                        document.getElementById('username').dispatchEvent(new Event('input'));
                    }
                }
            }
        });

        // Passwort-Bestätigung prüfen
        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const confirmField = document.getElementById('confirm_password');
            
            if (confirmPassword.length > 0) {
                if (password === confirmPassword) {
                    confirmField.style.borderColor = '#4caf50';
                } else {
                    confirmField.style.borderColor = '#f44336';
                }
            } else {
                confirmField.style.borderColor = '#ddd';
            }
        }

        document.getElementById('password').addEventListener('input', checkPasswordMatch);
        document.getElementById('confirm_password').addEventListener('input', checkPasswordMatch);
    </script>
</body>
</html>